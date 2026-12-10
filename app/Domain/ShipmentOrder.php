<?php

namespace App\Domain;

use App\Exceptions\InvalidShipmentStatusException;
use App\Interfaces\BillableInterface;
use App\Interfaces\TrackableInterface;
use App\Traits\LogsActivity;
use InvalidArgumentException;

/**
 * Materi 4, 5, 9, 10, & 11 PBO: Integrasi Custom Exception Handling di ShipmentOrder.
 */
class ShipmentOrder implements TrackableInterface, BillableInterface
{
    use LogsActivity;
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
    private float $distanceKm = 100.0;
    private string $currentLocation;

    /** @var PackageItem[] */
    protected array $packages = [];

    /** @var array<int, array<string, mixed>> */
    protected array $timeline = [];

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
        $this->currentLocation = $this->originCity;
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

    /**
     * @throws InvalidShipmentStatusException
     */
    public function setCurrentStatus(string $currentStatus): void
    {
        if (!in_array($currentStatus, self::STATUS_FLOW, true)) {
            throw InvalidShipmentStatusException::unknownStatus($currentStatus);
        }
        $this->currentStatus = $currentStatus;
    }

    /**
     * @throws InvalidShipmentStatusException
     */
    public function transitionTo(string $nextStatus): void
    {
        if (!in_array($nextStatus, self::STATUS_FLOW, true)) {
            throw InvalidShipmentStatusException::unknownStatus($nextStatus);
        }

        if (!$this->canTransitionTo($nextStatus)) {
            throw InvalidShipmentStatusException::invalidTransition($this->currentStatus, $nextStatus);
        }

        $this->currentStatus = $nextStatus;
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

    public function setDistanceKm(float $distanceKm): void
    {
        if ($distanceKm < 0) {
            throw new InvalidArgumentException('Jarak tempuh tidak boleh negatif.');
        }
        $this->distanceKm = $distanceKm;
    }

    public function getDistanceKm(): float
    {
        return $this->distanceKm;
    }

    /**
     * @throws InvalidShipmentStatusException
     */
    public function recordCheckpoint(string $location, string $status, string $notes = '', ?string $scannedAt = null): void
    {
        $this->transitionTo($status);
        $this->currentLocation = trim($location) ?: $this->currentLocation;
        $this->timeline[] = [
            'location' => $this->currentLocation,
            'status' => $status,
            'notes' => $notes,
            'scanned_at' => $scannedAt ?? date('Y-m-d H:i:s'),
        ];
        $this->logDomainActivity('CHECKPOINT', "{$this->trackingNumber} -> {$status} @ {$this->currentLocation}");
    }

    public function generateTrackingNumber(): string
    {
        return $this->trackingNumber;
    }

    public function getCurrentLocation(): string
    {
        return $this->currentLocation;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTrackingTimeline(): array
    {
        return $this->timeline;
    }

    public function calculateTotalBill(): float
    {
        $weight = max(1.0, $this->getTotalChargeableWeight());
        $service = ShippingService::forType($this->serviceType);
        $baseShipping = $service->calculateCost($weight, $this->distanceKm);
        $surcharge = array_sum(array_map(fn (PackageItem $item) => $item->getFragileSurcharge(), $this->packages));

        return round($baseShipping + $surcharge, 2);
    }

    /**
     * @return array<int, string>
     */
    public static function getDestructAuditTrail(): array
    {
        return self::$destructAuditTrail;
    }
}
