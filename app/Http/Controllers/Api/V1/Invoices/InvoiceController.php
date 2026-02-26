<?php

namespace App\Http\Controllers\Api\V1\Invoices;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Client;
use App\Models\Product;
use App\Models\Company;
use App\Services\Sunat\ApiSunatService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InvoiceController extends Controller
{
    protected ApiSunatService $sunatService;

    public function __construct(ApiSunatService $sunatService)
    {
        $this->sunatService = $sunatService;
    }

    /**
     * Lista todos los comprobantes
     */
    public function index(Request $request, string $companyId): JsonResponse
    {
        $query = Invoice::where('company_id', $companyId)->with('client');

        // Filtros
        if ($request->has('type')) {
            $query->where('document_type', $request->get('type'));
        }

        if ($request->has('sunat_status')) {
            $query->where('sunat_status', $request->get('sunat_status'));
        }

        if ($request->has('payment_status')) {
            $query->where('payment_status', $request->get('payment_status'));
        }

        if ($request->has('date_from')) {
            $query->whereDate('issue_date', '>=', $request->get('date_from'));
        }

        if ($request->has('date_to')) {
            $query->whereDate('issue_date', '<=', $request->get('date_to'));
        }

        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('series', 'ilike', "%{$search}%")
                    ->orWhere('number', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($q) use ($search) {
                        $q->where('name', 'ilike', "%{$search}%");
                    });
            });
        }

        // Ordenamiento
        $query->orderBy('issue_date', 'desc')->orderBy('number', 'desc');

        $perPage = $request->get('per_page', 15);
        $invoices = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $invoices->items(),
            'meta' => [
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
            ],
        ]);
    }

    /**
     * Crear y emitir un comprobante electrónico
     */
    public function store(Request $request, string $companyId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'document_type' => 'required|in:01,03,07,08', // 01=Factura, 03=Boleta, 07=NC, 08=ND
            'client_id' => 'required_if:document_type,01|uuid',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|uuid',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,transfer,credit',
            'notes' => 'nullable|string|max:500',
            // Para notas de crédito/débito
            'reference_document' => 'required_if:document_type,07,08|array',
            'reference_document.type' => 'required_if:document_type,07,08|string',
            'reference_document.series' => 'required_if:document_type,07,08|string',
            'reference_document.number' => 'required_if:document_type,07,08|string',
            'credit_note_reason' => 'required_if:document_type,07|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $company = Company::findOrFail($companyId);

        // Validar cliente para facturas
        $client = null;
        if ($request->document_type === '01') {
            $client = Client::where('company_id', $companyId)
                ->findOrFail($request->client_id);

            if ($client->document_type !== 'RUC') {
                return response()->json([
                    'success' => false,
                    'message' => 'Para facturas se requiere un cliente con RUC',
                ], 422);
            }
        } elseif ($request->has('client_id')) {
            $client = Client::where('company_id', $companyId)
                ->find($request->client_id);
        }

        try {
            DB::beginTransaction();

            // Obtener serie y correlativo
            $series = $this->getNextSeries($company, $request->document_type);
            $number = $this->getNextNumber($companyId, $series);

            // Calcular totales
            $subtotal = 0;
            $igv = 0;
            $total = 0;
            $itemsData = [];

            foreach ($request->items as $item) {
                $product = Product::where('company_id', $companyId)
                    ->findOrFail($item['product_id']);

                $quantity = $item['quantity'];
                $unitPrice = $item['unit_price'];
                $discount = $item['discount'] ?? 0;

                $itemSubtotal = ($unitPrice * $quantity) - $discount;
                $itemIgv = $product->tax_type === 'gravado' ? $itemSubtotal * 0.18 : 0;
                $itemTotal = $itemSubtotal + $itemIgv;

                $subtotal += $itemSubtotal;
                $igv += $itemIgv;
                $total += $itemTotal;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'product_code' => $product->code,
                    'product_name' => $product->name,
                    'unit_code' => $product->unit_code,
                    'unit_name' => $product->unit_name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount' => $discount,
                    'subtotal' => $itemSubtotal,
                    'igv' => $itemIgv,
                    'total' => $itemTotal,
                    'tax_type' => $product->tax_type,
                ];

                // Descontar stock si es producto
                if ($product->type === 'product') {
                    $product->decrement('stock', $quantity);
                }
            }

            // Crear comprobante
            $invoice = Invoice::create([
                'company_id' => $companyId,
                'client_id' => $client?->id,
                'document_type' => $request->document_type,
                'series' => $series,
                'number' => $number,
                'issue_date' => now(),
                'due_date' => $request->payment_method === 'credit' 
                    ? now()->addDays($client?->credit_days ?? 30) 
                    : now(),
                'currency' => 'PEN',
                'exchange_rate' => 1,
                'subtotal' => round($subtotal, 2),
                'igv' => round($igv, 2),
                'total' => round($total, 2),
                'payment_method' => $request->payment_method,
                'payment_status' => $request->payment_method === 'credit' ? 'pending' : 'paid',
                'notes' => $request->notes,
                'sunat_status' => 'pending',
                'created_by' => auth()->id(),
            ]);

            // Crear items
            foreach ($itemsData as $itemData) {
                InvoiceItem::create(array_merge($itemData, ['invoice_id' => $invoice->id]));
            }

            // Enviar a SUNAT
            $sunatResponse = $this->sunatService->sendInvoice($invoice->load('items', 'client'));

            if ($sunatResponse['success']) {
                $invoice->update([
                    'sunat_status' => 'accepted',
                    'sunat_response' => $sunatResponse['data'],
                    'hash' => $sunatResponse['data']['hash'] ?? null,
                    'qr_code' => $sunatResponse['data']['qr_code'] ?? null,
                ]);
            } else {
                $invoice->update([
                    'sunat_status' => 'rejected',
                    'sunat_response' => $sunatResponse,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Comprobante emitido exitosamente',
                'data' => $invoice->fresh()->load('items', 'client'),
                'sunat' => $sunatResponse,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al emitir el comprobante',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mostrar un comprobante específico
     */
    public function show(string $companyId, string $invoiceId): JsonResponse
    {
        $invoice = Invoice::where('company_id', $companyId)
            ->with(['items', 'client', 'createdBy'])
            ->findOrFail($invoiceId);

        return response()->json([
            'success' => true,
            'data' => $invoice,
        ]);
    }

    /**
     * Anular un comprobante
     */
    public function cancel(Request $request, string $companyId, string $invoiceId): JsonResponse
    {
        $invoice = Invoice::where('company_id', $companyId)->findOrFail($invoiceId);

        if ($invoice->sunat_status === 'annulled') {
            return response()->json([
                'success' => false,
                'message' => 'El comprobante ya está anulado',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Enviar anulación a SUNAT
        $sunatResponse = $this->sunatService->annulInvoice($invoice, $request->reason);

        if ($sunatResponse['success']) {
            $invoice->update([
                'sunat_status' => 'annulled',
                'annulment_reason' => $request->reason,
                'annulled_at' => now(),
            ]);

            // Restaurar stock
            foreach ($invoice->items as $item) {
                if ($item->product && $item->product->type === 'product') {
                    $item->product->increment('stock', $item->quantity);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Comprobante anulado exitosamente',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Error al anular el comprobante en SUNAT',
            'sunat' => $sunatResponse,
        ], 422);
    }

    /**
     * Descargar PDF del comprobante
     */
    public function downloadPdf(string $companyId, string $invoiceId): JsonResponse
    {
        $invoice = Invoice::where('company_id', $companyId)
            ->with(['items', 'client', 'company'])
            ->findOrFail($invoiceId);

        // Generar URL del PDF (implementar servicio de PDF)
        $pdfUrl = $this->sunatService->getPdfUrl($invoice);

        return response()->json([
            'success' => true,
            'data' => [
                'pdf_url' => $pdfUrl,
            ],
        ]);
    }

    /**
     * Reenviar comprobante a SUNAT
     */
    public function resend(string $companyId, string $invoiceId): JsonResponse
    {
        $invoice = Invoice::where('company_id', $companyId)
            ->with(['items', 'client'])
            ->findOrFail($invoiceId);

        if ($invoice->sunat_status === 'accepted') {
            return response()->json([
                'success' => false,
                'message' => 'El comprobante ya fue aceptado por SUNAT',
            ], 422);
        }

        $sunatResponse = $this->sunatService->sendInvoice($invoice);

        if ($sunatResponse['success']) {
            $invoice->update([
                'sunat_status' => 'accepted',
                'sunat_response' => $sunatResponse['data'],
                'hash' => $sunatResponse['data']['hash'] ?? null,
            ]);
        } else {
            $invoice->update([
                'sunat_status' => 'rejected',
                'sunat_response' => $sunatResponse,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $sunatResponse['success'] ? 'Comprobante aceptado' : 'Comprobante rechazado',
            'data' => $invoice->fresh(),
            'sunat' => $sunatResponse,
        ]);
    }

    /**
     * Obtener siguiente serie según tipo de documento
     */
    private function getNextSeries(Company $company, string $documentType): string
    {
        $prefixes = [
            '01' => 'F',    // Factura
            '03' => 'B',    // Boleta
            '07' => 'FC',   // Nota de crédito
            '08' => 'FD',   // Nota de débito
        ];

        return ($prefixes[$documentType] ?? 'X') . '001';
    }

    /**
     * Obtener siguiente número correlativo
     */
    private function getNextNumber(string $companyId, string $series): string
    {
        $lastInvoice = Invoice::where('company_id', $companyId)
            ->where('series', $series)
            ->orderBy('number', 'desc')
            ->first();

        $nextNumber = $lastInvoice ? intval($lastInvoice->number) + 1 : 1;

        return str_pad($nextNumber, 8, '0', STR_PAD_LEFT);
    }
}
