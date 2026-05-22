<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use App\Repositories\Interfaces\TelegramUserRepositoryInterface;

class CancelCommand implements BotCommandInterface
{
    protected TelegramApiService $apiService;
    protected TelegramUserRepositoryInterface $userRepository;
    protected StartCommand $startCommand;

    public function __construct(TelegramApiService $apiService, TelegramUserRepositoryInterface $userRepository, StartCommand $startCommand)
    {
        $this->apiService = $apiService;
        $this->userRepository = $userRepository;
        $this->startCommand = $startCommand;
    }

    public function handle(TelegramUser $user, array $args = []): void
    {
        // Reset state step
        $this->userRepository->updateStep($user->id, null);

        $lang = $user->language;
        $msg = $lang === 'kh' ? '❌ *បានបោះបង់ជំហានបច្ចុប្បន្នរួចរាល់។*' : '❌ *Current step has been cancelled.*';
        $this->apiService->sendMessage($user->chat_id, $msg);

        // Redirect back to home welcome menu
        $this->startCommand->handle($user);
    }
}
