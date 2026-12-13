<?php

namespace App\Domain;

use App\Interfaces\BillableInterface;
use InvalidArgumentException;

/**
 * Materi 10 PBO: Final Class & Final Method.
 * Class final tidak dapat di-extend oleh class lain, dan validateResiFormat bersifat final.
 */
final class FinalInvoiceReceipt implements BillableInterface
{
    private Shipment $shipment;
    private float $taxRate;

    public function __construct(Shipment $shipment, ?float $taxRate = null)
    {
        $this->shipment = $shipment;
        $this->taxRate = $taxRate ?? ShippingRateCalculator::$taxRate;
    }

    /**
     * Method final untuk memvalidasi format standar resi TRK-YYYYMMDD-XXXX.
     */
    final public function validateResiFormat(string $resi): bool
    {
        return (bool) preg_match('/^[A-Z]{2,6}-\d{8}-[A-Z0-9]{4,8}$/', strtoupper(trim($resi)));
    }

    public function getSubtotal(): float
    {
        return $this->shipment->calculateTotalBill();
    }

    public function getTaxAmount(): float
    {
        return round($this->getSubtotal() * $this->taxRate, 2);
    }

    public function calculateTotalBill(): float
    {
        return round($this->getSubtotal() + $this->getTaxAmount(), 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function toReceiptArray(): array
    {
        $resi = $this->shipment->getTrackingNumber();
        if (!$this->validateResiFormat($resi)) {
            throw new InvalidArgumentException("Format resi invoice tidak valid: {$resi}");
        }

        return [
            'tracking_number' => $resi,
            'origin' => $this->shipment->getOriginCity(),
            'destination' => $this->shipment->getDestinationCity(),
            'service_type' => $this->shipment->getServiceType(),
            'service_code' => $this->shipment->getServiceCode(),
            'chargeable_weight' => $this->shipment->getTotalChargeableWeight(),
            'subtotal' => $this->getSubtotal(),
            'tax_rate_percent' => $this->taxRate * 100,
            'tax_amount' => $this->getTaxAmount(),
            'grand_total' => $this->calculateTotalBill(),
            'issued_at' => date('Y-m-d H:i:s'),
        ];
    }
}
