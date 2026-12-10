<?php

namespace App\Domain;

use App\Exceptions\InvalidShipmentStatusException;
use InvalidArgumentException;

/**
 * Materi 4-5 PBO: Constructor, Destructor, & Encapsulation.
 * Properti sensitif dienkapsulasi dengan visibility private dan divalidasi lewat setter.
 */
class PackageItem
{
    private string $itemName;
    private string $category;
    private float $weightKg;
    private float $lengthCm;
    private float $widthCm;
    private float $heightCm;
    private bool $isFragile;
    private float $declaredValue;

    public function __construct(
        string $itemName,
        string $category = 'Umum',
        float $weightKg = 1.0,
        float $lengthCm = 10.0,
        float $widthCm = 10.0,
        float $heightCm = 10.0,
        bool $isFragile = false,
        float $declaredValue = 0.0
    ) {
        $this->setItemName($itemName);
        $this->category = trim($category) ?: 'Umum';
        $this->setWeightKg($weightKg);
        $this->setDimensions($lengthCm, $widthCm, $heightCm);
        $this->isFragile = $isFragile;
        $this->setDeclaredValue($declaredValue);
    }

    public function getItemName(): string
    {
        return $this->itemName;
    }

    public function setItemName(string $itemName): void
    {
        $clean = trim($itemName);
        if ($clean === '') {
            throw new InvalidArgumentException('Nama barang tidak boleh kosong.');
        }
        $this->itemName = $clean;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getWeightKg(): float
    {
        return $this->weightKg;
    }

    /**
     * @throws InvalidShipmentStatusException
     */
    public function setWeightKg(float $weightKg): void
    {
        if ($weightKg <= 0) {
            throw InvalidShipmentStatusException::invalidWeight($weightKg);
        }
        $this->weightKg = round($weightKg, 2);
    }

    public function setDimensions(float $lengthCm, float $widthCm, float $heightCm): void
    {
        if ($lengthCm <= 0 || $widthCm <= 0 || $heightCm <= 0) {
            throw new InvalidArgumentException('Dimensi panjang, lebar, dan tinggi paket harus > 0 cm.');
        }
        $this->lengthCm = round($lengthCm, 2);
        $this->widthCm = round($widthCm, 2);
        $this->heightCm = round($heightCm, 2);
    }

    public function getLengthCm(): float
    {
        return $this->lengthCm;
    }

    public function getWidthCm(): float
    {
        return $this->widthCm;
    }

    public function getHeightCm(): float
    {
        return $this->heightCm;
    }

    public function isFragile(): bool
    {
        return $this->isFragile;
    }

    public function getDeclaredValue(): float
    {
        return $this->declaredValue;
    }

    public function setDeclaredValue(float $declaredValue): void
    {
        if ($declaredValue < 0) {
            throw new InvalidArgumentException('Nilai barang tidak boleh negatif.');
        }
        $this->declaredValue = round($declaredValue, 2);
    }

    public function calculateVolumetricWeight(): float
    {
        $volume = $this->lengthCm * $this->widthCm * $this->heightCm;
        return round($volume / 6000, 2);
    }

    public function getChargeableWeight(): float
    {
        return max($this->weightKg, $this->calculateVolumetricWeight());
    }

    public function getFragileSurcharge(): float
    {
        if (!$this->isFragile) {
            return 0.0;
        }

        return max(5000.0, round($this->declaredValue * 0.005, 2));
    }
}
