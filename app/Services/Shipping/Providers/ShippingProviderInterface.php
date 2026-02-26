<?php

namespace App\Services\Shipping\Providers;

use App\Models\Shipment;
use App\Models\ShippingProvider;

interface ShippingProviderInterface
{
    /**
     * Set the provider configuration
     */
    public function setProvider(ShippingProvider $provider): self;
    
    /**
     * Test API connection
     */
    public function testConnection(): array;
    
    /**
     * Generate shipping label
     */
    public function generateLabel(Shipment $shipment): array;
    
    /**
     * Get tracking information
     */
    public function getTracking(string $trackingNumber): array;
    
    /**
     * Request pickup
     */
    public function requestPickup(array $shipmentIds, array $pickupData): array;
    
    /**
     * Cancel shipment
     */
    public function cancelShipment(Shipment $shipment): array;
    
    /**
     * Get available rates for a destination
     */
    public function getRates(array $origin, array $destination, array $package): array;
    
    /**
     * Get list of agencies/pickup points
     */
    public function getAgencies(?string $districtId = null): array;
}
