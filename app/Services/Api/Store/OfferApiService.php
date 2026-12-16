<?php

declare(strict_types=1);

namespace App\Services\Api\Store;

use App\Models\Offer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class OfferApiService
{
    public function list(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Offer::active()
            ->with([
                'car.brand', 'car.images', 'car.activeOffers',
                'cars.brand', 'cars.images', 'cars.activeOffers',
            ])
            ->latest();

        if (! empty($filters['brand_id'])) {
            $query->where(function (Builder $q) use ($filters): void {
                $q->whereHas('cars', fn (Builder $cq) => $cq->where('brand_id', $filters['brand_id']))
                    ->orWhereHas('car', fn (Builder $cq) => $cq->where('brand_id', $filters['brand_id']));
            });
        }

        if (! empty($filters['car_type'])) {
            $query->where(function (Builder $q) use ($filters): void {
                $q->whereHas('cars', fn (Builder $cq) => $cq->where('type', $filters['car_type']))
                    ->orWhereHas('car', fn (Builder $cq) => $cq->where('type', $filters['car_type']));
            });
        }

        if (! empty($filters['tag']) && $filters['tag'] !== 'all') {
            $query->where('tag', $filters['tag']);
        }

        return $query->paginate($perPage);
    }
}
