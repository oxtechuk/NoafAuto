<?php

namespace App\Http\Resources\Store;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $linkedCars = collect();

        if ($this->relationLoaded('cars')) {
            $linkedCars = $linkedCars->merge($this->cars->where('is_active', true));
        }

        if ($this->relationLoaded('car') && $this->car && $this->car->is_active) {
            $linkedCars->push($this->car);
        }

        $linkedCars = $linkedCars->unique('id')->values();
        $resolvedCars = $linkedCars->isNotEmpty() ? CarMiniResource::collection($linkedCars)->resolve() : [];
        $fallbackImage = $resolvedCars[0]['main_image'] ?? $resolvedCars[0]['thumbnail'] ?? null;

        return [
            'id' => $this->id,
            'car_id' => $this->car_id ?? ($linkedCars->first()?->id),
            'title' => $this->title,
            'description' => $this->description,
            'image' => $this->image ?: $fallbackImage,
            'discount_percent' => $this->discount_percent,
            'tag' => $this->tag,
            'special_price' => $this->special_price,
            'special_installment' => $this->special_installment,
            'starts_at' => $this->starts_at,
            'ends_at' => $this->ends_at,
            'is_active' => $this->is_active,
            'cars' => $resolvedCars,
        ];
    }
}
