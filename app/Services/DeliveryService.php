<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DeliveryService
{
    protected string $mapboxToken;

    public function __construct()
    {
        $this->mapboxToken = config('services.mapbox.token');
    }

    /**
     * Calculate distance between two coordinates using Mapbox Directions API
     */
    public function calculateDistance(float $fromLat, float $fromLng, float $toLat, float $toLng): ?float
    {
        if (!$this->mapboxToken) {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->get("https://api.mapbox.com/directions/v5/mapbox/driving/{$fromLng},{$fromLat};{$toLng},{$toLat}", [
                    'access_token' => $this->mapboxToken,
                    'geometries' => 'geojson',
                    'overview' => 'false',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $distance = $data['routes'][0]['distance'] ?? null; // in meters
                return $distance ? $distance / 1000 : null; // convert to km
            }
        } catch (\Exception $e) {
            // Log error but don't fail
            \Log::warning('Mapbox distance calculation failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Calculate delivery fee based on distance
     */
    public function calculateDeliveryFee(?float $distanceKm = null): float
    {
        $baseFee = config('services.hotel.base_delivery_fee', 50.00);
        $perKmFee = config('services.hotel.delivery_fee_per_km', 20.00);

        if (!$distanceKm) {
            return $baseFee;
        }

        return $baseFee + ($distanceKm * $perKmFee);
    }

    /**
     * Get hotel coordinates
     */
    public function getHotelCoordinates(): array
    {
        return [
            'lat' => config('services.hotel.latitude'),
            'lng' => config('services.hotel.longitude'),
        ];
    }

    /**
     * Calculate delivery fee for an order
     */
    public function calculateOrderDeliveryFee(float $customerLat, float $customerLng): float
    {
        $hotel = $this->getHotelCoordinates();
        $distance = $this->calculateDistance($hotel['lat'], $hotel['lng'], $customerLat, $customerLng);

        return $this->calculateDeliveryFee($distance);
    }
}
