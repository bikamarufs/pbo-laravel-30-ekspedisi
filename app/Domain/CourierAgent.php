<?php

namespace App\Domain;

use InvalidArgumentException;

/**
 * Materi 4-5 PBO: Constructor, Destructor, & Encapsulation pada entitas Kurir.
 */
class CourierAgent
{
    public const VALID_STATUSES = ['available', 'on_delivery', 'off'];

    private string $courierCode;
    private string $name;
    private string $vehicleType;
    private string $licensePlate;
    protected string $status;

    public function __construct(
        string $courierCode,
        string $name,
        string $vehicleType = 'Motor',
        string $licensePlate = '',
        string $status = 'available'
    ) {
        $this->setCourierCode($courierCode);
        $this->setName($name);
        $this->vehicleType = trim($vehicleType) ?: 'Motor';
        $this->licensePlate = strtoupper(trim($licensePlate));
        $this->setStatus($status);
    }

    public function getCourierCode(): string
    {
        return $this->courierCode;
    }

    public function setCourierCode(string $courierCode): void
    {
        $clean = strtoupper(trim($courierCode));
        if ($clean === '') {
            throw new InvalidArgumentException('Kode kurir wajib diisi.');
        }
        $this->courierCode = $clean;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $clean = trim($name);
        if ($clean === '') {
            throw new InvalidArgumentException('Nama kurir wajib diisi.');
        }
        $this->name = $clean;
    }

    public function getVehicleType(): string
    {
        return $this->vehicleType;
    }

    public function getLicensePlate(): string
    {
        return $this->licensePlate;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Status kurir tidak valid: {$status}");
        }
        $this->status = $status;
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    public function assignDelivery(): void
    {
        $this->setStatus('on_delivery');
    }

    public function completeDelivery(): void
    {
        $this->setStatus('available');
    }

    public function getAgentLabel(): string
    {
        return sprintf('%s (%s - %s)', $this->name, $this->courierCode, $this->licensePlate);
    }
}
