<?php

namespace App\Repositories\Interfaces;

use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;

interface OrderRepositoryInterface extends BaseRepositoryInterface
{
    public function findByCode(string $code): ?Order;

    public function getOrdersByTelegramUser(int $telegramUserId, int $limit = 5): Collection;

    public function updateStatus(int $orderId, string $status, ?string $reason = null): bool;
}
