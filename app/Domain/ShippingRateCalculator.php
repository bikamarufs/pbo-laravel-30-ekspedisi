<?php

namespace App\Domain;

/**
 * Materi 1-3 PBO: Class, Object, Property & Method.
 * Menghitung estimasi ongkos kirim berdasarkan berat, jarak, dan tipe layanan.
 */
class ShippingRateCalculator
{
    public float $baseRate = 8000.0;
    public float $ratePerKg = 5000.0;
    public float $ratePerKm = 50.0;

    public function calculate(float $chargeableWeight, float $distanceKm, string $serviceType = 'reguler'): float
    {
        $multiplier = match (strtolower($serviceType)) {
            'express' => 1.8,
            'kargo' => 0.85,
            default => 1.0,
        };

        $raw = ($this->baseRate + ($chargeableWeight * $this->ratePerKg) + ($distanceKm * $this->ratePerKm)) * $multiplier;
        return round($raw, 2);
    }
}
