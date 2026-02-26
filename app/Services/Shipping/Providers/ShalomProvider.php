<?php

namespace App\Services\Shipping\Providers;

use App\Models\Shipment;

class ShalomProvider extends BaseShippingProvider
{
    protected string $productionUrl = 'https://api.shalomcargo.com.pe/api/v1';
    protected string $sandboxUrl = 'https://test-api.shalomcargo.com.pe/api/v1';
    
    protected function getBaseUrl(): string
    {
        $this->baseUrl = $this->sandbox ? $this->sandboxUrl : $this->productionUrl;
        return $this->baseUrl;
    }
    
    protected function getAuthHeaders(): array
    {
        $apiKey = $this->getCredential('api_key');
        $apiSecret = $this->getCredential('api_secret');
        
        return [
            'X-API-Key' => $apiKey,
            'X-API-Secret' => $apiSecret,
        ];
    }
    
    public function testConnection(): array
    {
        $this->getBaseUrl();
        
        if (empty($this->getCredential('api_key')) || empty($this->getCredential('api_secret'))) {
            return [
                'success' => false,
                'message' => 'Credenciales de API no configuradas',
            ];
        }
        
        $response = $this->makeRequest('get', '/ping', [], $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'message' => $response['success'] 
                ? 'Conexión exitosa con Shalom Cargo' 
                : ($response['error'] ?? 'Error de conexión'),
        ];
    }
    
    public function generateLabel(Shipment $shipment): array
    {
        $this->getBaseUrl();
        
        $data = [
            'referencia_cliente' => $shipment->tracking_number,
            'destinatario' => [
                'nombres' => $shipment->recipient_name,
                'telefono' => $this->formatPhone($shipment->recipient_phone),
                'correo' => $shipment->recipient_email,
            ],
            'direccion_entrega' => [
                'direccion' => $shipment->delivery_address,
                'ubigeo' => $shipment->delivery_district_id,
                'referencia' => $shipment->delivery_reference,
            ],
            'paquete' => [
                'peso' => $shipment->package_weight ?? 0.5,
                'largo' => $shipment->package_length ?? 10,
                'ancho' => $shipment->package_width ?? 10,
                'alto' => $shipment->package_height ?? 10,
                'valor_declarado' => $shipment->declared_value ?? 0,
            ],
            'tipo_servicio' => 'terrestre', // or 'aereo'
            'contra_entrega' => $shipment->is_cod,
            'monto_cobrar' => $shipment->cod_amount ?? 0,
        ];
        
        $response = $this->makeRequest('post', '/envios', $data, $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'tracking_number' => $response['data']['numero_guia'] ?? null,
                'label_url' => $response['data']['url_etiqueta'] ?? null,
                'external_id' => $response['data']['id_envio'] ?? null,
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
        
        $response = $this->makeRequest('get', "/envios/{$trackingNumber}/seguimiento", [], $this->getAuthHeaders());
        
        if ($response['success']) {
            $events = collect($response['data']['eventos'] ?? [])->map(function ($event) {
                return [
                    'date' => $event['fecha'] ?? null,
                    'status' => $event['estado'] ?? null,
                    'description' => $event['descripcion'] ?? null,
                    'location' => $event['ubicacion'] ?? null,
                ];
            })->toArray();
            
            return [
                'success' => true,
                'status' => $response['data']['estado_actual'] ?? 'unknown',
                'events' => $events,
                'estimated_delivery' => $response['data']['fecha_estimada_entrega'] ?? null,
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
            'numeros_guia' => $shipmentIds,
            'fecha_recojo' => $pickupData['date'],
            'hora_desde' => $pickupData['time_from'],
            'hora_hasta' => $pickupData['time_to'],
            'direccion_recojo' => $pickupData['address'] ?? null,
            'observaciones' => $pickupData['notes'] ?? null,
        ];
        
        $response = $this->makeRequest('post', '/recojos', $data, $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'pickup_id' => $response['data']['id_recojo'] ?? null,
            'message' => $response['success'] 
                ? 'Recojo programado correctamente' 
                : ($response['error'] ?? 'Error al programar recojo'),
        ];
    }
    
    public function cancelShipment(Shipment $shipment): array
    {
        $this->getBaseUrl();
        
        $externalId = $shipment->external_tracking;
        
        $response = $this->makeRequest('post', "/envios/{$externalId}/anular", [], $this->getAuthHeaders());
        
        return [
            'success' => $response['success'],
            'message' => $response['success'] 
                ? 'Envío anulado correctamente' 
                : ($response['error'] ?? 'Error al anular envío'),
        ];
    }
    
    public function getRates(array $origin, array $destination, array $package): array
    {
        $this->getBaseUrl();
        
        $data = [
            'ubigeo_origen' => $origin['district_id'],
            'ubigeo_destino' => $destination['district_id'],
            'peso' => $package['weight'] ?? 0.5,
            'valor_declarado' => $package['declared_value'] ?? 0,
        ];
        
        $response = $this->makeRequest('post', '/tarifas/cotizar', $data, $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'rates' => collect($response['data']['tarifas'] ?? [])->map(function ($rate) {
                    return [
                        'service' => $rate['tipo_servicio'] ?? 'standard',
                        'price' => $rate['precio'] ?? 0,
                        'delivery_days' => $rate['dias_entrega'] ?? null,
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
        $this->getBaseUrl();
        
        $endpoint = '/agencias';
        if ($districtId) {
            $endpoint .= "?ubigeo={$districtId}";
        }
        
        $response = $this->makeRequest('get', $endpoint, [], $this->getAuthHeaders());
        
        if ($response['success']) {
            return [
                'success' => true,
                'agencies' => collect($response['data']['agencias'] ?? [])->map(function ($agency) {
                    return [
                        'code' => $agency['codigo'] ?? null,
                        'name' => $agency['nombre'] ?? null,
                        'address' => $agency['direccion'] ?? null,
                        'district_id' => $agency['ubigeo'] ?? null,
                        'phone' => $agency['telefono'] ?? null,
                        'schedule' => $agency['horario'] ?? null,
                    ];
                })->toArray(),
            ];
        }
        
        return [
            'success' => false,
            'agencies' => [],
        ];
    }
}
