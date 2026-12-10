<?php

namespace App\Domain;

use InvalidArgumentException;

/**
 * Materi 4-5 PBO: Constructor, Destructor, & Encapsulation pada ShipmentOrder.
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

    private string $trackingNumber;
    private string $originCity;
    private string $destinationCity;
    private string $serviceType;
    private string $currentStatus;

    /** @var PackageItem[] */
    protected array $packages = [];

    /** @var array<int, string> */
    private static array $destructAuditTrail = [];

    public function __construct(
        string $trackingNumber,
        string $originCity,
        string $destinationCity,
        string $serviceType = 'reguler',
        string $currentStatus = 'Pending'
    ) {
        $this->setTrackingNumber($trackingNumber);
        $this->setOriginCity($originCity);
        $this->setDestinationCity($destinationCity);
        $this->setServiceType($serviceType);
        $this->setCurrentStatus($currentStatus);
    }

    public function __destruct()
    {
        self::$destructAuditTrail[] = sprintf(
            '[%s] ShipmentOrder %s closed with status %s',
            date('Y-m-d H:i:s'),
            $this->trackingNumber,
            $this->currentStatus
        );
    }

    public function getTrackingNumber(): string
    {
        return $this->trackingNumber;
    }

    public function setTrackingNumber(string $trackingNumber): void
    {
        $clean = strtoupper(trim($trackingNumber));
        if ($clean === '') {
            throw new InvalidArgumentException('Nomor resi tidak boleh kosong.');
        }
        $this->trackingNumber = $clean;
    }

    public function getOriginCity(): string
    {
        return $this->originCity;
    }

    public function setOriginCity(string $originCity): void
    {
        $clean = trim($originCity);
        if ($clean === '') {
            throw new InvalidArgumentException('Kota asal wajib diisi.');
        }
        $this->originCity = $clean;
    }

    public function getDestinationCity(): string
    {
        return $this->destinationCity;
    }

    public function setDestinationCity(string $destinationCity): void
    {
        $clean = trim($destinationCity);
        if ($clean === '') {
            throw new InvalidArgumentException('Kota tujuan wajib diisi.');
        }
        $this->destinationCity = $clean;
    }

    public function getServiceType(): string
    {
        return $this->serviceType;
    }

    public function setServiceType(string $serviceType): void
    {
        $normalized = strtolower(trim($serviceType));
        if (!in_array($normalized, ['reguler', 'express', 'kargo'], true)) {
            throw new InvalidArgumentException("Jenis layanan tidak valid: {$serviceType}");
        }
        $this->serviceType = $normalized;
    }

    public function getCurrentStatus(): string
    {
        return $this->currentStatus;
    }

    public function setCurrentStatus(string $currentStatus): void
    {
        if (!in_array($currentStatus, self::STATUS_FLOW, true)) {
            throw new InvalidArgumentException("Status pengiriman tidak dikenali: {$currentStatus}");
        }
        $this->currentStatus = $currentStatus;
    }

    public function addPackage(PackageItem $package): void
    {
        $this->packages[] = $package;
    }

    /**
     * @return PackageItem[]
     */
    public function getPackages(): array
    {
        return $this->packages;
    }

    public function getTotalActualWeight(): float
    {
        return round(array_sum(array_map(fn (PackageItem $item) => $item->getWeightKg(), $this->packages)), 2);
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

    /**
     * @return array<int, string>
     */
    public static function getDestructAuditTrail(): array
    {
        return self::$destructAuditTrail;
    }
}
