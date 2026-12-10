<?php

namespace App\Domain;

use App\Traits\GeneratesResiCode;
use InvalidArgumentException;

/**
 * Materi 4, 5, & 10 PBO: Constructor, Encapsulation, Trait & Static Method.
 */
class WaybillGenerator
{
    use GeneratesResiCode;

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
        return $this->buildUniqueResiCode($this->prefix, $date, $suffix);
    }

    /**
     * Static method untuk memformat nomor resi standar TRK-YYYYMMDD-XXXX.
     */
    public static function formatResi(string $rawCode, ?string $date = null): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rawCode) ?? '');
        $suffix = substr(str_pad($clean, 4, '0'), 0, 4);
        $datePart = $date ?? date('Ymd');

        return sprintf('TRK-%s-%s', $datePart, $suffix);
    }
}
