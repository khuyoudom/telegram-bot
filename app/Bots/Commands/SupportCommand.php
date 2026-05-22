<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use App\Bots\Keyboards\TelegramKeyboard;

class SupportCommand implements BotCommandInterface
{
    protected TelegramApiService $apiService;

    public function __construct(TelegramApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function handle(TelegramUser $user, array $args = []): void
    {
        $lang = $user->language;
        $adminUsername = config('services.telegram.support_username', 'GameShopAdmin');

        if ($lang === 'kh') {
            $text = "📞 *ផ្នែកសេវាបម្រើអតិថិជន និងជំនួយបច្ចេកទេស៖*\n-----------------------------------------\n"
                  . "⏳ *ម៉ោងធ្វើការ៖* ២៤ ម៉ោង / ៧ ថ្ងៃ\n"
                  . "📢 *ជំនួយបច្គេកទេស៖* @{$adminUsername}\n"
                  . "💬 *ឆានែលផ្សព្វផ្សាយ៖* @GameShopUpdates\n\n"
                  . "⚠️ _ប្រសិនបើការទូទាត់មានបញ្ហា សូមទាក់ទងមកកាន់ពួកយើងដោយផ្ញើលេខកូដកុម្មង់ ឬលេខកូដវិក្កយបត្ររបស់លោកអ្នក!_";
        } else {
            $text = "📞 *Customer Service & Technical Help Desk:*\n-----------------------------------------\n"
                  . "⏳ *Service Hours:* 24 Hours / 7 Days\n"
                  . "📢 *Direct Contact:* @{$adminUsername}\n"
                  . "💬 *Channel Updates:* @GameShopUpdates\n\n"
                  . "⚠️ _If you encounter any payment issues, please message us with your Order Code or Payment Code for dynamic manual resolution._";
        }

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getBackToHome($lang));
    }
}
