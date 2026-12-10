<?php

namespace App\Domain;

/**
 * Materi 8 PBO: Abstraction.
 * Abstract class dasar yang tidak dapat diinstansiasi langsung.
 */
abstract class AbstractShipmentProcessor
{
    protected string $processorVersion = '1.0';

    /**
     * Method abstrak yang wajib diimplementasikan oleh kelas turunan.
     */
    abstract public function getProcessorCode(): string;

    abstract public function calculateCost(float $weight, float $distance): float;

    /**
     * Concrete template method yang memanfaatkan method abstrak.
     */
    public function describeProcessor(float $weight, float $distance): array
    {
        return [
            'processor' => $this->getProcessorCode(),
            'version' => $this->processorVersion,
            'estimated_cost' => $this->calculateCost($weight, $distance),
        ];
    }
}
