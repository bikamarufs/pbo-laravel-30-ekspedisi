<?php

namespace App\Domain;

/**
 * Materi 1-3 PBO: Class, Object, Property & Method.
 * Merepresentasikan unit barang/paket dalam satu pengiriman.
 */
class PackageItem
{
    public string $itemName = '';
    public string $category = 'Umum';
    public float $weightKg = 1.0;
    public float $lengthCm = 10.0;
    public float $widthCm = 10.0;
    public float $heightCm = 10.0;
    public bool $isFragile = false;
    public float $declaredValue = 0.0;

    /**
     * Menghitung berat volumetrik standar kargo/ekspedisi: (P x L x T) / 6000.
     */
    public function calculateVolumetricWeight(): float
    {
        $volume = $this->lengthCm * $this->widthCm * $this->heightCm;
        return round($volume / 6000, 2);
    }

    /**
     * Mengambil berat tertagih (mana yang lebih besar antara berat aktual vs volumetrik).
     */
    public function getChargeableWeight(): float
    {
        return max($this->weightKg, $this->calculateVolumetricWeight());
    }

    /**
     * Menghitung biaya asuransi/handling khusus barang pecah belah.
     */
    public function getFragileSurcharge(): float
    {
        if (!$this->isFragile) {
            return 0.0;
        }

        return max(5000.0, round($this->declaredValue * 0.005, 2));
    }
}
