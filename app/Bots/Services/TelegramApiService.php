<?php

namespace App\Bots\Services;

use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Log;
use Exception;

class TelegramApiService
{
    protected string $botToken;
    protected GuzzleClient $httpClient;

    public function __construct()
    {
        $this->botToken = config('services.telegram.bot_token', '123456789:ABCdefGhIJKlmNoPQRsTUVwxyZ');
        $this->httpClient = new GuzzleClient([
            'base_uri' => "https://api.telegram.org/bot{$this->botToken}/",
            'timeout'  => 10.0,
        ]);
    }

    public function sendMessage(int $chatId, string $text, array $replyMarkup = []): array
    {
        $params = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'Markdown',
        ];

        if (!empty($replyMarkup)) {
            $params['reply_markup'] = json_encode($replyMarkup);
        }

        try {
            $response = $this->httpClient->post('sendMessage', ['json' => $params]);
            return json_decode($response->getBody()->getContents(), true);
        } catch (Exception $e) {
            Log::error("TelegramApiService sendMessage failed: " . $e->getMessage(), ['chat_id' => $chatId]);
            return [];
        }
    }

    public function sendPhoto(int $chatId, string $photoUrl, string $caption, array $replyMarkup = []): array
    {
        $params = [
            'chat_id' => $chatId,
            'photo' => $photoUrl,
            'caption' => $caption,
            'parse_mode' => 'Markdown',
        ];

        if (!empty($replyMarkup)) {
            $params['reply_markup'] = json_encode($replyMarkup);
        }

        try {
            $response = $this->httpClient->post('sendPhoto', ['json' => $params]);
            return json_decode($response->getBody()->getContents(), true);
        } catch (Exception $e) {
            Log::error("TelegramApiService sendPhoto failed: " . $e->getMessage(), ['chat_id' => $chatId]);
            // Fallback to sendMessage if sending photo fails
            return $this->sendMessage($chatId, $caption . "\n\n🔗 View Image: " . $photoUrl, $replyMarkup);
        }
    }

    public function answerCallbackQuery(string $callbackQueryId, string $text = '', bool $showAlert = false): void
    {
        $params = [
            'callback_query_id' => $callbackQueryId,
        ];

        if (!empty($text)) {
            $params['text'] = $text;
            $params['show_alert'] = $showAlert;
        }

        try {
            $this->httpClient->post('answerCallbackQuery', ['json' => $params]);
        } catch (Exception $e) {
            Log::error("TelegramApiService answerCallbackQuery failed: " . $e->getMessage());
        }
    }

    /**
     * Get pending Telegram updates (long polling helper)
     */
    public function getUpdates(int $offset = 0, int $limit = 100, int $timeout = 0): array
    {
        $params = [
            'offset' => $offset,
            'limit' => $limit,
            'timeout' => $timeout,
        ];

        try {
            $response = $this->httpClient->post('getUpdates', ['json' => $params]);
            $data = json_decode($response->getBody()->getContents(), true);
            return $data['result'] ?? [];
        } catch (Exception $e) {
            Log::error("TelegramApiService getUpdates failed: " . $e->getMessage());
            return [];
        }
    }
}
