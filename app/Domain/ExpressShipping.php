<?php

namespace App\Domain;

/**
 * Materi 6-7 PBO: Inheritance & Polymorphism (Layanan Express, SLA 1-2 hari).
 */
class ExpressShipping extends ShippingService
{
    public function __construct()
    {
        parent::__construct(baseFee: 18000.0, ratePerKg: 9500.0, ratePerKm: 100.0);
    }

    public function getServiceLabel(): string
    {
        return 'express';
    }

    public function calculateCost(float $weight, float $distance): float
    {
        $this->validateInputs($weight, $distance);
        $priorityHandling = 5000.0;
        return round($this->baseFee + $priorityHandling + ($weight * $this->ratePerKg) + ($distance * $this->ratePerKm), 2);
    }

    public function getEstimatedDays(): int
    {
        return 2;
    }

    public function getMaxSlaDays(): int
    {
        return 2;
    }
}
