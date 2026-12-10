<?php

namespace App\Domain;

/**
 * Materi 1-3 PBO: Class, Object, Property & Method.
 * Merepresentasikan pesanan pengiriman barang beserta daftar paket dan status transisi.
 */
class ShipmentOrder
{
    public const STATUS_FLOW = [
        'Pending',
        'Picked Up',
        'In Transit',
        'Out for Delivery',
        'Delivered',
        'Returned',
    ];

    public string $trackingNumber = '';
    public string $originCity = '';
    public string $destinationCity = '';
    public string $serviceType = 'reguler';
    public string $currentStatus = 'Pending';

    /** @var PackageItem[] */
    public array $packages = [];

    public function addPackage(PackageItem $package): void
    {
        $this->packages[] = $package;
    }

    public function getTotalActualWeight(): float
    {
        return round(array_sum(array_map(fn (PackageItem $item) => $item->weightKg, $this->packages)), 2);
    }

    public function getTotalVolumetricWeight(): float
    {
        return round(array_sum(array_map(fn (PackageItem $item) => $item->calculateVolumetricWeight(), $this->packages)), 2);
    }

    public function getTotalChargeableWeight(): float
    {
        return max($this->getTotalActualWeight(), $this->getTotalVolumetricWeight());
    }

    public function canTransitionTo(string $nextStatus): bool
    {
        if (!in_array($nextStatus, self::STATUS_FLOW, true)) {
            return false;
        }

        if ($this->currentStatus === 'Delivered' && $nextStatus !== 'Delivered') {
            return false;
        }

        if ($this->currentStatus === 'Returned' && $nextStatus !== 'Returned') {
            return false;
        }

        return true;
    }
}
