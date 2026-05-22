<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use App\Bots\Keyboards\TelegramKeyboard;

class StartCommand implements BotCommandInterface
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
            $text = "🌟 *សួស្តី {$name} មកកាន់ប្រព័ន្ធបង្រ្គប់កាក់ហ្គេមស្វ័យប្រវត្ត!* 🌟\n\n"
                  . "🛒 *សេវាកម្មរហ័ស ទុកចិត្ត និងសុវត្ថិភាពខ្ពស់បំផុត។*\n\n"
                  . "👤 គណនីសម្គាល់៖ `{$user->id}`\n"
                  . "💵 សមតុល្យកាបូប៖ *\$" . number_format($user->wallet->balance, 2) . "*\n"
                  . "👥 មិត្តណែនាំរួច៖ *{$user->referrals_count} នាក់*\n\n"
                  . "👇 សូមជ្រើសរើសផ្នែកខាងក្រោម ដើម្បីចាប់ផ្តើម៖";
        } else {
            $text = "🌟 *Welcome {$name} to Automated Game Shop Bot!* 🌟\n\n"
                  . "🛒 *Automated fast delivery, secure payments & 24/7 top-ups.*\n\n"
                  . "👤 Account ID: `{$user->id}`\n"
                  . "💵 Wallet Balance: *\$" . number_format($user->wallet->balance, 2) . "*\n"
                  . "👥 Referred Friends: *{$user->referrals_count} members*\n\n"
                  . "👇 Please select an option from the menu below:";
        }

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getMainMenu($lang));
    }
}
