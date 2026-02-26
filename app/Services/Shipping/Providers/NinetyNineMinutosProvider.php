<?php

namespace App\Services\Shipping\Providers;

use App\Models\Shipment;

class NinetyNineMinutosProvider extends BaseShippingProvider
{
    protected string $productionUrl = 'https://api.99minutos.com/api/v1';
    protected string $sandboxUrl = 'https://sandbox.99minutos.com/api/v1';
    
    protected function getBaseUrl(): string
    {
        $this->baseUrl = $this->sandbox ? $this->sandboxUrl : $this->productionUrl;
        return $this->baseUrl;
    }
    
    protected function getAuthHeaders(): array
    {
        $apiKey = $this->getCredential('api_key');
        
        return [
            'Authorization' => "Bearer {$apiKey}",
        ];
    }
    
    public function testConnection(): array
    {
        $this->getBaseUrl();
        
        if (empty($this->getCredential('api_key'))) {
            return [
                'success' => false,
                'message' => 'API Key no configurada',
            ];
        }
        
        $response = $this->makeRequest('get', '/account', [], $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'message' => $response['success'] 
                ? 'Conexión exitosa con 99 Minutos' 
                : ($response['error'] ?? 'Error de conexión'),
        ];
    }
    
    public function generateLabel(Shipment $shipment): array
    {
        $this->getBaseUrl();
        
        $data = [
            'clientOrderId' => $shipment->tracking_number,
            'recipient' => [
                'name' => $shipment->recipient_name,
                'phone' => $this->formatPhone($shipment->recipient_phone),
                'email' => $shipment->recipient_email,
            ],
            'deliveryAddress' => [
                'address' => $shipment->delivery_address,
                'postalCode' => $shipment->delivery_district_id,
                'reference' => $shipment->delivery_reference,
                'country' => 'PE',
            ],
            'parcel' => [
                'weight' => $shipment->package_weight ?? 0.5,
                'length' => $shipment->package_length ?? 10,
                'width' => $shipment->package_width ?? 10,
                'height' => $shipment->package_height ?? 10,
                'declaredValue' => $shipment->declared_value ?? 0,
            ],
            'serviceType' => 'express', // 99minutos specializes in express delivery
            'cashOnDelivery' => $shipment->is_cod ? [
                'amount' => $shipment->cod_amount ?? 0,
            ] : null,
        ];
        
        $response = $this->makeRequest('post', '/orders', $data, $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'tracking_number' => $response['data']['trackingNumber'] ?? null,
                'label_url' => $response['data']['labelUrl'] ?? null,
                'external_id' => $response['data']['orderId'] ?? null,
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
        
        $response = $this->makeRequest('get', "/orders/{$trackingNumber}/tracking", [], $this->getAuthHeaders());
        
        if ($response['success']) {
            $events = collect($response['data']['events'] ?? [])->map(function ($event) {
                return [
                    'date' => $event['timestamp'] ?? null,
                    'status' => $event['status'] ?? null,
                    'description' => $event['description'] ?? null,
                    'location' => $event['location'] ?? null,
                ];
            })->toArray();
            
            return [
                'success' => true,
                'status' => $response['data']['currentStatus'] ?? 'unknown',
                'events' => $events,
                'estimated_delivery' => $response['data']['estimatedDelivery'] ?? null,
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
            'orderIds' => $shipmentIds,
            'pickupDate' => $pickupData['date'],
            'timeWindow' => [
                'from' => $pickupData['time_from'],
                'to' => $pickupData['time_to'],
            ],
            'pickupAddress' => $pickupData['address'] ?? null,
            'notes' => $pickupData['notes'] ?? null,
        ];
        
        $response = $this->makeRequest('post', '/pickups', $data, $this->getAuthHeaders());
        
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
        
        $response = $this->makeRequest('post', "/orders/{$externalId}/cancel", [], $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'message' => $response['success'] 
                ? 'Orden cancelada correctamente' 
                : ($response['error'] ?? 'Error al cancelar orden'),
        ];
    }
    
    public function getRates(array $origin, array $destination, array $package): array
    {
        $this->getBaseUrl();
        
        $data = [
            'origin' => [
                'postalCode' => $origin['district_id'],
            ],
            'destination' => [
                'postalCode' => $destination['district_id'],
            ],
            'parcel' => [
                'weight' => $package['weight'] ?? 0.5,
                'declaredValue' => $package['declared_value'] ?? 0,
            ],
        ];
        
        $response = $this->makeRequest('post', '/rates', $data, $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'rates' => collect($response['data']['rates'] ?? [])->map(function ($rate) {
                    return [
                        'service' => $rate['serviceType'] ?? 'express',
                        'price' => $rate['price'] ?? 0,
                        'delivery_time' => $rate['deliveryTime'] ?? null, // In minutes for 99minutos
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
        // 99 Minutos mainly does door-to-door, no agencies
        return [
            'success' => true,
            'agencies' => [],
        ];
    }
}
