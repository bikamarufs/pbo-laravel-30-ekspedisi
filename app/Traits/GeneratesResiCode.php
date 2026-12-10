<?php

namespace App\Traits;

/**
 * Materi 10 PBO: Trait untuk menghasilkan format kode resi unik TRK-YYYYMMDD-XXXX.
 */
trait GeneratesResiCode
{
    public function buildUniqueResiCode(string $prefix = 'TRK', ?string $date = null, ?string $suffix = null): string
    {
        $cleanPrefix = strtoupper(trim($prefix)) ?: 'TRK';
        $datePart = $date ?? date('Ymd');
        $randomPart = $suffix ?? strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));

        return sprintf('%s-%s-%s', $cleanPrefix, $datePart, $randomPart);
    }
}
