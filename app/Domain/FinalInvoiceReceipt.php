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
    private ShipmentOrder $order;
    private float $taxRate;

    public function __construct(ShipmentOrder $order, ?float $taxRate = null)
    {
        $this->order = $order;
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
        return $this->order->calculateTotalBill();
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
        $resi = $this->order->getTrackingNumber();
        if (!$this->validateResiFormat($resi)) {
            throw new InvalidArgumentException("Format resi invoice tidak valid: {$resi}");
        }

        return [
            'tracking_number' => $resi,
            'origin' => $this->order->getOriginCity(),
            'destination' => $this->order->getDestinationCity(),
            'service_type' => $this->order->getServiceType(),
            'chargeable_weight' => $this->order->getTotalChargeableWeight(),
            'subtotal' => $this->getSubtotal(),
            'tax_rate_percent' => $this->taxRate * 100,
            'tax_amount' => $this->getTaxAmount(),
            'grand_total' => $this->calculateTotalBill(),
            'issued_at' => date('Y-m-d H:i:s'),
        ];
    }
}
