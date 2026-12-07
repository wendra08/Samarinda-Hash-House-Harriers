<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Merchandise extends Model
{
    use HasFactory;

    public const POINT_VALUE_RUPIAH = 1000;

    protected $table = 'merchandise';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'size_options' => 'array',
            'size_stocks' => 'array',
            'points_required' => 'integer',
            'price_after_points' => 'decimal:2',
        ];
    }

    public function hasSizeStocks(): bool
    {
        return is_array($this->size_stocks) && count($this->size_stocks) > 0;
    }

    public function stockForSize(?string $size): int
    {
        if (! $this->hasSizeStocks()) {
            return (int) $this->stock;
        }

        if ($size === null || $size === '' || ! array_key_exists($size, $this->size_stocks)) {
            return 0;
        }

        return max(0, (int) $this->size_stocks[$size]);
    }

    public function adjustSizeStock(string $size, int $delta): void
    {
        if (! $this->hasSizeStocks()) {
            $this->stock = max(0, (int) $this->stock + $delta);
            $this->save();

            return;
        }

        $stocks = $this->size_stocks;
        $current = (int) ($stocks[$size] ?? 0);
        $stocks[$size] = max(0, $current + $delta);

        $this->size_stocks = $stocks;
        $this->size_options = array_keys($stocks);
        $this->stock = array_sum(array_map('intval', $stocks));
        $this->save();
    }

    public function effectivePointsRequired(): int
    {
        if ($this->points_required !== null && (int) $this->points_required > 0) {
            return (int) $this->points_required;
        }

        $price = (float) $this->price;
        if ($price <= 0) {
            return 0;
        }

        return (int) ceil($price / self::POINT_VALUE_RUPIAH);
    }

    public function effectivePriceAfterPoints(): float
    {
        if ($this->points_required !== null && (int) $this->points_required > 0 && $this->price_after_points !== null) {
            return (float) $this->price_after_points;
        }

        return 0.0;
    }

    public function orders()
    {
        return $this->hasMany(MerchandiseOrder::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
