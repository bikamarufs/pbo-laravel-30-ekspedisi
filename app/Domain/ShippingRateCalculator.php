<?php

namespace App\Domain;

use InvalidArgumentException;

/**
 * Materi 4-5 PBO: Constructor, Destructor, & Encapsulation pada kalkulator tarif.
 */
class ShippingRateCalculator
{
    private float $baseRate;
    private float $ratePerKg;
    private float $ratePerKm;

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

        $multiplier = match (strtolower($serviceType)) {
            'express' => 1.8,
            'kargo' => 0.85,
            default => 1.0,
        };

        $raw = ($this->baseRate + ($chargeableWeight * $this->ratePerKg) + ($distanceKm * $this->ratePerKm)) * $multiplier;
        return round($raw, 2);
    }

    /**
     * @return array<int, string>
     */
    public static function getAuditLogs(): array
    {
        return self::$auditLogs;
    }
}
