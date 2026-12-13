<?php

namespace App\Domain;

/**
 * Materi 6–7 PBO: Inheritance & Polymorphism — Layanan Pengiriman Reguler (SLA 3–5 hari).
 */
class RegularShipment extends Shipment
{
    public function __construct(
        string $trackingNumber = '',
        string $originCity = 'Pringsewu',
        string $destinationCity = 'Jakarta',
        string $currentStatus = 'Pending'
    ) {
        parent::__construct(
            baseFee: 8000.0,
            ratePerKg: 5000.0,
            ratePerKm: 50.0,
            trackingNumber: $trackingNumber,
            originCity: $originCity,
            destinationCity: $destinationCity,
            currentStatus: $currentStatus
        );
    }

    public function calculateCost(float $weight, float $distance): float
    {
        $this->validateCostInputs($weight, $distance);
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

    public function getServiceLabel(): string
    {
        return 'reguler';
    }

    public function getServiceCode(): string
    {
        return 'REG';
    }
}
