<?php

namespace App\Domain;

use InvalidArgumentException;

/**
 * Materi 4-5 PBO: Constructor & Encapsulation untuk generator nomor resi.
 */
class WaybillGenerator
{
    private string $prefix;

    public function __construct(string $prefix = 'TRK')
    {
        $this->setPrefix($prefix);
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    public function setPrefix(string $prefix): void
    {
        $clean = strtoupper(trim($prefix));
        if ($clean === '' || strlen($clean) > 6) {
            throw new InvalidArgumentException('Prefix resi harus antara 1 sampai 6 karakter.');
        }
        $this->prefix = $clean;
    }

    public function generate(?string $date = null, ?string $suffix = null): string
    {
        $datePart = $date ?? date('Ymd');
        $randomPart = $suffix ?? strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));

        return sprintf('%s-%s-%s', $this->prefix, $datePart, $randomPart);
    }
}
