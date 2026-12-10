<?php

namespace App\Domain;

/**
 * Materi 1-3 PBO: Class, Object, Property & Method.
 * Merepresentasikan entitas kurir pengantar barang.
 */
class CourierAgent
{
    public string $courierCode = '';
    public string $name = '';
    public string $vehicleType = 'Motor';
    public string $licensePlate = '';
    public string $status = 'available';

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    public function assignDelivery(): void
    {
        $this->status = 'on_delivery';
    }

    public function completeDelivery(): void
    {
        $this->status = 'available';
    }

    public function getAgentLabel(): string
    {
        return sprintf('%s (%s - %s)', $this->name, $this->courierCode, $this->licensePlate);
    }
}
