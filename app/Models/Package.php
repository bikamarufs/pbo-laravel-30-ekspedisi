<?php

namespace App\Models;

use App\Domain\PackageItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Package extends Model
{
    protected $fillable = [
        'shipment_id',
        'item_name',
        'category',
        'weight_kg',
        'length_cm',
        'width_cm',
        'height_cm',
        'is_fragile',
        'declared_value',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'float',
            'length_cm' => 'float',
            'width_cm' => 'float',
            'height_cm' => 'float',
            'is_fragile' => 'boolean',
            'declared_value' => 'float',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function toDomainObject(): PackageItem
    {
        return new PackageItem(
            itemName: $this->item_name,
            category: $this->category,
            weightKg: (float) $this->weight_kg,
            lengthCm: (float) $this->length_cm,
            widthCm: (float) $this->width_cm,
            heightCm: (float) $this->height_cm,
            isFragile: (bool) $this->is_fragile,
            declaredValue: (float) $this->declared_value
        );
    }
}
