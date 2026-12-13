<?php

namespace App\Domain;

/**
 * Materi 6–7 PBO: Inheritance & Polymorphism — Layanan Pengiriman Express (SLA 1–2 hari).
 */
class ExpressShipment extends Shipment
{
    private float $priorityHandlingFee = 5000.0;

    public function __construct(
        string $trackingNumber = '',
        string $originCity = 'Pringsewu',
        string $destinationCity = 'Jakarta',
        string $currentStatus = 'Pending'
    ) {
        parent::__construct(
            baseFee: 18000.0,
            ratePerKg: 9500.0,
            ratePerKm: 100.0,
            trackingNumber: $trackingNumber,
            originCity: $originCity,
            destinationCity: $destinationCity,
            currentStatus: $currentStatus
        );
    }

    public function calculateCost(float $weight, float $distance): float
    {
        $this->validateCostInputs($weight, $distance);
        return round(
            $this->baseFee + $this->priorityHandlingFee + ($weight * $this->ratePerKg) + ($distance * $this->ratePerKm),
            2
        );
    }

    public function getEstimatedDays(): int
    {
        return 2;
    }

    public function getMaxSlaDays(): int
    {
        return 2;
    }

    public function getServiceLabel(): string
    {
        return 'express';
    }

    public function getServiceCode(): string
    {
        return 'EXP';
    }
}
