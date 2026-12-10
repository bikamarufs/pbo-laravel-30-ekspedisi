<?php

namespace App\Domain;

/**
 * Materi 1-3 PBO: Class, Object, Property & Method.
 * Bertanggung jawab menghasilkan nomor resi (waybill) pengiriman.
 */
class WaybillGenerator
{
    public string $prefix = 'TRK';

    public function generate(?string $date = null, ?string $suffix = null): string
    {
        $datePart = $date ?? date('Ymd');
        $randomPart = $suffix ?? strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));

        return sprintf('%s-%s-%s', $this->prefix, $datePart, $randomPart);
    }
}
