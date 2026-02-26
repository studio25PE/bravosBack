<?php

namespace App\Services\Validation;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DocumentValidationService
{
    protected string $apiUrl;
    protected string $apiToken;

    public function __construct()
    {
        $this->apiUrl = config('services.validation.url', 'https://api.apis.net.pe/v2');
        $this->apiToken = config('services.validation.token', '');
    }

    /**
     * Validate RUC and get company data
     */
    public function validateRuc(string $ruc): array
    {
        // Validate format
        if (!preg_match('/^(10|15|17|20)\d{9}$/', $ruc)) {
            return [
                'success' => false,
                'error' => 'Formato de RUC inválido',
            ];
        }

        // Check cache first
        $cacheKey = "ruc_{$ruc}";
        $cached = Cache::get($cacheKey);
        
        if ($cached) {
            return $cached;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiToken}",
            ])->get("{$this->apiUrl}/sunat/ruc", [
                'numero' => $ruc,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                $result = [
                    'success' => true,
                    'ruc' => $data['numeroDocumento'] ?? $ruc,
                    'name' => $data['nombre'] ?? '',
                    'trade_name' => $data['nombreComercial'] ?? null,
                    'address' => $data['direccion'] ?? '',
                    'ubigeo' => $data['ubigeo'] ?? '',
                    'department' => $data['departamento'] ?? '',
                    'province' => $data['provincia'] ?? '',
                    'district' => $data['distrito'] ?? '',
                    'status' => $data['estado'] ?? '',
                    'condition' => $data['condicion'] ?? '',
                    'type' => $data['tipo'] ?? '',
                ];

                // Cache for 24 hours
                Cache::put($cacheKey, $result, now()->addHours(24));

                return $result;
            }

            Log::warning('RUC validation failed', [
                'ruc' => $ruc,
                'response' => $response->json(),
            ]);

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'No se pudo validar el RUC',
            ];
        } catch (\Exception $e) {
            Log::error('RUC validation exception', [
                'ruc' => $ruc,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Error al consultar el RUC',
            ];
        }
    }

    /**
     * Validate DNI and get person data
     */
    public function validateDni(string $dni): array
    {
        // Validate format
        if (!preg_match('/^\d{8}$/', $dni)) {
            return [
                'success' => false,
                'error' => 'Formato de DNI inválido',
            ];
        }

        // Check cache first
        $cacheKey = "dni_{$dni}";
        $cached = Cache::get($cacheKey);
        
        if ($cached) {
            return $cached;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiToken}",
            ])->get("{$this->apiUrl}/reniec/dni", [
                'numero' => $dni,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                $result = [
                    'success' => true,
                    'dni' => $data['numeroDocumento'] ?? $dni,
                    'name' => trim(($data['nombres'] ?? '') . ' ' . ($data['apellidoPaterno'] ?? '') . ' ' . ($data['apellidoMaterno'] ?? '')),
                    'first_name' => $data['nombres'] ?? '',
                    'last_name_paternal' => $data['apellidoPaterno'] ?? '',
                    'last_name_maternal' => $data['apellidoMaterno'] ?? '',
                ];

                // Cache for 7 days
                Cache::put($cacheKey, $result, now()->addDays(7));

                return $result;
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'No se pudo validar el DNI',
            ];
        } catch (\Exception $e) {
            Log::error('DNI validation exception', [
                'dni' => $dni,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => 'Error al consultar el DNI',
            ];
        }
    }

    /**
     * Validate document based on type
     */
    public function validate(string $type, string $number): array
    {
        return match (strtoupper($type)) {
            'RUC' => $this->validateRuc($number),
            'DNI' => $this->validateDni($number),
            default => [
                'success' => false,
                'error' => 'Tipo de documento no soportado para validación',
            ],
        };
    }
}
