<?php

namespace App\Repositories\Interfaces;

use App\Models\TelegramUser;

interface TelegramUserRepositoryInterface extends BaseRepositoryInterface
{
    public function findByTelegramId(int $telegramId): ?TelegramUser;
    
    public function getOrCreateTelegramUser(array $data): TelegramUser;

    public function findByReferralCode(string $code): ?TelegramUser;

    public function updateStep(int $telegramId, ?string $step, array $tempData = []): bool;
}
