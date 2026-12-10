<?php

namespace App\Interfaces;

/**
 * Materi 9 PBO: Interface untuk objek yang memiliki kalkulasi tagihan pengiriman.
 */
interface BillableInterface
{
    public function calculateTotalBill(): float;
}
