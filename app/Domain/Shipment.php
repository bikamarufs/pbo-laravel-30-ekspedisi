<?php

namespace App\Domain;

use App\Exceptions\InvalidShipmentStatusException;
use App\Interfaces\BillableInterface;
use App\Interfaces\TrackableInterface;
use App\Traits\GeneratesResiCode;
use App\Traits\LogsActivity;
use InvalidArgumentException;

/**
 * Materi 1–11 PBO:
 * Abstract parent class Shipment yang mengimplementasikan TrackableInterface & BillableInterface,
 * menggunakan Trait GeneratesResiCode & LogsActivity, Encapsulation, Constructor/Destructor,
 * serta Custom Exception Handling.
 */
abstract class Shipment implements TrackableInterface, BillableInterface
{
    use GeneratesResiCode;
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
    private string $currentStatus;
    private float $distanceKm = 100.0;
    private string $currentLocation;

    protected float $baseFee;
    protected float $ratePerKg;
    protected float $ratePerKm;

    /** @var PackageItem[] */
    protected array $packages = [];

    /** @var array<int, array<string, mixed>> */
    protected array $timeline = [];

    /** @var array<int, string> */
    private static array $destructAuditTrail = [];

    public function __construct(
        float $baseFee = 8000.0,
        float $ratePerKg = 5000.0,
        float $ratePerKm = 50.0,
        string $trackingNumber = '',
        string $originCity = 'Pringsewu',
        string $destinationCity = 'Jakarta',
        string $currentStatus = 'Pending'
    ) {
        $this->baseFee = $baseFee;
        $this->ratePerKg = $ratePerKg;
        $this->ratePerKm = $ratePerKm;

        $resolvedResi = trim($trackingNumber) !== ''
            ? $trackingNumber
            : $this->buildUniqueResiCode('TRK');

        $this->setTrackingNumber($resolvedResi);
        $this->setOriginCity($originCity);
        $this->setDestinationCity($destinationCity);
        $this->setCurrentStatus($currentStatus);
        $this->currentLocation = $this->originCity;
    }

    public function __destruct()
    {
        self::$destructAuditTrail[] = sprintf(
            '[%s] %s (%s) finalized with status %s',
            date('Y-m-d H:i:s'),
            static::class,
            $this->trackingNumber,
            $this->currentStatus
        );
    }

    /**
     * Method abstrak (Materi 7–8 Polymorphism & Abstraction) yang wajib di-override child class.
     */
    abstract public function calculateCost(float $weight, float $distance): float;

    abstract public function getEstimatedDays(): int;

    abstract public function getMaxSlaDays(): int;

    abstract public function getServiceLabel(): string;

    abstract public function getServiceCode(): string;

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
        return $this->getServiceLabel();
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
        $baseShipping = $this->calculateCost($weight, $this->distanceKm);
        $surcharge = array_sum(array_map(fn (PackageItem $item) => $item->getFragileSurcharge(), $this->packages));

        return round($baseShipping + $surcharge, 2);
    }

    protected function validateCostInputs(float $weight, float $distance): void
    {
        if ($weight <= 0) {
            throw InvalidShipmentStatusException::invalidWeight($weight);
        }
        if ($distance < 0) {
            throw new InvalidArgumentException('Jarak pengiriman tidak boleh negatif.');
        }
    }

    /**
     * Factory polymorphic untuk membuat instance layanan spesifik.
     */
    public static function forType(
        string $serviceType,
        string $trackingNumber = '',
        string $originCity = 'Pringsewu',
        string $destinationCity = 'Jakarta',
        string $currentStatus = 'Pending'
    ): self {
        return match (strtolower(trim($serviceType))) {
            'express' => new ExpressShipment($trackingNumber, $originCity, $destinationCity, $currentStatus),
            'kargo' => new CargoShipment($trackingNumber, $originCity, $destinationCity, $currentStatus),
            'reguler' => new RegularShipment($trackingNumber, $originCity, $destinationCity, $currentStatus),
            default => throw new InvalidArgumentException("Jenis layanan pengiriman tidak tersedia: {$serviceType}"),
        };
    }

    /**
     * @return array<int, string>
     */
    public static function getDestructAuditTrail(): array
    {
        return self::$destructAuditTrail;
    }
}
