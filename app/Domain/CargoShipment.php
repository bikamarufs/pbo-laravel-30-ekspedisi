<?php

namespace App\Domain;

/**
 * Materi 6–7 PBO: Inheritance & Polymorphism — Layanan Pengiriman Kargo (Min 10 kg, SLA 5–10 hari).
 */
class CargoShipment extends Shipment
{
    private float $minimumWeightKg = 10.0;

    public function __construct(
        string $trackingNumber = '',
        string $originCity = 'Pringsewu',
        string $destinationCity = 'Jakarta',
        string $currentStatus = 'Pending'
    ) {
        parent::__construct(
            baseFee: 25000.0,
            ratePerKg: 3500.0,
            ratePerKm: 35.0,
            trackingNumber: $trackingNumber,
            originCity: $originCity,
            destinationCity: $destinationCity,
            currentStatus: $currentStatus
        );
    }

    public function calculateCost(float $weight, float $distance): float
    {
        $this->validateCostInputs($weight, $distance);
        $billedWeight = max($this->minimumWeightKg, $weight);
        return round($this->baseFee + ($billedWeight * $this->ratePerKg) + ($distance * $this->ratePerKm), 2);
    }

    public function getEstimatedDays(): int
    {
        return 7;
    }

    public function getMaxSlaDays(): int
    {
        return 10;
    }

    public function getServiceLabel(): string
    {
        return 'kargo';
    }

    public function getServiceCode(): string
    {
        return 'CRG';
    }
}
