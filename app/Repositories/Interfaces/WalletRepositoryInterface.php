<?php

namespace App\Repositories\Interfaces;

use App\Models\Wallet;

interface WalletRepositoryInterface extends BaseRepositoryInterface
{
    public function findByTelegramUserId(int $telegramUserId): ?Wallet;

    public function credit(int $telegramUserId, float $amount, string $description, ?int $referenceId = null, ?string $referenceType = null): Wallet;

    public function debit(int $telegramUserId, float $amount, string $description, ?int $referenceId = null, ?string $referenceType = null): Wallet;
}
