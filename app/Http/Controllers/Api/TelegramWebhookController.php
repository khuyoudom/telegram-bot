<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Bots\Services\TelegramBotService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    protected TelegramBotService $botService;

    public function __construct(TelegramBotService $botService)
    {
        $this->botService = $botService;
    }

    /**
     * Handle incoming Telegram webhook updates
     */
    public function handle(Request $request): JsonResponse
    {
        // 1. Security: Validate Telegram Webhook Secret Token
        $clientSecret = $request->header('X-Telegram-Bot-Api-Secret-Token');
        $expectedSecret = config('services.telegram.webhook_secret', 'my-super-secret-token-123');

        if ($clientSecret !== $expectedSecret) {
            Log::warning('Unauthorized Webhook attempt: secret token does not match.', [
                'received' => $clientSecret,
                'ip' => $request->ip()
            ]);
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // 2. Dispatch payload to TelegramBotService
        $payload = $request->all();
        if (!empty($payload)) {
            $this->botService->handleWebhook($payload);
        }

        return response()->json(['status' => 'ok'], 200);
    }
}
