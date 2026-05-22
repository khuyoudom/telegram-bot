<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use App\Repositories\Interfaces\TelegramUserRepositoryInterface;

class DepositCommand implements BotCommandInterface
{
    protected TelegramApiService $apiService;
    protected TelegramUserRepositoryInterface $userRepository;

    public function __construct(TelegramApiService $apiService, TelegramUserRepositoryInterface $userRepository)
    {
        $this->apiService = $apiService;
        $this->userRepository = $userRepository;
    }

    public function handle(TelegramUser $user, array $args = []): void
    {
        $lang = $user->language;
        
        // Update user state step to wait for deposit amount
        $this->userRepository->updateStep($user->id, 'deposit:ask_amount');

        if ($lang === 'kh') {
            $msg = "💰 *សូមវាយបញ្ចូលចំនួនទឹកប្រាក់ដែលអ្នកចង់ដាក់បញ្ចូល (ដុល្លារ \$)៖*\n_ចំនួនអប្បបរមា \$0.50 និងអតិបរមា \$1,000.00_";
        } else {
            $msg = "💰 *Please enter the amount you want to deposit (in USD \$):*\n_Minimum: \$0.50, Maximum: \$1,000.00_";
        }

        $this->apiService->sendMessage($user->chat_id, $msg);
    }
}
