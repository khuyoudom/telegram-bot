<?php

namespace App\Bots\Services;

use App\Models\TelegramUser;
use App\Repositories\Interfaces\TelegramUserRepositoryInterface;
use App\Bots\Handlers\MessageHandler;
use App\Bots\Handlers\CallbackQueryHandler;
use App\Bots\Middleware\BotMiddleware;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Exception;

class TelegramBotService
{
    protected TelegramUserRepositoryInterface $userRepository;
    protected MessageHandler $messageHandler;
    protected CallbackQueryHandler $callbackHandler;
    protected BotMiddleware $botMiddleware;

    public function __construct(
        TelegramUserRepositoryInterface $userRepository,
        MessageHandler $messageHandler,
        CallbackQueryHandler $callbackHandler,
        BotMiddleware $botMiddleware
    ) {
        $this->userRepository = $userRepository;
        $this->messageHandler = $messageHandler;
        $this->callbackHandler = $callbackHandler;
        $this->botMiddleware = $botMiddleware;
    }

    /**
     * Entrypoint for Telegram Webhook
     */
    public function handleWebhook(array $payload): void
    {
        Log::info('Telegram Webhook incoming payload:', $payload);

        try {
            if (isset($payload['callback_query'])) {
                $this->processCallbackQuery($payload['callback_query']);
            } elseif (isset($payload['message'])) {
                $this->processMessage($payload['message']);
            }
        } catch (Exception $e) {
            Log::error('TelegramBotService handleWebhook exception: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Process Callback Button Click events
     */
    protected function processCallbackQuery(array $callbackQuery): void
    {
        $chatId = $callbackQuery['message']['chat']['id'];
        $telegramId = $callbackQuery['from']['id'];

        // Get or provision user
        $user = $this->userRepository->getOrCreateTelegramUser([
            'id' => $telegramId,
            'first_name' => $callbackQuery['from']['first_name'] ?? '',
            'last_name' => $callbackQuery['from']['last_name'] ?? '',
            'username' => $callbackQuery['from']['username'] ?? '',
            'chat_id' => $chatId,
        ]);

        // Check ban status via middleware
        if ($this->botMiddleware->isBanned($user)) {
            return;
        }

        // Delegate to callback handler
        $this->callbackHandler->handle($user, $callbackQuery);
    }

    /**
     * Process Text Messages (and deep-linking referrers)
     */
    protected function processMessage(array $message): void
    {
        $chatId = $message['chat']['id'];
        $telegramId = $message['from']['id'];
        $text = trim($message['text'] ?? '');

        if (empty($text)) {
            return;
        }

        // Parse referral deep link parameter e.g., /start ref1234
        $referrerId = null;
        if (Str::startsWith($text, '/start')) {
            $parts = explode(' ', $text);
            if (count($parts) > 1 && Str::startsWith($parts[1], 'REF')) {
                $refCode = $parts[1];
                $referrer = $this->userRepository->findByReferralCode($refCode);
                if ($referrer && $referrer->id !== $telegramId) {
                    $referrerId = $referrer->id;
                    Log::info("TelegramBotService: User referred by User ID: {$referrerId}");
                }
            }
        }

        // Get or provision user
        $user = $this->userRepository->getOrCreateTelegramUser([
            'id' => $telegramId,
            'first_name' => $message['from']['first_name'] ?? '',
            'last_name' => $message['from']['last_name'] ?? '',
            'username' => $message['from']['username'] ?? '',
            'chat_id' => $chatId,
            'referred_by' => $referrerId,
        ]);

        // Check ban status via middleware
        if ($this->botMiddleware->isBanned($user)) {
            return;
        }

        // Delegate to message handler
        $this->messageHandler->handle($user, $message);
    }

    /**
     * Send direct message helper (delegates to TelegramApiService)
     */
    public function sendMessage(int $chatId, string $text, array $replyMarkup = []): array
    {
        return resolve(\App\Bots\Services\TelegramApiService::class)->sendMessage($chatId, $text, $replyMarkup);
    }
}
