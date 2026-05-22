<?php

namespace App\Bots\Commands;

use App\Models\TelegramUser;
use App\Bots\Services\TelegramApiService;
use App\Bots\Keyboards\TelegramKeyboard;
use App\Repositories\Interfaces\OrderRepositoryInterface;

class HistoryCommand implements BotCommandInterface
{
    protected TelegramApiService $apiService;
    protected OrderRepositoryInterface $orderRepository;

    public function __construct(TelegramApiService $apiService, OrderRepositoryInterface $orderRepository)
    {
        $this->apiService = $apiService;
        $this->orderRepository = $orderRepository;
    }

    public function handle(TelegramUser $user, array $args = []): void
    {
        $lang = $user->language;
        $orders = $this->orderRepository->getOrdersByTelegramUser($user->id, 5);

        if ($orders->isEmpty()) {
            $text = $lang === 'kh'
                ? "❌ *អ្នកមិនទាន់មានប្រវត្តិកុម្មង់ទិញនៅឡើយទេ។*"
                : "❌ *You do not have any order history yet.*";
            $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getBackToHome($lang));
            return;
        }

        $text = $lang === 'kh' ? "👤 *ប្រវត្តិកុម្មង់ចុងក្រោយទាំង ៥ របស់អ្នក៖*\n-----------------------------------------\n" : "👤 *Your Last 5 Orders:*\n-----------------------------------------\n";

        foreach ($orders as $order) {
            $price = number_format($order->price_usd, 2);
            $serviceName = $lang === 'kh' ? $order->service->name_kh : $order->service->name_en;
            $statusStr = $order->status;
            if ($order->status === 'completed') {
                $statusStr = $lang === 'kh' ? '✅ រួចរាល់' : '✅ Completed';
            } elseif ($order->status === 'cancelled') {
                $statusStr = $lang === 'kh' ? '❌ បោះបង់' : '❌ Cancelled';
            } elseif ($order->status === 'processing') {
                $statusStr = $lang === 'kh' ? '⏳ កំពុងដំណើរការ' : '⏳ Processing';
            }

            $text .= "🧾 កូដ៖ `{$order->order_code}`\n"
                  . "💎 សេវាកម្ម៖ *{$serviceName}*\n"
                  . "🆔 Player ID: `{$order->player_id}`\n"
                  . "💵 តម្លៃទូទាត់៖ *\${$price}*\n"
                  . "📊 ស្ថានភាព៖ *{$statusStr}*\n"
                  . "📅 កាលបរិច្ឆេទ៖ _" . $order->created_at->format('Y-m-d H:i') . "_\n"
                  . "-----------------------------------------\n";
        }

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getBackToHome($lang));
    }
}
