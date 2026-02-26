<?php

namespace App\Services\Shipping\Providers;

use App\Models\Shipment;

class OlvaProvider extends BaseShippingProvider
{
    protected string $productionUrl = 'https://api.olva.com.pe/api/v1';
    protected string $sandboxUrl = 'https://sandbox.olva.com.pe/api/v1';
    
    protected function getBaseUrl(): string
    {
        $this->baseUrl = $this->sandbox ? $this->sandboxUrl : $this->productionUrl;
        return $this->baseUrl;
    }
    
    protected function getAuthHeaders(): array
    {
        $token = $this->getCredential('api_token');
        return [
            'Authorization' => "Bearer {$token}",
        ];
    }
    
    public function testConnection(): array
    {
        $this->getBaseUrl();
        
        if (empty($this->getCredential('api_token'))) {
            return [
                'success' => false,
                'message' => 'Token de API no configurado',
            ];
        }
        
        $response = $this->makeRequest('get', '/status', [], $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'message' => $response['success'] 
                ? 'Conexión exitosa con Olva Courier' 
                : ($response['error'] ?? 'Error de conexión'),
        ];
    }
    
    public function generateLabel(Shipment $shipment): array
    {
        $this->getBaseUrl();
        
        $data = [
            'reference' => $shipment->tracking_number,
            'recipient' => [
                'name' => $shipment->recipient_name,
                'phone' => $this->formatPhone($shipment->recipient_phone),
                'email' => $shipment->recipient_email,
            ],
            'address' => [
                'street' => $shipment->delivery_address,
                'district' => $shipment->delivery_district_id,
                'reference' => $shipment->delivery_reference,
            ],
            'package' => [
                'weight' => $shipment->package_weight ?? 0.5,
                'length' => $shipment->package_length ?? 10,
                'width' => $shipment->package_width ?? 10,
                'height' => $shipment->package_height ?? 10,
                'declared_value' => $shipment->declared_value ?? 0,
            ],
            'service_type' => 'standard', // or 'express'
            'is_cod' => $shipment->is_cod,
            'cod_amount' => $shipment->cod_amount ?? 0,
        ];
        
        $response = $this->makeRequest('post', '/shipments', $data, $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'tracking_number' => $response['data']['tracking_number'] ?? null,
                'label_url' => $response['data']['label_url'] ?? null,
                'external_id' => $response['data']['id'] ?? null,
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
        
        $response = $this->makeRequest('get', "/tracking/{$trackingNumber}", [], $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'status' => $response['data']['status'] ?? 'unknown',
                'events' => $response['data']['events'] ?? [],
                'estimated_delivery' => $response['data']['estimated_delivery'] ?? null,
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
            'shipment_ids' => $shipmentIds,
            'pickup_date' => $pickupData['date'],
            'time_from' => $pickupData['time_from'],
            'time_to' => $pickupData['time_to'],
            'address' => $pickupData['address'] ?? null,
            'notes' => $pickupData['notes'] ?? null,
        ];
        
        $response = $this->makeRequest('post', '/pickups', $data, $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'pickup_id' => $response['data']['id'] ?? null,
            'message' => $response['success'] 
                ? 'Recojo programado correctamente' 
                : ($response['error'] ?? 'Error al programar recojo'),
        ];
    }
    
    public function cancelShipment(Shipment $shipment): array
    {
        $this->getBaseUrl();
        
        $externalId = $shipment->external_tracking;
        
        $response = $this->makeRequest('delete', "/shipments/{$externalId}", [], $this->getAuthHeaders());
        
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
            'origin_district' => $origin['district_id'],
            'destination_district' => $destination['district_id'],
            'weight' => $package['weight'] ?? 0.5,
            'declared_value' => $package['declared_value'] ?? 0,
        ];
        
        $response = $this->makeRequest('post', '/rates', $data, $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'rates' => $response['data']['rates'] ?? [],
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
        $this->getBaseUrl();
        
        $endpoint = '/agencies';
        if ($districtId) {
            $endpoint .= "?district={$districtId}";
        }
        
        $response = $this->makeRequest('get', $endpoint, [], $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'agencies' => $response['data']['agencies'] ?? [],
            ];
        }
        
        return [
            'success' => false,
            'agencies' => [],
        ];
    }
}
