<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use App\Bots\Keyboards\TelegramKeyboard;

class MenuCommand implements BotCommandInterface
{
    protected TelegramApiService $apiService;

    public function __construct(TelegramApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function handle(TelegramUser $user, array $args = []): void
    {
        $lang = $user->language;
        $name = trim($user->first_name . ' ' . $user->last_name);

        if ($lang === 'kh') {
            $text = "🏠 *ស្វាគមន៍ត្រឡប់មកកាន់ម៉ឺនុយដើម៖*\n\n"
                  . "👤 គណនីសម្គាល់៖ `{$user->id}`\n"
                  . "💵 សមតុល្យកាបូប៖ *\$" . number_format($user->wallet->balance, 2) . "*\n\n"
                  . "👇 សូមជ្រើសរើសជម្រើសខាងក្រោម៖";
        } else {
            $text = "🏠 *Welcome back to the Main Menu:*\n\n"
                  . "👤 Account ID: `{$user->id}`\n"
                  . "💵 Wallet Balance: *\$" . number_format($user->wallet->balance, 2) . "*\n\n"
                  . "👇 Select an option from the panel below:";
        }

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getMainMenu($lang));
    }
}
