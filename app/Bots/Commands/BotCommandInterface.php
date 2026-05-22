<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;

interface BotCommandInterface
{
    /**
     * Execute the command for a specific user
     */
    public function handle(TelegramUser $user, array $args = []): void;
}
