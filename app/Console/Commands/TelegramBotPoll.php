<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Bots\Services\TelegramApiService;
use App\Bots\Services\TelegramBotService;
use Exception;

class TelegramBotPoll extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:poll';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run the Telegram Bot listener in real-time long polling mode';

    protected TelegramApiService $apiService;
    protected TelegramBotService $botService;

    public function __construct(TelegramApiService $apiService, TelegramBotService $botService)
    {
        parent::__construct();
        $this->apiService = $apiService;
        $this->botService = $botService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("==================================================");
        $this->info("      ⚡ TELEGRAM GAME SHOP BOT POLLING ⚡       ");
        $this->info("==================================================");
        $this->comment("Initializing long polling session...");
        
        $botToken = config('services.telegram.bot_token');
        if (!$botToken || str_contains($botToken, 'YOUR_NEW_TELEGRAM_TOKEN') || str_contains($botToken, 'ABCdefGhIJKlmNo')) {
            $this->error("❌ Error: TELEGRAM_BOT_TOKEN is not configured or holds a placeholder inside your .env file!");
            return Command::FAILURE;
        }

        $this->info("✔ Active Token Loaded: " . substr($botToken, 0, 10) . "..." . substr($botToken, -5));
        $this->comment("Starting main polling loop (Press Ctrl+C to terminate)...");

        $offset = 0;
        
        while (true) {
            try {
                $updates = $this->apiService->getUpdates($offset, 100, 5);
                
                foreach ($updates as $update) {
                    $offset = $update['update_id'] + 1;
                    
                    if (isset($update['message'])) {
                        $msg = $update['message'];
                        $from = $msg['from']['first_name'] ?? 'User';
                        $text = $msg['text'] ?? '';
                        $this->info("📩 Inbound Message from [{$from}]: '{$text}'");
                    } elseif (isset($update['callback_query'])) {
                        $cb = $update['callback_query'];
                        $from = $cb['from']['first_name'] ?? 'User';
                        $data = $cb['data'] ?? '';
                        $this->info("🖱 Button Click from [{$from}]: '{$data}'");
                    }

                    // Dispatch update payload
                    $this->botService->handleWebhook($update);
                }

            } catch (Exception $e) {
                $this->error("⚠ Exception encountered: " . $e->getMessage());
                sleep(2);
            }

            usleep(500000); // 0.5s pause to prevent rapid rate-limits
        }

        return Command::SUCCESS;
    }
}
