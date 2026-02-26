<?php

namespace App\Services\Shipping\Providers;

use App\Models\Shipment;
use Illuminate\Support\Str;

class ManualProvider extends BaseShippingProvider
{
    /**
     * Manual provider doesn't need API connection
     */
    public function testConnection(): array
    {
        return [
            'success' => true,
            'message' => 'Proveedor manual no requiere conexión API',
        ];
    }
    
    /**
     * Generate a manual tracking number
     */
    public function generateLabel(Shipment $shipment): array
    {
        $trackingNumber = 'MAN-' . strtoupper(Str::random(10));
        
        return [
            'success' => true,
            'tracking_number' => $trackingNumber,
            'label_url' => null, // Manual labels can be printed locally
            'external_id' => $trackingNumber,
        ];
    }
    
    /**
     * Manual tracking - return whatever events are stored locally
     */
    public function getTracking(string $trackingNumber): array
    {
        return [
            'success' => true,
            'status' => 'manual',
            'events' => [],
            'estimated_delivery' => null,
            'message' => 'Este envío se gestiona manualmente. Actualice el estado directamente en el sistema.',
        ];
    }
    
    /**
     * Manual pickup - just return success
     */
    public function requestPickup(array $shipmentIds, array $pickupData): array
    {
        return [
            'success' => true,
            'pickup_id' => 'MANUAL-' . now()->format('YmdHis'),
            'message' => 'Recojo manual registrado. Coordine directamente con el courier.',
        ];
    }
    
    /**
     * Cancel manual shipment
     */
    public function cancelShipment(Shipment $shipment): array
    {
        return [
            'success' => true,
            'message' => 'Envío manual cancelado',
        ];
    }
    
    /**
     * No rates for manual - configured manually
     */
    public function getRates(array $origin, array $destination, array $package): array
    {
        return [
            'success' => true,
            'rates' => [],
            'message' => 'Configure las tarifas manualmente en el sistema.',
        ];
    }
    
    /**
     * No agencies for manual provider
     */
    public function getAgencies(?string $districtId = null): array
    {
        return [
            'success' => true,
            'agencies' => [],
        ];
    }
}
