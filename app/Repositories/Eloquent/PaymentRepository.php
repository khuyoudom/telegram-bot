<?php

namespace App\Repositories\Eloquent;

use App\Models\Payment;
use App\Repositories\Interfaces\PaymentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PaymentRepository extends BaseRepository implements PaymentRepositoryInterface
{
    public function __construct(Payment $model)
    {
        parent::__construct($model);
    }

    public function findByCode(string $code): ?Payment
    {
        return $this->model->where('payment_code', $code)->first();
    }

    public function findByTxnId(string $txnId): ?Payment
    {
        return $this->model->where('txn_id', $txnId)->first();
    }

    public function markAsPaid(string $code, string $txnId, array $callbackData = []): ?Payment
    {
        return DB::transaction(function () use ($code, $txnId, $callbackData) {
            $payment = $this->model->where('payment_code', $code)->lockForUpdate()->first();

            if (!$payment || $payment->status !== 'pending') {
                return $payment; // Return if not found or already processed
            }

            $payment->update([
                'status' => 'paid',
                'txn_id' => $txnId,
                'paid_at' => now(),
                'raw_callback_payload' => $callbackData
            ]);

            return $payment;
        });
    }

    public function getPendingPayments(): Collection
    {
        return $this->model->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->get();
    }

    public function expirePendingPayments(): int
    {
        return $this->model->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
    }
}
