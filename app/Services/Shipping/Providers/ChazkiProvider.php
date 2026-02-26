<?php

namespace App\Services\Shipping\Providers;

use App\Models\Shipment;

class ChazkiProvider extends BaseShippingProvider
{
    protected string $productionUrl = 'https://api.chazki.com/v1';
    protected string $sandboxUrl = 'https://sandbox-api.chazki.com/v1';
    
    protected function getBaseUrl(): string
    {
        $this->baseUrl = $this->sandbox ? $this->sandboxUrl : $this->productionUrl;
        return $this->baseUrl;
    }
    
    protected function getAuthHeaders(): array
    {
        $apiKey = $this->getCredential('api_key');
        $enterpriseKey = $this->getCredential('enterprise_key');
        
        return [
            'X-Api-Key' => $apiKey,
            'X-Enterprise-Key' => $enterpriseKey,
        ];
    }
    
    public function testConnection(): array
    {
        $this->getBaseUrl();
        
        if (empty($this->getCredential('api_key')) || empty($this->getCredential('enterprise_key'))) {
            return [
                'success' => false,
                'message' => 'Credenciales de API no configuradas',
            ];
        }
        
        $response = $this->makeRequest('get', '/account/info', [], $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'message' => $response['success'] 
                ? 'Conexión exitosa con Chazki' 
                : ($response['error'] ?? 'Error de conexión'),
        ];
    }
    
    public function generateLabel(Shipment $shipment): array
    {
        $this->getBaseUrl();
        
        $data = [
            'referenceId' => $shipment->tracking_number,
            'packageContent' => 'Productos de tienda online',
            'recipient' => [
                'name' => $shipment->recipient_name,
                'phone' => $this->formatPhone($shipment->recipient_phone),
                'email' => $shipment->recipient_email,
            ],
            'dropoff' => [
                'address' => $shipment->delivery_address,
                'district' => $shipment->delivery_district_id,
                'reference' => $shipment->delivery_reference,
                'notes' => $shipment->delivery_notes,
            ],
            'package' => [
                'size' => $this->calculatePackageSize($shipment),
                'weight' => $shipment->package_weight ?? 0.5,
                'declaredValue' => $shipment->declared_value ?? 0,
            ],
            'serviceType' => 'regular', // 'express', 'same_day', 'next_day'
            'paymentMethod' => $shipment->is_cod ? 'COD' : 'PREPAID',
            'codAmount' => $shipment->is_cod ? ($shipment->cod_amount ?? 0) : 0,
        ];
        
        $response = $this->makeRequest('post', '/deliveries', $data, $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'tracking_number' => $response['data']['trackingId'] ?? null,
                'label_url' => $response['data']['labelUrl'] ?? null,
                'external_id' => $response['data']['deliveryId'] ?? null,
            ];
        }
        
        return [
            'success' => false,
            'error' => $response['error'] ?? 'Error al generar etiqueta',
        ];
    }
    
    public function getTracking(string $trackingNumber): array
    {
        $this->getBaseUrl();
        
        $response = $this->makeRequest('get', "/deliveries/{$trackingNumber}/tracking", [], $this->getAuthHeaders());
        
        if ($response['success']) {
            $events = collect($response['data']['history'] ?? [])->map(function ($event) {
                return [
                    'date' => $event['timestamp'] ?? null,
                    'status' => $event['status'] ?? null,
                    'description' => $event['message'] ?? null,
                    'location' => $event['location'] ?? null,
                    'driver' => $event['driver'] ?? null,
                ];
            })->toArray();
            
            return [
                'success' => true,
                'status' => $response['data']['status'] ?? 'unknown',
                'events' => $events,
                'estimated_delivery' => $response['data']['eta'] ?? null,
                'driver' => $response['data']['assignedDriver'] ?? null,
            ];
        }
        
        return [
            'success' => false,
            'error' => $response['error'] ?? 'Error al obtener tracking',
        ];
    }
    
    public function requestPickup(array $shipmentIds, array $pickupData): array
    {
        $this->getBaseUrl();
        
        $data = [
            'deliveryIds' => $shipmentIds,
            'pickupDate' => $pickupData['date'],
            'timeSlot' => [
                'start' => $pickupData['time_from'],
                'end' => $pickupData['time_to'],
            ],
            'pickupAddress' => $pickupData['address'] ?? null,
            'instructions' => $pickupData['notes'] ?? null,
        ];
        
        $response = $this->makeRequest('post', '/pickups/schedule', $data, $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'pickup_id' => $response['data']['pickupId'] ?? null,
            'message' => $response['success'] 
                ? 'Recojo programado correctamente' 
                : ($response['error'] ?? 'Error al programar recojo'),
        ];
    }
    
    public function cancelShipment(Shipment $shipment): array
    {
        $this->getBaseUrl();
        
        $externalId = $shipment->external_tracking;
        
        $response = $this->makeRequest('post', "/deliveries/{$externalId}/cancel", [
            'reason' => 'Cancelled by merchant',
        ], $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'message' => $response['success'] 
                ? 'Envío cancelado correctamente' 
                : ($response['error'] ?? 'Error al cancelar envío'),
        ];
    }
    
    public function getRates(array $origin, array $destination, array $package): array
    {
        $this->getBaseUrl();
        
        $data = [
            'pickup' => [
                'district' => $origin['district_id'],
            ],
            'dropoff' => [
                'district' => $destination['district_id'],
            ],
            'package' => [
                'size' => $package['size'] ?? 'medium',
                'weight' => $package['weight'] ?? 0.5,
            ],
        ];
        
        $response = $this->makeRequest('post', '/quotes', $data, $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'rates' => collect($response['data']['services'] ?? [])->map(function ($rate) {
                    return [
                        'service' => $rate['type'] ?? 'regular',
                        'price' => $rate['price'] ?? 0,
                        'delivery_time' => $rate['estimatedTime'] ?? null,
                    ];
                })->toArray(),
            ];
        }
        
        return [
            'success' => false,
            'error' => $response['error'] ?? 'Error al obtener tarifas',
            'rates' => [],
        ];
    }
    
    public function getAgencies(?string $districtId = null): array
    {
        // Chazki mainly does door-to-door delivery
        return [
            'success' => true,
            'agencies' => [],
        ];
    }
    
    /**
     * Calculate package size based on dimensions
     */
    private function calculatePackageSize(Shipment $shipment): string
    {
        $volume = ($shipment->package_length ?? 10) * 
                  ($shipment->package_width ?? 10) * 
                  ($shipment->package_height ?? 10);
        
        if ($volume <= 1000) {
            return 'small';
        } elseif ($volume <= 8000) {
            return 'medium';
        } elseif ($volume <= 27000) {
            return 'large';
        } else {
            return 'xlarge';
        }
    }
}
