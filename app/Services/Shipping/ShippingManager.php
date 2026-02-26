<?php

namespace App\Services\Shipping;

use App\Models\Shipment;
use App\Models\ShippingProvider;
use App\Services\Shipping\Providers\ShippingProviderInterface;
use App\Services\Shipping\Providers\OlvaProvider;
use App\Services\Shipping\Providers\ShalomProvider;
use App\Services\Shipping\Providers\NinetyNineMinutosProvider;
use App\Services\Shipping\Providers\ChazkiProvider;
use App\Services\Shipping\Providers\ManualProvider;
use Illuminate\Support\Facades\Log;

class ShippingManager
{
    protected array $providers = [
        'olva' => OlvaProvider::class,
        'shalom' => ShalomProvider::class,
        '99minutos' => NinetyNineMinutosProvider::class,
        'chazki' => ChazkiProvider::class,
        'manual' => ManualProvider::class,
    ];
    
    /**
     * Get a shipping provider instance
     */
    public function getProvider(ShippingProvider $provider): ShippingProviderInterface
    {
        $code = $provider->code;
        
        if (!isset($this->providers[$code])) {
            throw new \InvalidArgumentException("Proveedor de envío '{$code}' no soportado");
        }
        
        $providerClass = $this->providers[$code];
        $instance = new $providerClass();
        
        return $instance->setProvider($provider);
    }
    
    /**
     * Test connection with a provider
     */
    public function testConnection(ShippingProvider $provider): array
    {
        try {
            $shippingProvider = $this->getProvider($provider);
            return $shippingProvider->testConnection();
        } catch (\Exception $e) {
            Log::error("Shipping connection test failed for {$provider->code}", [
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Generate shipping label for a shipment
     */
    public function generateLabel(Shipment $shipment): array
    {
        try {
            $provider = $shipment->provider;
            $shippingProvider = $this->getProvider($provider);
            
            $result = $shippingProvider->generateLabel($shipment);
            
            if ($result['success']) {
                $shipment->update([
                    'external_tracking' => $result['tracking_number'],
                    'label_url' => $result['label_url'] ?? null,
                    'external_id' => $result['external_id'] ?? null,
                    'status' => 'label_generated',
                    'label_generated_at' => now(),
                ]);
                
                Log::info("Shipping label generated", [
                    'shipment_id' => $shipment->id,
                    'tracking' => $result['tracking_number'],
                ]);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error("Shipping label generation failed", [
                'shipment_id' => $shipment->id,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'error' => 'Error al generar etiqueta: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Get tracking information for a shipment
     */
    public function getTracking(Shipment $shipment): array
    {
        try {
            $provider = $shipment->provider;
            $shippingProvider = $this->getProvider($provider);
            
            $trackingNumber = $shipment->external_tracking ?? $shipment->tracking_number;
            $result = $shippingProvider->getTracking($trackingNumber);
            
            if ($result['success']) {
                // Update shipment status if changed
                $newStatus = $this->mapProviderStatus($result['status'], $provider->code);
                
                if ($newStatus && $newStatus !== $shipment->status) {
                    $shipment->update([
                        'status' => $newStatus,
                        'tracking_events' => $result['events'],
                        'last_tracking_update' => now(),
                    ]);
                    
                    // Update order shipping status
                    if ($shipment->order) {
                        $shipment->order->update(['shipping_status' => $newStatus]);
                    }
                }
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error("Shipping tracking fetch failed", [
                'shipment_id' => $shipment->id,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'error' => 'Error al obtener tracking: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Request pickup for shipments
     */
    public function requestPickup(ShippingProvider $provider, array $shipmentIds, array $pickupData): array
    {
        try {
            $shippingProvider = $this->getProvider($provider);
            
            $result = $shippingProvider->requestPickup($shipmentIds, $pickupData);
            
            if ($result['success']) {
                // Update shipments status
                Shipment::whereIn('id', $shipmentIds)
                    ->update([
                        'status' => 'pickup_scheduled',
                        'pickup_scheduled_at' => $pickupData['date'] . ' ' . $pickupData['time_from'],
                    ]);
                
                Log::info("Pickup scheduled", [
                    'provider' => $provider->code,
                    'shipment_count' => count($shipmentIds),
                    'pickup_id' => $result['pickup_id'] ?? null,
                ]);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error("Pickup request failed", [
                'provider' => $provider->code,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'message' => 'Error al programar recojo: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Cancel a shipment
     */
    public function cancelShipment(Shipment $shipment, string $reason = ''): array
    {
        try {
            $provider = $shipment->provider;
            $shippingProvider = $this->getProvider($provider);
            
            $result = $shippingProvider->cancelShipment($shipment);
            
            if ($result['success']) {
                $shipment->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancel_reason' => $reason,
                ]);
                
                // Update order
                if ($shipment->order) {
                    $shipment->order->update(['shipping_status' => 'cancelled']);
                }
                
                Log::info("Shipment cancelled", [
                    'shipment_id' => $shipment->id,
                    'reason' => $reason,
                ]);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error("Shipment cancellation failed", [
                'shipment_id' => $shipment->id,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'message' => 'Error al cancelar envío: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Get shipping rates from a provider
     */
    public function getRates(ShippingProvider $provider, array $origin, array $destination, array $package): array
    {
        try {
            $shippingProvider = $this->getProvider($provider);
            return $shippingProvider->getRates($origin, $destination, $package);
            
        } catch (\Exception $e) {
            Log::error("Rate calculation failed", [
                'provider' => $provider->code,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'error' => 'Error al obtener tarifas: ' . $e->getMessage(),
                'rates' => [],
            ];
        }
    }
    
    /**
     * Get agencies from a provider
     */
    public function getAgencies(ShippingProvider $provider, ?string $districtId = null): array
    {
        try {
            $shippingProvider = $this->getProvider($provider);
            return $shippingProvider->getAgencies($districtId);
            
        } catch (\Exception $e) {
            Log::error("Agency fetch failed", [
                'provider' => $provider->code,
                'error' => $e->getMessage(),
            ]);
            
            return [
                'success' => false,
                'agencies' => [],
            ];
        }
    }
    
    /**
     * Map provider-specific status to our standard status
     */
    protected function mapProviderStatus(string $providerStatus, string $providerCode): ?string
    {
        // Normalize status to lowercase
        $status = strtolower($providerStatus);
        
        // Common status mappings
        $statusMap = [
            // Pending/Created
            'pending' => 'pending',
            'created' => 'pending',
            'registrado' => 'pending',
            
            // Label generated
            'label_generated' => 'label_generated',
            'label_ready' => 'label_generated',
            'etiqueta_generada' => 'label_generated',
            
            // Pickup scheduled
            'pickup_scheduled' => 'pickup_scheduled',
            'recojo_programado' => 'pickup_scheduled',
            
            // Picked up
            'picked_up' => 'picked_up',
            'collected' => 'picked_up',
            'recogido' => 'picked_up',
            
            // In transit
            'in_transit' => 'in_transit',
            'on_route' => 'in_transit',
            'en_transito' => 'in_transit',
            'en_ruta' => 'in_transit',
            
            // Out for delivery
            'out_for_delivery' => 'out_for_delivery',
            'delivering' => 'out_for_delivery',
            'en_reparto' => 'out_for_delivery',
            
            // Delivered
            'delivered' => 'delivered',
            'entregado' => 'delivered',
            'completed' => 'delivered',
            
            // Failed
            'failed' => 'failed',
            'delivery_failed' => 'failed',
            'fallido' => 'failed',
            'no_entregado' => 'failed',
            
            // Returned
            'returned' => 'returned',
            'devuelto' => 'returned',
            'return_to_sender' => 'returned',
            
            // Cancelled
            'cancelled' => 'cancelled',
            'canceled' => 'cancelled',
            'anulado' => 'cancelled',
        ];
        
        return $statusMap[$status] ?? null;
    }
    
    /**
     * Get list of supported providers
     */
    public function getSupportedProviders(): array
    {
        return [
            [
                'code' => 'olva',
                'name' => 'Olva Courier',
                'type' => 'courier',
                'description' => 'Servicio de courier nacional con cobertura a todo el Perú',
                'credentials_required' => ['api_token'],
                'features' => ['tracking', 'cod', 'agencies', 'pickup'],
            ],
            [
                'code' => 'shalom',
                'name' => 'Shalom Cargo',
                'type' => 'courier',
                'description' => 'Servicio de courier y carga con red de agencias',
                'credentials_required' => ['api_key', 'api_secret'],
                'features' => ['tracking', 'cod', 'agencies', 'pickup'],
            ],
            [
                'code' => '99minutos',
                'name' => '99 Minutos',
                'type' => 'courier',
                'description' => 'Entrega express en las principales ciudades',
                'credentials_required' => ['api_key'],
                'features' => ['tracking', 'express', 'same_day'],
            ],
            [
                'code' => 'chazki',
                'name' => 'Chazki',
                'type' => 'courier',
                'description' => 'Logística de última milla con seguimiento en tiempo real',
                'credentials_required' => ['api_key', 'enterprise_key'],
                'features' => ['tracking', 'cod', 'express', 'same_day'],
            ],
            [
                'code' => 'manual',
                'name' => 'Envío Manual',
                'type' => 'manual',
                'description' => 'Gestión manual de envíos sin integración API',
                'credentials_required' => [],
                'features' => [],
            ],
        ];
    }
}
