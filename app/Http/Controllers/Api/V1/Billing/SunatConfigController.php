<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SunatConfigController extends Controller
{
    public function show(Company $company): JsonResponse
    {
        // Placeholder - return company SUNAT config
        return response()->json([
            'data' => [
                'ruc' => $company->ruc,
                'razon_social' => $company->name,
                'direccion' => $company->address,
                'ubigeo' => $company->ubigeo,
                'sunat_user' => null,
                'sunat_password' => null,
                'certificate_path' => null,
                'environment' => 'beta',
            ],
        ]);
    }

    public function update(Request $request, Company $company): JsonResponse
    {
        // Placeholder
        return response()->json([
            'message' => 'Configuración actualizada',
        ]);
    }

    public function testConnection(Request $request, Company $company): JsonResponse
    {
        // Placeholder
        return response()->json([
            'success' => true,
            'message' => 'Conexión exitosa con SUNAT',
        ]);
    }
}
