<?php

namespace App\Bots\Middleware;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use Illuminate\Support\Facades\Log;

class BotMiddleware
{
    protected TelegramApiService $apiService;

    public function __construct(TelegramApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    /**
     * Intercept user status. Returns true if banned (and sends warning), false otherwise.
     */
    public function isBanned(TelegramUser $user): bool
    {
        if ($user->status === 'banned') {
            $lang = $user->language;
            $msg = $lang === 'kh'
                ? '❌ *គណនីរបស់អ្នកត្រូវបានផ្អាកដំណើរការជាបណ្តោះអាសន្នដោយអ្នកគ្រប់គ្រងប្រព័ន្ធ។*'
                : '❌ *Your account has been suspended by the administrator.*';
            
            $this->apiService->sendMessage($user->chat_id, $msg);
            Log::warning("Banned Telegram user attempted interaction", ['user_id' => $user->id]);
            return true;
        }

        return false;
    }
}
