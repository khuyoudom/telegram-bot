<?php

namespace App\Repositories\Interfaces;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Collection;

interface PaymentRepositoryInterface extends BaseRepositoryInterface
{
    public function findByCode(string $code): ?Payment;

    public function findByTxnId(string $txnId): ?Payment;

    public function markAsPaid(string $code, string $txnId, array $callbackData = []): ?Payment;

    public function getPendingPayments(): Collection;

    public function expirePendingPayments(): int;
}
