<?php

namespace App\Domain;

use App\Interfaces\BillableInterface;
use InvalidArgumentException;

/**
 * Materi 4, 5, & 9 PBO: Constructor, Destructor, Encapsulation, & BillableInterface.
 */
class ShippingRateCalculator implements BillableInterface
{
    public static float $taxRate = 0.11;

    private float $baseRate;
    private float $ratePerKg;
    private float $ratePerKm;
    private float $lastWeight = 1.0;
    private float $lastDistance = 10.0;
    private string $lastServiceType = 'reguler';

    /** @var array<int, string> */
    private static array $auditLogs = [];

    public function __construct(
        float $baseRate = 8000.0,
        float $ratePerKg = 5000.0,
        float $ratePerKm = 50.0
    ) {
        $this->setBaseRate($baseRate);
        $this->setRatePerKg($ratePerKg);
        $this->setRatePerKm($ratePerKm);
    }

    public function __destruct()
    {
        self::$auditLogs[] = sprintf(
            '[%s] ShippingRateCalculator session finalized (baseRate=%.2f)',
            date('Y-m-d H:i:s'),
            $this->baseRate
        );
    }

    public function getBaseRate(): float
    {
        return $this->baseRate;
    }

    public function setBaseRate(float $baseRate): void
    {
        if ($baseRate < 0) {
            throw new InvalidArgumentException('Tarif dasar tidak boleh bernilai negatif.');
        }
        $this->baseRate = $baseRate;
    }

    public function getRatePerKg(): float
    {
        return $this->ratePerKg;
    }

    public function setRatePerKg(float $ratePerKg): void
    {
        if ($ratePerKg <= 0) {
            throw new InvalidArgumentException('Tarif per kg harus lebih besar dari 0.');
        }
        $this->ratePerKg = $ratePerKg;
    }

    public function getRatePerKm(): float
    {
        return $this->ratePerKm;
    }

    public function setRatePerKm(float $ratePerKm): void
    {
        if ($ratePerKm < 0) {
            throw new InvalidArgumentException('Tarif per km tidak boleh negatif.');
        }
        $this->ratePerKm = $ratePerKm;
    }

    public function calculate(float $chargeableWeight, float $distanceKm, string $serviceType = 'reguler'): float
    {
        if ($chargeableWeight <= 0) {
            throw new InvalidArgumentException('Berat tertagih harus lebih besar dari 0 kg.');
        }
        if ($distanceKm < 0) {
            throw new InvalidArgumentException('Jarak tempuh tidak boleh negatif.');
        }

        $this->lastWeight = $chargeableWeight;
        $this->lastDistance = $distanceKm;
        $this->lastServiceType = $serviceType;

        $multiplier = match (strtolower($serviceType)) {
            'express' => 1.8,
            'kargo' => 0.85,
            default => 1.0,
        };

        $raw = ($this->baseRate + ($chargeableWeight * $this->ratePerKg) + ($distanceKm * $this->ratePerKm)) * $multiplier;
        return round($raw, 2);
    }

    public static function calculateTax(float $amount): float
    {
        return round($amount * self::$taxRate, 2);
    }

    public function calculateTotalBill(): float
    {
        $subtotal = $this->calculate($this->lastWeight, $this->lastDistance, $this->lastServiceType);
        return round($subtotal + self::calculateTax($subtotal), 2);
    }

    /**
     * @return array<int, string>
     */
    public static function getAuditLogs(): array
    {
        return self::$auditLogs;
    }
}
