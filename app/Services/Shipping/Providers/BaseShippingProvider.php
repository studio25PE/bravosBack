<?php

namespace App\Services\Shipping\Providers;

use App\Models\Shipment;
use App\Models\ShippingProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

abstract class BaseShippingProvider implements ShippingProviderInterface
{
    protected ShippingProvider $provider;
    protected array $credentials = [];
    protected string $baseUrl = '';
    protected bool $sandbox = true;
    
    public function setProvider(ShippingProvider $provider): self
    {
        $this->provider = $provider;
        $this->credentials = $provider->credentials ?? [];
        $this->sandbox = $this->credentials['sandbox'] ?? true;
        
        return $this;
    }
    
    protected function getCredential(string $key, $default = null)
    {
        return $this->credentials[$key] ?? $default;
    }
    
    protected function makeRequest(string $method, string $endpoint, array $data = [], array $headers = []): array
    {
        $url = $this->baseUrl . $endpoint;
        
        $defaultHeaders = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
        
        $headers = array_merge($defaultHeaders, $headers);
        
        try {
            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->{$method}($url, $data);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                    'status_code' => $response->status(),
                ];
            }
            
            Log::error("Shipping API Error: {$this->provider->code}", [
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            
            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Error de comunicación con el courier',
                'status_code' => $response->status(),
            ];
            
        } catch (\Exception $e) {
            Log::error("Shipping API Exception: {$this->provider->code}", [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'error' => 'Error de conexión: ' . $e->getMessage(),
                'status_code' => 500,
            ];
        }
    }
    
    protected function formatAddress(array $address): string
    {
        return implode(', ', array_filter([
            $address['street'] ?? $address['address'] ?? '',
            $address['district'] ?? '',
            $address['province'] ?? '',
            $address['department'] ?? '',
        ]));
    }
    
    protected function formatPhone(string $phone): string
    {
        // Remove non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Add Peru country code if not present
        if (strlen($phone) === 9) {
            $phone = '51' . $phone;
        }
        
        return $phone;
    }
}
