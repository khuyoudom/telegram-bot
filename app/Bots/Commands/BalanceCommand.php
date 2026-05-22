<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use App\Bots\Keyboards\TelegramKeyboard;

class BalanceCommand implements BotCommandInterface
{
    protected TelegramApiService $apiService;

    public function __construct(TelegramApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function handle(TelegramUser $user, array $args = []): void
    {
        $lang = $user->language;
        $balance = number_format($user->wallet->balance, 2);

        if ($lang === 'kh') {
            $text = "💵 *សមតុល្យគណនីរបស់អ្នក៖*\n-----------------------------------------\n"
                  . "👤 គណនីសម្គាល់៖ `{$user->id}`\n"
                  . "💰 សមតុល្យបច្ចុប្បន្ន៖ *\${$balance}*\n\n"
                  . "👇 សូមជ្រើសរើសជម្រើសខាងក្រោម៖";
        } else {
            $text = "💵 *Your Wallet Account Balance:*\n-----------------------------------------\n"
                  . "👤 Account ID: `{$user->id}`\n"
                  . "💰 Current Balance: *\${$balance}*\n\n"
                  . "👇 Select an option:";
        }

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getMainMenu($lang));
    }
}
