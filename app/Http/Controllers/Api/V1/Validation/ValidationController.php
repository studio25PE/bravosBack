<?php

namespace App\Http\Controllers\Api\V1\Validation;

use App\Http\Controllers\Controller;
use App\Services\Validation\DocumentValidationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ValidationController extends Controller
{
    protected DocumentValidationService $validationService;

    public function __construct(DocumentValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    /**
     * Validate RUC number and get company info from SUNAT
     */
    public function validateRuc(Request $request): JsonResponse
    {
        $request->validate([
            'ruc' => 'required|string|size:11|regex:/^[0-9]+$/',
        ]);

        try {
            $data = $this->validationService->validateRuc($request->ruc);

            if (!$data) {
                return response()->json([
                    'valid' => false,
                    'message' => 'RUC no encontrado o no válido',
                ], 404);
            }

            return response()->json([
                'valid' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'valid' => false,
                'message' => 'Error al validar RUC: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate DNI number and get person info
     */
    public function validateDni(Request $request): JsonResponse
    {
        $request->validate([
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
        ]);

        try {
            $data = $this->validationService->validateDni($request->dni);

            if (!$data) {
                return response()->json([
                    'valid' => false,
                    'message' => 'DNI no encontrado o no válido',
                ], 404);
            }

            return response()->json([
                'valid' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'valid' => false,
                'message' => 'Error al validar DNI: ' . $e->getMessage(),
            ], 500);
        }
    }
}
