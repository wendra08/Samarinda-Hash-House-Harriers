<?php

namespace App\Http\Resources;

use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MerchandiseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $effectivePoints = $this->effectivePointsRequired();
        $effectiveAfterPoints = $this->effectivePriceAfterPoints();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'points_required' => $effectivePoints,
            'price_after_points' => $effectiveAfterPoints,
            'isPointRedeemable' => $effectivePoints > 0,
            'point_value_rupiah' => \App\Models\Merchandise::POINT_VALUE_RUPIAH,
            'stock' => $this->stock,
            'sizes' => $this->hasSizeStocks() ? array_keys($this->size_stocks) : ($this->size_options ?? []),
            'size_stocks' => $this->hasSizeStocks() ? $this->size_stocks : null,
            'has_size_stocks' => $this->hasSizeStocks(),
            'colors' => [],
            'image' => $this->image,
            'image_url' => ImageHelper::getUrl($this->image),
            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}
