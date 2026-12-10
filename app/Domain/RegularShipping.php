<?php

namespace App\Domain;

/**
 * Materi 6-7 PBO: Inheritance & Polymorphism (Layanan Reguler, SLA 3-5 hari).
 */
class RegularShipping extends ShippingService
{
    public function __construct()
    {
        parent::__construct(baseFee: 8000.0, ratePerKg: 5000.0, ratePerKm: 50.0);
    }

    public function getServiceLabel(): string
    {
        return 'reguler';
    }

    public function calculateCost(float $weight, float $distance): float
    {
        $this->validateInputs($weight, $distance);
        return round($this->baseFee + ($weight * $this->ratePerKg) + ($distance * $this->ratePerKm), 2);
    }

    public function getEstimatedDays(): int
    {
        return 4;
    }

    public function getMaxSlaDays(): int
    {
        return 5;
    }
}
