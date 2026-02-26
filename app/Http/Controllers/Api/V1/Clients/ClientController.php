<?php

namespace App\Http\Controllers\Api\V1\Clients;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Services\Validation\DocumentValidationService;

class ClientController extends Controller
{
    protected DocumentValidationService $validationService;

    public function __construct(DocumentValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    /**
     * Lista todos los clientes de la empresa
     */
    public function index(Request $request, string $companyId): JsonResponse
    {
        $query = Client::where('company_id', $companyId);

        // Búsqueda
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        // Filtro por tipo de documento
        if ($request->has('document_type')) {
            $query->where('document_type', $request->get('document_type'));
        }

        // Filtro por estado
        if ($request->has('status')) {
            $query->where('is_active', $request->get('status') === 'active');
        }

        // Ordenamiento
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginación
        $perPage = $request->get('per_page', 15);
        $clients = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $clients->items(),
            'meta' => [
                'current_page' => $clients->currentPage(),
                'last_page' => $clients->lastPage(),
                'per_page' => $clients->perPage(),
                'total' => $clients->total(),
            ],
        ]);
    }

    /**
     * Crear un nuevo cliente
     */
    public function store(Request $request, string $companyId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'document_type' => 'required|in:DNI,RUC,CE,PASAPORTE',
            'document_number' => 'required|string',
            'name' => 'required|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'ubigeo' => 'nullable|string|max:6',
            'credit_limit' => 'nullable|numeric|min:0',
            'credit_days' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Verificar si ya existe un cliente con el mismo documento
        $exists = Client::where('company_id', $companyId)
            ->where('document_number', $request->document_number)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un cliente con este número de documento',
            ], 422);
        }

        // Validar documento con SUNAT/RENIEC si es RUC o DNI
        if (in_array($request->document_type, ['DNI', 'RUC'])) {
            $validation = $request->document_type === 'RUC'
                ? $this->validationService->validateRuc($request->document_number)
                : $this->validationService->validateDni($request->document_number);

            if (!$validation['success'] && $request->get('validate_document', true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo validar el documento',
                    'validation' => $validation,
                ], 422);
            }

            // Autocompletar datos si la validación fue exitosa
            if ($validation['success'] && !$request->has('name')) {
                $request->merge(['name' => $validation['data']['name'] ?? $request->name]);
            }
        }

        $client = Client::create([
            'company_id' => $companyId,
            'document_type' => $request->document_type,
            'document_number' => $request->document_number,
            'name' => $request->name,
            'trade_name' => $request->trade_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'ubigeo' => $request->ubigeo,
            'credit_limit' => $request->credit_limit ?? 0,
            'credit_days' => $request->credit_days ?? 0,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Cliente creado exitosamente',
            'data' => $client,
        ], 201);
    }

    /**
     * Mostrar un cliente específico
     */
    public function show(string $companyId, string $clientId): JsonResponse
    {
        $client = Client::where('company_id', $companyId)
            ->with(['invoices' => function ($query) {
                $query->latest()->limit(10);
            }])
            ->findOrFail($clientId);

        return response()->json([
            'success' => true,
            'data' => $client,
        ]);
    }

    /**
     * Actualizar un cliente
     */
    public function update(Request $request, string $companyId, string $clientId): JsonResponse
    {
        $client = Client::where('company_id', $companyId)->findOrFail($clientId);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'ubigeo' => 'nullable|string|max:6',
            'credit_limit' => 'nullable|numeric|min:0',
            'credit_days' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $client->update($request->only([
            'name',
            'trade_name',
            'email',
            'phone',
            'address',
            'ubigeo',
            'credit_limit',
            'credit_days',
            'is_active',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Cliente actualizado exitosamente',
            'data' => $client->fresh(),
        ]);
    }

    /**
     * Eliminar un cliente (soft delete)
     */
    public function destroy(string $companyId, string $clientId): JsonResponse
    {
        $client = Client::where('company_id', $companyId)->findOrFail($clientId);

        // Verificar si tiene documentos asociados
        if ($client->invoices()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar el cliente porque tiene documentos asociados',
            ], 422);
        }

        $client->delete();

        return response()->json([
            'success' => true,
            'message' => 'Cliente eliminado exitosamente',
        ]);
    }

    /**
     * Buscar cliente por documento
     */
    public function searchByDocument(Request $request, string $companyId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'document_type' => 'required|in:DNI,RUC',
            'document_number' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Primero buscar en la base de datos local
        $client = Client::where('company_id', $companyId)
            ->where('document_number', $request->document_number)
            ->first();

        if ($client) {
            return response()->json([
                'success' => true,
                'source' => 'local',
                'data' => $client,
            ]);
        }

        // Si no existe, consultar a SUNAT/RENIEC
        $validation = $request->document_type === 'RUC'
            ? $this->validationService->validateRuc($request->document_number)
            : $this->validationService->validateDni($request->document_number);

        if ($validation['success']) {
            return response()->json([
                'success' => true,
                'source' => 'external',
                'data' => $validation['data'],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No se encontró información para el documento proporcionado',
        ], 404);
    }
}
