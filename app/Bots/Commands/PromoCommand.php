<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use App\Repositories\Interfaces\TelegramUserRepositoryInterface;

class PromoCommand implements BotCommandInterface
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

        // Transition user step state to wait for promo input
        $this->userRepository->updateStep($user->id, 'promo:ask_code');

        if ($lang === 'kh') {
            $msg = "🎁 *សូមវាយបញ្ចូលលេខកូដបញ្ចុះតម្លៃ (Promo Code) របស់អ្នក៖*\n_ឧទាហរណ៍៖ WELCOME50_";
        } else {
            $msg = "🎁 *Please enter your promotional code (Promo Code):*\n_Example: WELCOME50_";
        }

        $this->apiService->sendMessage($user->chat_id, $msg);
    }
}
