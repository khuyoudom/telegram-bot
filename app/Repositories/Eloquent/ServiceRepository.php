<?php

namespace App\Repositories\Eloquent;

use App\Models\Service;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ServiceRepository extends BaseRepository implements ServiceRepositoryInterface
{
    public function __construct(Service $model)
    {
        parent::__construct($model);
    }

    public function getServicesByCategory(int $categoryId): Collection
    {
        return $this->model->where('category_id', $categoryId)
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->get();
    }

    public function decrementStock(int $serviceId, int $quantity = 1): bool
    {
        return DB::transaction(function () use ($serviceId, $quantity) {
            $service = $this->model->where('id', $serviceId)->lockForUpdate()->first();
            
            if (!$service) {
                return false;
            }

            if ($service->is_auto_stock) {
                return true; // Auto stock is infinite
            }

            if ($service->stock_count < $quantity) {
                return false; // Insufficient stock
            }

            $service->stock_count -= $quantity;
            return $service->save();
        });
    }
}
