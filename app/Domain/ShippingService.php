<?php

namespace App\Domain;

use InvalidArgumentException;

/**
 * Materi 6, 7, & 8 PBO: Parent class Inheritance & Abstraction untuk layanan pengiriman.
 */
abstract class ShippingService extends AbstractShipmentProcessor
{
    protected float $baseFee;
    protected float $ratePerKg;
    protected float $ratePerKm;

    public function __construct(float $baseFee, float $ratePerKg, float $ratePerKm)
    {
        $this->baseFee = $baseFee;
        $this->ratePerKg = $ratePerKg;
        $this->ratePerKm = $ratePerKm;
    }

    abstract public function getServiceLabel(): string;

    abstract public function getEstimatedDays(): int;

    abstract public function getMaxSlaDays(): int;

    public function getProcessorCode(): string
    {
        return strtoupper($this->getServiceLabel());
    }

    protected function validateInputs(float $weight, float $distance): void
    {
        if ($weight <= 0) {
            throw new InvalidArgumentException('Berat pengiriman harus lebih dari 0 kg.');
        }
        if ($distance < 0) {
            throw new InvalidArgumentException('Jarak pengiriman tidak boleh negatif.');
        }
    }

    /**
     * Factory helper untuk mengembalikan instance layanan sesuai pilihan (Polymorphism).
     */
    public static function forType(string $serviceType): self
    {
        return match (strtolower(trim($serviceType))) {
            'express' => new ExpressShipping(),
            'kargo' => new CargoShipping(),
            'reguler' => new RegularShipping(),
            default => throw new InvalidArgumentException("Jenis layanan tidak tersedia: {$serviceType}"),
        };
    }
}
