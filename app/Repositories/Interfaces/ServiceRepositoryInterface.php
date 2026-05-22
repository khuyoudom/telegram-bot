<?php

namespace App\Repositories\Interfaces;

use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;

interface ServiceRepositoryInterface extends BaseRepositoryInterface
{
    public function getServicesByCategory(int $categoryId): Collection;

    public function decrementStock(int $serviceId, int $quantity = 1): bool;
}
