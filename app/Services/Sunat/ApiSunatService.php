<?php

namespace App\Services\Sunat;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApiSunatService
{
    protected string $baseUrl;
    protected ?string $token;
    protected string $mode;

    public function __construct()
    {
        $this->baseUrl = config('services.apisunat.url', 'https://back.apisunat.com');
    }

    /**
     * Configure the service for a specific company
     */
    public function forCompany(Company $company): self
    {
        $this->token = $company->apisunat_token;
        $this->mode = $company->apisunat_mode ?? 'test';
        return $this;
    }

    /**
     * Send invoice to SUNAT
     */
    public function sendInvoice(Invoice $invoice): array
    {
        $payload = $this->buildInvoicePayload($invoice);
        
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->token}",
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/api/v2/invoice", $payload);

            if ($response->successful()) {
                $data = $response->json();
                
                return [
                    'success' => true,
                    'hash' => $data['hash'] ?? null,
                    'cdr_description' => $data['cdrDescription'] ?? null,
                    'xml_url' => $data['xmlUrl'] ?? null,
                    'cdr_url' => $data['cdrUrl'] ?? null,
                    'pdf_url' => $data['pdfUrl'] ?? null,
                    'sunat_response' => $data,
                ];
            }

            Log::error('APISUNAT Error', [
                'invoice_id' => $invoice->id,
                'response' => $response->json(),
                'status' => $response->status(),
            ]);

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Error al enviar a SUNAT',
                'sunat_response' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error('APISUNAT Exception', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send credit note to SUNAT
     */
    public function sendCreditNote($creditNote): array
    {
        $payload = $this->buildCreditNotePayload($creditNote);
        
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->token}",
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/api/v2/credit-note", $payload);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'sunat_response' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Error al enviar nota de crédito',
                'sunat_response' => $response->json(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send dispatch guide to SUNAT
     */
    public function sendDispatchGuide($guide): array
    {
        $payload = $this->buildDispatchGuidePayload($guide);
        
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->token}",
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/api/v2/despatch", $payload);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'ticket' => $response->json()['ticket'] ?? null,
                    'sunat_response' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Error al enviar guía de remisión',
                'sunat_response' => $response->json(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check dispatch guide status
     */
    public function checkDispatchStatus(string $ticket): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->token}",
            ])->get("{$this->baseUrl}/api/v2/despatch/status/{$ticket}");

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Cancel invoice (void)
     */
    public function cancelInvoice(Invoice $invoice, string $reason): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->token}",
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/api/v2/voided", [
                'tipoDocumento' => $invoice->document_type,
                'serie' => $invoice->series,
                'correlativo' => $invoice->correlative,
                'fechaEmision' => $invoice->issue_date->format('Y-m-d'),
                'motivo' => $reason,
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'ticket' => $response->json()['ticket'] ?? null,
                    'sunat_response' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Error al anular comprobante',
                'sunat_response' => $response->json(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Test APISUNAT connection
     */
    public function testConnection(): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->token}",
            ])->get("{$this->baseUrl}/api/v2/user/me");

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Build invoice payload for APISUNAT
     */
    protected function buildInvoicePayload(Invoice $invoice): array
    {
        $company = $invoice->company;
        $client = $invoice->client;
        
        $items = [];
        foreach ($invoice->items as $item) {
            $items[] = [
                'codigoProducto' => $item->code,
                'unidadMedida' => $item->unit_code,
                'descripcion' => $item->description,
                'cantidad' => (float) $item->quantity,
                'valorUnitario' => round((float) $item->unit_price / 1.18, 4), // Sin IGV
                'precioUnitario' => (float) $item->unit_price,
                'subtotal' => (float) $item->subtotal,
                'tipoIgv' => $this->mapTaxType($item->tax_type),
                'igv' => (float) $item->tax_amount,
                'total' => (float) $item->total,
                'descuento' => (float) $item->discount_amount,
            ];
        }

        return [
            'personaId' => $this->token, // ID del contribuyente en APISUNAT
            'personaToken' => $this->token,
            'fileName' => "{$company->ruc}-{$invoice->document_type}-{$invoice->series}-{$invoice->correlative}",
            'documentBody' => [
                'tipoDocumento' => $invoice->document_type,
                'serie' => $invoice->series,
                'correlativo' => $invoice->correlative,
                'fechaEmision' => $invoice->issue_date->format('Y-m-d'),
                'fechaVencimiento' => $invoice->due_date?->format('Y-m-d'),
                'tipoMoneda' => $invoice->currency,
                'tipoOperacion' => $invoice->operation_type ?? '0101',
                'emisor' => [
                    'tipoDocumento' => '6', // RUC
                    'numDocumento' => $company->ruc,
                    'razonSocial' => $company->name,
                    'nombreComercial' => $company->trade_name ?? $company->name,
                    'ubigeo' => $company->ubigeo,
                    'direccion' => $company->address,
                ],
                'receptor' => [
                    'tipoDocumento' => $this->mapDocumentType($client->document_type),
                    'numDocumento' => $client->document_number,
                    'razonSocial' => $client->name,
                    'direccion' => $client->address,
                ],
                'detalles' => $items,
                'totales' => [
                    'subTotal' => (float) $invoice->subtotal,
                    'igv' => (float) $invoice->tax_igv,
                    'isc' => (float) $invoice->tax_isc,
                    'otrosTributos' => (float) $invoice->tax_other,
                    'descuentos' => (float) $invoice->total_discount,
                    'valorVenta' => (float) $invoice->subtotal,
                    'total' => (float) $invoice->total,
                ],
                'observacion' => $invoice->observation,
                'formaPago' => [
                    'tipo' => $invoice->payment_method === 'credit' ? 'Credito' : 'Contado',
                ],
            ],
        ];
    }

    /**
     * Build credit note payload
     */
    protected function buildCreditNotePayload($creditNote): array
    {
        // Similar structure to invoice but with reference to original document
        return [
            // ... implementation
        ];
    }

    /**
     * Build dispatch guide payload
     */
    protected function buildDispatchGuidePayload($guide): array
    {
        // Structure for dispatch guide
        return [
            // ... implementation
        ];
    }

    /**
     * Map tax type to SUNAT code
     */
    protected function mapTaxType(string $type): int
    {
        return match ($type) {
            'IGV' => 10, // Gravado - Operación Onerosa
            'EXONERADO' => 20, // Exonerado
            'INAFECTO' => 30, // Inafecto
            'GRATUITO' => 21, // Gratuito
            default => 10,
        };
    }

    /**
     * Map document type to SUNAT code
     */
    protected function mapDocumentType(string $type): string
    {
        return match ($type) {
            'RUC' => '6',
            'DNI' => '1',
            'CE' => '4',
            'PASAPORTE' => '7',
            default => '-',
        };
    }
}
