<?php

namespace App\Repositories\Eloquent;

use App\Models\Order;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    public function __construct(Order $model)
    {
        parent::__construct($model);
    }

    public function findByCode(string $code): ?Order
    {
        return $this->model->where('order_code', $code)->with(['service', 'payment'])->first();
    }

    public function getOrdersByTelegramUser(int $telegramUserId, int $limit = 5): Collection
    {
        return $this->model->where('telegram_user_id', $telegramUserId)
            ->with('service')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    public function updateStatus(int $orderId, string $status, ?string $reason = null): bool
    {
        $order = $this->model->find($orderId);
        if (!$order) {
            return false;
        }

        $attributes = ['status' => $status];
        if ($status === 'completed') {
            $attributes['completed_at'] = now();
        } elseif ($status === 'cancelled' && $reason) {
            $attributes['cancellation_reason'] = $reason;
        }

        return $order->update($attributes);
    }
}
