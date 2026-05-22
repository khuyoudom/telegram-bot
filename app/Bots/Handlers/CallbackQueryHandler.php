<?php

namespace App\Bots\Handlers;

use App\Models\TelegramUser;
use App\Models\Payment;
use App\Models\Service;
use App\Bots\Services\TelegramApiService;
use App\Bots\Keyboards\TelegramKeyboard;
use App\Bots\Commands\StartCommand;
use App\Bots\Commands\DepositCommand;
use App\Bots\Commands\BalanceCommand;
use App\Bots\Commands\HistoryCommand;
use App\Bots\Commands\SupportCommand;
use App\Bots\Commands\PromoCommand;
use App\Repositories\Interfaces\TelegramUserRepositoryInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Services\Payment\AbaPaymentService;
use App\Services\Order\OrderService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class CallbackQueryHandler
{
    protected TelegramApiService $apiService;
    protected TelegramUserRepositoryInterface $userRepository;
    protected CategoryRepositoryInterface $categoryRepository;
    protected ServiceRepositoryInterface $serviceRepository;
    protected AbaPaymentService $abaPaymentService;
    protected OrderService $orderService;

    // Commands instances
    protected StartCommand $startCommand;
    protected DepositCommand $depositCommand;
    protected BalanceCommand $balanceCommand;
    protected HistoryCommand $historyCommand;
    protected SupportCommand $supportCommand;
    protected PromoCommand $promoCommand;

    public function __construct(
        TelegramApiService $apiService,
        TelegramUserRepositoryInterface $userRepository,
        CategoryRepositoryInterface $categoryRepository,
        ServiceRepositoryInterface $serviceRepository,
        AbaPaymentService $abaPaymentService,
        OrderService $orderService,
        StartCommand $startCommand,
        DepositCommand $depositCommand,
        BalanceCommand $balanceCommand,
        HistoryCommand $historyCommand,
        SupportCommand $supportCommand,
        PromoCommand $promoCommand
    ) {
        $this->apiService = $apiService;
        $this->userRepository = $userRepository;
        $this->categoryRepository = $categoryRepository;
        $this->serviceRepository = $serviceRepository;
        $this->abaPaymentService = $abaPaymentService;
        $this->orderService = $orderService;

        $this->startCommand = $startCommand;
        $this->depositCommand = $depositCommand;
        $this->balanceCommand = $balanceCommand;
        $this->historyCommand = $historyCommand;
        $this->supportCommand = $supportCommand;
        $this->promoCommand = $promoCommand;
    }

    /**
     * Handle incoming inline callback query
     */
    public function handle(TelegramUser $user, array $callbackQuery): void
    {
        $callbackId = $callbackQuery['id'];
        $chatId = $callbackQuery['message']['chat']['id'];
        $telegramId = $callbackQuery['from']['id'];
        $data = $callbackQuery['data'];
        $lang = $user->language;

        // Reset step state unless actively expected
        if (!Str::startsWith($data, 'svc:') && !Str::startsWith($data, 'svc_buy:') && !Str::startsWith($data, 'pay_') && $user->current_step) {
            $this->userRepository->updateStep($telegramId, null);
        }

        // Main Navigation routing
        if ($data === 'menu_home') {
            $this->startCommand->handle($user);
        } elseif ($data === 'menu_buy') {
            $this->sendCategoriesList($user);
        } elseif ($data === 'menu_search') {
            $this->triggerSearchPrompt($user);
        } elseif ($data === 'menu_cart') {
            $this->showCart($user);
        } elseif ($data === 'menu_deposit') {
            $this->depositCommand->handle($user);
        } elseif ($data === 'menu_balance') {
            $this->balanceCommand->handle($user);
        } elseif ($data === 'menu_history') {
            $this->historyCommand->handle($user);
        } elseif ($data === 'menu_referral') {
            $this->sendReferralSystem($user);
        } elseif ($data === 'menu_language') {
            $this->sendLanguageSelector($user);
        } elseif ($data === 'menu_support') {
            $this->supportCommand->handle($user);
        } elseif ($data === 'menu_promo') {
            $this->promoCommand->handle($user);
        } 
        // E-Commerce Cart operations
        elseif (Str::startsWith($data, 'cart_add:')) {
            $svcId = (int)substr($data, 9);
            $this->addToCart($user, $svcId, $callbackId);
        } elseif ($data === 'cart_clear') {
            $tempData = $user->temp_data ?? [];
            $tempData['cart'] = [];
            $this->userRepository->updateStep($user->id, null, $tempData);
            $this->apiService->answerCallbackQuery($callbackId, $lang === 'kh' ? '🛒 សំអាតកន្ត្រកជោគជ័យ' : '🛒 Cart cleared successfully');
            $this->showCart($user);
        } elseif ($data === 'cart_checkout') {
            $this->userRepository->updateStep($user->id, 'cart:ask_player_id', $user->temp_data ?? []);
            $msg = $lang === 'kh'
                ? "🆔 *សូមវាយបញ្ចូល Player ID សម្រាប់ទូទាត់ទំនិញក្នុងកន្ត្រក៖*"
                : "🆔 *Please enter your game Player ID for checkout:*";
            $this->apiService->sendMessage($user->chat_id, $msg);
        }
        // Language updating
        elseif (Str::startsWith($data, 'set_lang_')) {
            $langCode = substr($data, 9);
            $user->update(['language' => $langCode]);
            $this->apiService->answerCallbackQuery($callbackId, $langCode === 'kh' ? 'បានផ្លាស់ប្តូរភាសារួចរាល់' : 'Language updated successfully');
            $this->startCommand->handle($user);
        } 
        // Category selected
        elseif (Str::startsWith($data, 'cat:')) {
            $catId = (int)substr($data, 4);
            $this->sendServicesList($user, $catId);
        } 
        // Service package details selected
        elseif (Str::startsWith($data, 'svc:')) {
            $svcId = (int)substr($data, 4);
            $this->showProductDetails($user, $svcId);
        } 
        // Instant Buy selected from product screen
        elseif (Str::startsWith($data, 'svc_buy:')) {
            $svcId = (int)substr($data, 8);
            $this->askPlayerId($user, $svcId);
        }
        // Checkout via Wallet balance
        elseif (Str::startsWith($data, 'pay_wallet:')) {
            $suffix = substr($data, 11);
            if ($suffix === 'cart') {
                $this->processWalletCartOrder($user);
            } else {
                $this->processWalletOrder($user, (int)$suffix);
            }
        } 
        // Checkout via direct ABA KHQR
        elseif (Str::startsWith($data, 'pay_khqr:')) {
            $suffix = substr($data, 9);
            if ($suffix === 'cart') {
                $this->processKhqrCartOrder($user);
            } else {
                $this->processKhqrOrder($user, (int)$suffix);
            }
        } 
        // Manual verification check refresh
        elseif (Str::startsWith($data, 'check_pay:')) {
            $paymentCode = substr($data, 10);
            $this->refreshKhqrPayment($user, $paymentCode);
        } 
        // Fallback catch-all
        else {
            $this->apiService->sendMessage($chatId, $lang === 'kh' ? '❌ ជម្រើសមិនត្រឹមត្រូវ។' : '❌ Invalid option.');
        }

        // Always answer callback query to stop Telegram loading spin indicator
        $this->apiService->answerCallbackQuery($callbackId);
    }

    /**
     * Categories selector screen
     */
    protected function sendCategoriesList(TelegramUser $user): void
    {
        $lang = $user->language;
        $categories = $this->categoryRepository->getActiveCategories();

        $text = $lang === 'kh'
            ? "🎮 *សូមជ្រើសរើសប្រភេទហ្គេមដែលអ្នកចង់ទិញ៖*"
            : "🎮 *Please select a game category to browse services:*";

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getCategoriesKeyboard($categories->all(), $lang));
    }

    /**
     * Services / diamond packages list
     */
    protected function sendServicesList(TelegramUser $user, int $categoryId): void
    {
        $lang = $user->language;
        $services = $this->serviceRepository->getServicesByCategory($categoryId);

        $text = $lang === 'kh'
            ? "💎 *សូមជ្រើសរើសចំនួនកាក់/ពេជ្រ ហ្គេមដែលអ្នកចង់ទិញ៖*"
            : "💎 *Please select the top-up diamond tier you want to buy:*";

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getServicesKeyboard($services->all(), $categoryId, $lang));
    }

    /**
     * Display Premium Product detail screen (satisfying image, price, description requirements)
     */
    protected function showProductDetails(TelegramUser $user, int $serviceId): void
    {
        $lang = $user->language;
        $service = $this->serviceRepository->findOrFail($serviceId);

        $name = $lang === 'kh' ? $service->name_kh : $service->name_en;
        $desc = $lang === 'kh' ? ($service->description_kh ?? 'មិនមានការពិពណ៌នា') : ($service->description_en ?? 'No description available');
        $price = number_format($service->price_usd, 2);

        $text = "💎 *{$name}*\n"
              . "-----------------------------------------\n"
              . "📝 *Description:* {$desc}\n"
              . "💰 *Price:* \${$price} USD\n"
              . "📦 *Stock Status:* " . ($service->is_auto_stock ? "⚡ Instant Auto Fulfillment" : $service->stock_count . " items remaining") . "\n\n"
              . ($lang === 'kh' ? "👇 សូមជ្រើសរើសជម្រើសខាងក្រោម៖" : "👇 Select an action below:");

        if ($service->image_url) {
            $this->apiService->sendPhoto($user->chat_id, $service->image_url, $text, TelegramKeyboard::getProductDetailsKeyboard($serviceId, $lang));
        } else {
            // Fallback default image or text representation
            $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getProductDetailsKeyboard($serviceId, $lang));
        }
    }

    /**
     * Add product to active cart in session
     */
    protected function addToCart(TelegramUser $user, int $serviceId, string $callbackId): void
    {
        $lang = $user->language;
        $service = $this->serviceRepository->find($serviceId);

        if (!$service) {
            $this->apiService->answerCallbackQuery($callbackId, $lang === 'kh' ? '❌ រកមិនឃើញទំនិញទេ' : '❌ Product not found');
            return;
        }

        $tempData = $user->temp_data ?? [];
        $cart = $tempData['cart'] ?? [];
        
        if (isset($cart[$serviceId])) {
            $cart[$serviceId]++;
        } else {
            $cart[$serviceId] = 1;
        }

        $tempData['cart'] = $cart;
        $this->userRepository->updateStep($user->id, $user->current_step, $tempData);

        $flashMsg = $lang === 'kh' ? '🛒 បានបន្ថែមទៅកន្ត្រកទំនិញ!' : '🛒 Added to shopping cart!';
        $this->apiService->answerCallbackQuery($callbackId, $flashMsg);

        // Render Cart Details screen directly
        $this->showCart($user);
    }

    /**
     * Show Cart items
     */
    protected function showCart(TelegramUser $user): void
    {
        $lang = $user->language;
        $tempData = $user->temp_data ?? [];
        $cart = $tempData['cart'] ?? [];

        if (empty($cart)) {
            $text = $lang === 'kh' ? "🛒 *កន្ត្រកទំនិញរបស់អ្នកគឺទទេស្អាត!*" : "🛒 *Your shopping cart is empty!*";
            $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getCartKeyboard(true, $lang));
            return;
        }

        $text = $lang === 'kh' 
            ? "🛒 *កន្ត្រកទំនិញបច្ចុប្បន្នរបស់អ្នក៖*\n-----------------------------------------\n" 
            : "🛒 *Your Shopping Cart Items:*\n-----------------------------------------\n";
        
        $totalSum = 0.00;
        foreach ($cart as $svcId => $qty) {
            $service = Service::find($svcId);
            if ($service) {
                $price = $service->price_usd * $qty;
                $totalSum += $price;
                $name = $lang === 'kh' ? $service->name_kh : $service->name_en;
                $text .= "💎 *{$name}*\n"
                       . "   `{$qty}` x \${$service->price_usd} = *\${$price}*\n\n";
            }
        }

        $text .= "-----------------------------------------\n"
               . ($lang === 'kh' ? "💰 ទឹកប្រាក់សរុប៖ *" : "💰 Grand Total: *") . "\$" . number_format($totalSum, 2) . "*\n\n"
               . ($lang === 'kh' ? "👇 សូមជ្រើសរើសជម្រើសខាងក្រោម៖" : "👇 Select an action:");

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getCartKeyboard(false, $lang));
    }

    /**
     * Request Player ID input
     */
    protected function askPlayerId(TelegramUser $user, int $serviceId): void
    {
        $lang = $user->language;
        $this->userRepository->updateStep($user->id, 'buy:ask_player_id', ['service_id' => $serviceId]);

        $msg = $lang === 'kh'
            ? "🆔 *សូមវាយបញ្ចូល Player ID ហ្គេមរបស់អ្នក៖*"
            : "🆔 *Please enter your game Player ID:*";

        $this->apiService->sendMessage($user->chat_id, $msg);
    }

    /**
     * Process order paid via wallet balance
     */
    protected function processWalletOrder(TelegramUser $user, int $serviceId): void
    {
        $lang = $user->language;
        $tempData = $user->temp_data ?? [];

        try {
            $promoId = $tempData['applied_promo_code_id'] ?? null;
            $discount = (float)($tempData['discount_amount'] ?? 0.00);

            $order = $this->orderService->createOrderFromWallet(
                $user->id,
                $serviceId,
                $tempData['player_id'],
                $tempData['zone_id'] ?? null,
                $tempData['server_id'] ?? null,
                $promoId,
                $discount
            );

            // Clean active step and promo details
            $this->userRepository->updateStep($user->id, null, [
                'applied_promo_code_id' => null,
                'applied_promo_code' => null,
                'applied_promo_value' => null,
                'applied_promo_type' => null,
                'discount_amount' => null,
                'price_usd' => null
            ]);

            $price = number_format($order->price_usd, 2);
            $cashback = number_format($order->price_usd * 0.02, 2);

            if ($lang === 'kh') {
                $text = "✅ *ការទិញសេវាកម្មបានជោគជ័យ!* 🎉\n-----------------------------------------\n"
                      . "🧾 លេខកូដកុម្មង់៖ `{$order->order_code}`\n"
                      . "💎 សេវាកម្ម៖ *{$order->service->name_kh}*\n"
                      . "🆔 Player ID: `{$order->player_id}`"
                      . ($order->zone_id ? " (Zone: `{$order->zone_id}`)" : "")
                      . ($order->server_id ? " (Server: `{$order->server_id}`)" : "") . "\n"
                      . "💵 បានទូទាត់៖ *\${$price}* (តាមកាបូបសមតុល្យ)\n"
                      . "🎁 ទទួលបានប្រាក់ត្រឡប់មកវិញ (Cashback 2%): *\${$cashback}*\n"
                      . "⚡ *ពេជ្រហ្គេមនឹងចូលគណនីរបស់អ្នកក្នុងរយៈពេល ១ ទៅ ៥ នាទី។*";
            } else {
                $text = "✅ *Purchase Successful!* 🎉\n-----------------------------------------\n"
                      . "🧾 Order Code: `{$order->order_code}`\n"
                      . "💎 Service: *{$order->service->name_en}*\n"
                      . "🆔 Player ID: `{$order->player_id}`"
                      . ($order->zone_id ? " (Zone: `{$order->zone_id}`)" : "")
                      . ($order->server_id ? " (Server: `{$order->server_id}`)" : "") . "\n"
                      . "💵 Amount Deducted: *\${$price}* (via Wallet)\n"
                      . "🎁 Received Cashback (2%): *\${$cashback}*\n"
                      . "⚡ *Diamonds will be credited to your game account in 1-5 minutes.*";
            }

            $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getBackToHome($lang));

        } catch (\Exception $e) {
            Log::error("Wallet checkout failed: " . $e->getMessage());
            $errMsg = $lang === 'kh' ? "❌ មិនអាចទិញបានទេ៖ " . $e->getMessage() : "❌ Purchase failed: " . $e->getMessage();
            $this->apiService->sendMessage($user->chat_id, $errMsg, TelegramKeyboard::getBackToHome($lang));
        }
    }

    /**
     * Process multi-item cart checkout via wallet balance
     */
    protected function processWalletCartOrder(TelegramUser $user): void
    {
        $lang = $user->language;
        $tempData = $user->temp_data ?? [];

        try {
            $order = $this->orderService->checkoutCart(
                $user->id,
                $tempData,
                'wallet'
            );

            // Clean active step, cart, and promo details
            $this->userRepository->updateStep($user->id, null, [
                'cart' => [],
                'applied_promo_code_id' => null,
                'applied_promo_code' => null,
                'applied_promo_value' => null,
                'applied_promo_type' => null,
                'discount_amount' => null,
                'price_usd' => null
            ]);

            $price = number_format($order->price_usd, 2);
            $cashback = number_format($order->price_usd * 0.02, 2);

            if ($lang === 'kh') {
                $text = "✅ *ទូទាត់កន្ត្រកទំនិញបានជោគជ័យ!* 🎉\n-----------------------------------------\n"
                      . "🧾 លេខកូដកុម្មង់៖ `{$order->order_code}`\n"
                      . "🆔 Player ID: `{$order->player_id}`"
                      . ($order->zone_id ? " (Zone/Server: `{$order->zone_id}`)" : "") . "\n"
                      . "💵 បានទូទាត់៖ *\${$price}* (តាមកាបូបសមតុល្យ)\n"
                      . "🎁 ទទួលបានប្រាក់ត្រឡប់មកវិញ (Cashback 2%): *\${$cashback}*\n"
                      . "⚡ *ពេជ្រហ្គេមនឹងចូលគណនីរបស់អ្នកក្នុងរយៈពេល ១ ទៅ ៥ នាទី។*";
            } else {
                $text = "✅ *Cart Purchase Successful!* 🎉\n-----------------------------------------\n"
                      . "🧾 Order Code: `{$order->order_code}`\n"
                      . "🆔 Player ID: `{$order->player_id}`"
                      . ($order->zone_id ? " (Zone/Server: `{$order->zone_id}`)" : "") . "\n"
                      . "💵 Amount Deducted: *\${$price}* (via Wallet)\n"
                      . "🎁 Received Cashback (2%): *\${$cashback}*\n"
                      . "⚡ *Diamonds will be credited to your game account in 1-5 minutes.*";
            }

            $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getBackToHome($lang));

        } catch (\Exception $e) {
            Log::error("Wallet cart checkout failed: " . $e->getMessage());
            $errMsg = $lang === 'kh' ? "❌ មិនអាចទិញបានទេ៖ " . $e->getMessage() : "❌ Purchase failed: " . $e->getMessage();
            $this->apiService->sendMessage($user->chat_id, $errMsg, TelegramKeyboard::getBackToHome($lang));
        }
    }

    /**
     * Process order paid via ABA KHQR invoice
     */
    protected function processKhqrOrder(TelegramUser $user, int $serviceId): void
    {
        $lang = $user->language;
        $tempData = $user->temp_data ?? [];
        $service = $this->serviceRepository->findOrFail($serviceId);

        try {
            $promoId = $tempData['applied_promo_code_id'] ?? null;
            $discount = (float)($tempData['discount_amount'] ?? 0.00);
            $payablePrice = max(0.00, $service->price_usd - $discount);

            // Generate Payment invoice session
            $paymentCode = 'PM-' . strtoupper(Str::random(8));
            $expiresAt = now()->addMinutes(10);
            
            $qrPayload = $this->abaPaymentService->generateKhqrPayload($paymentCode, $payablePrice, 'USD');
            $qrImageUrl = $this->abaPaymentService->getQrImageUrl($qrPayload);

            $payment = Payment::create([
                'payment_code' => $paymentCode,
                'telegram_user_id' => $user->id,
                'amount' => $payablePrice,
                'currency' => 'USD',
                'type' => 'direct_purchase',
                'status' => 'pending',
                'qr_payload' => $qrPayload,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt
            ]);

            // Create Order in pending state
            $this->orderService->createOrderFromKhqr(
                $user->id,
                $serviceId,
                $tempData['player_id'],
                $tempData['zone_id'] ?? null,
                $tempData['server_id'] ?? null,
                $payment->id,
                $promoId,
                $discount
            );

            // Clear state and promo coupon records
            $this->userRepository->updateStep($user->id, null, [
                'applied_promo_code_id' => null,
                'applied_promo_code' => null,
                'applied_promo_value' => null,
                'applied_promo_type' => null,
                'discount_amount' => null,
                'price_usd' => null
            ]);

            $price = number_format($payment->amount, 2);
            if ($lang === 'kh') {
                $caption = "📱 *ទូទាត់រហ័សតាមរយៈ ABA KHQR ស្វ័យប្រវត្ត!*\n-----------------------------------------\n"
                         . "🧾 លេខកូដទូទាត់៖ `{$payment->payment_code}`\n"
                         . "💵 ទឹកប្រាក់ត្រូវបង់៖ *\${$price}*\n"
                         . "⏳ ពេលវេលាទូទាត់៖ *១០ នាទី (រាប់ថយក្រោយ)*\n"
                         . "⚠️ _សូមទូទាត់មុនពេលកំណត់ ដើម្បីទទួលបានកាក់ស្វ័យប្រវត្ត!_";
            } else {
                $caption = "📱 *Scan to Pay with ABA KHQR (Instant Confirmation)*\n-----------------------------------------\n"
                         . "🧾 Payment Code: `{$payment->payment_code}`\n"
                         . "💵 Pay Amount: *\${$price}*\n"
                         . "⏳ Expiration: *10 Minutes (Countdown timer)*\n"
                         . "⚠️ _Please pay within the deadline. The system detects transactions automatically._";
            }

            $this->apiService->sendPhoto($user->chat_id, $payment->qr_image_url, $caption, TelegramKeyboard::getPaymentPendingKeyboard($payment->payment_code, $lang));

        } catch (\Exception $e) {
            Log::error("KHQR checkout failed: " . $e->getMessage());
            $errMsg = $lang === 'kh' ? "❌ មិនអាចបង្កើត KHQR បានទេ៖ " . $e->getMessage() : "❌ QR Generation failed: " . $e->getMessage();
            $this->apiService->sendMessage($user->chat_id, $errMsg, TelegramKeyboard::getBackToHome($lang));
        }
    }

    /**
     * Process multi-item cart checkout via ABA KHQR invoice
     */
    protected function processKhqrCartOrder(TelegramUser $user): void
    {
        $lang = $user->language;
        $tempData = $user->temp_data ?? [];

        try {
            $totalOriginalPrice = 0.00;
            $cart = $tempData['cart'] ?? [];
            foreach ($cart as $svcId => $qty) {
                $service = $this->serviceRepository->findOrFail($svcId);
                $totalOriginalPrice += ($service->price_usd * $qty);
            }

            $discount = (float)($tempData['discount_amount'] ?? 0.00);
            $payablePrice = max(0.00, $totalOriginalPrice - $discount);

            // Generate Payment invoice session
            $paymentCode = 'PM-' . strtoupper(Str::random(8));
            $expiresAt = now()->addMinutes(10);
            
            $qrPayload = $this->abaPaymentService->generateKhqrPayload($paymentCode, $payablePrice, 'USD');
            $qrImageUrl = $this->abaPaymentService->getQrImageUrl($qrPayload);

            $payment = Payment::create([
                'payment_code' => $paymentCode,
                'telegram_user_id' => $user->id,
                'amount' => $payablePrice,
                'currency' => 'USD',
                'type' => 'direct_purchase',
                'status' => 'pending',
                'qr_payload' => $qrPayload,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt
            ]);

            // Create Order associated to this KHQR invoice session
            $this->orderService->checkoutCart(
                $user->id,
                $tempData,
                'khqr',
                $payment->id
            );

            // Clear state and cart
            $this->userRepository->updateStep($user->id, null, [
                'cart' => [],
                'applied_promo_code_id' => null,
                'applied_promo_code' => null,
                'applied_promo_value' => null,
                'applied_promo_type' => null,
                'discount_amount' => null,
                'price_usd' => null
            ]);

            $price = number_format($payment->amount, 2);
            if ($lang === 'kh') {
                $caption = "📱 *ទូទាត់រហ័សតាមរយៈ ABA KHQR ស្វ័យប្រវត្ត!*\n-----------------------------------------\n"
                         . "🧾 លេខកូដទូទាត់៖ `{$payment->payment_code}`\n"
                         . "💵 ទឹកប្រាក់ត្រូវបង់៖ *\${$price}*\n"
                         . "⏳ ពេលវេលាទូទាត់៖ *១០ នាទី (រាប់ថយក្រោយ)*\n"
                         . "⚠️ _សូមទូទាត់មុនពេលកំណត់ ដើម្បីទទួលបានកាក់ស្វ័យប្រវត្ត!_";
            } else {
                $caption = "📱 *Scan to Pay with ABA KHQR (Instant Confirmation)*\n-----------------------------------------\n"
                         . "🧾 Payment Code: `{$payment->payment_code}`\n"
                         . "💵 Pay Amount: *\${$price}*\n"
                         . "⏳ Expiration: *10 Minutes (Countdown timer)*\n"
                         . "⚠️ _Please pay within the deadline. The system detects transactions automatically._";
            }

            $this->apiService->sendPhoto($user->chat_id, $payment->qr_image_url, $caption, TelegramKeyboard::getPaymentPendingKeyboard($payment->payment_code, $lang));

        } catch (\Exception $e) {
            Log::error("KHQR cart checkout failed: " . $e->getMessage());
            $errMsg = $lang === 'kh' ? "❌ មិនអាចបង្កើត KHQR បានទេ៖ " . $e->getMessage() : "❌ QR Generation failed: " . $e->getMessage();
            $this->apiService->sendMessage($user->chat_id, $errMsg, TelegramKeyboard::getBackToHome($lang));
        }
    }

    /**
     * Verify pending payment invoice status
     */
    protected function refreshKhqrPayment(TelegramUser $user, string $paymentCode): void
    {
        $lang = $user->language;
        $payment = Payment::where('payment_code', $paymentCode)->first();

        if (!$payment) {
            $this->apiService->sendMessage($user->chat_id, '❌ Invoice not found.');
            return;
        }

        if ($payment->status === 'paid') {
            $this->startCommand->handle($user);
            return;
        }

        if ($payment->isExpired()) {
            $payment->update(['status' => 'expired']);
            $this->apiService->sendMessage($user->chat_id, $lang === 'kh' ? '❌ វិក្កយបត្រនេះបានហួសកំណត់រួចរាល់ហើយ។' : '❌ This invoice has expired.', TelegramKeyboard::getBackToHome($lang));
            return;
        }

        $msg = $lang === 'kh'
            ? "⏳ *ប្រព័ន្ធកំពុងស្វែងរកការផ្ទេរប្រាក់របស់អ្នក...*\n_ប្រសិនបើអ្នកបានផ្ទេររួចរាល់ សមតុល្យនឹងកើនឡើងក្នុងកាបូបក្នុងពេលឆាប់ៗ។_"
            : "⏳ *Scanning bank database for your payment...*\n_If you completed the transfer, your balance will update automatically in a few seconds._";
        
        $this->apiService->sendMessage($user->chat_id, $msg, TelegramKeyboard::getPaymentPendingKeyboard($paymentCode, $lang));
    }

    /**
     * Trigger search input prompt
     */
    protected function triggerSearchPrompt(TelegramUser $user): void
    {
        $lang = $user->language;
        $this->userRepository->updateStep($user->id, 'search:ask_query');

        $msg = $lang === 'kh'
            ? "🔍 *សូមវាយបញ្ចូលពាក្យគន្លឹះដើម្បីស្វែងរកសេវាកម្ម (ឧទាហរណ៍៖ MLBB, PUBG, Diamonds)៖*"
            : "🔍 *Please type keywords to search for products (e.g., MLBB, PUBG, Diamonds):*";
        $this->apiService->sendMessage($user->chat_id, $msg);
    }

    /**
     * Render Referral system specs
     */
    protected function sendReferralSystem(TelegramUser $user): void
    {
        $lang = $user->language;
        $botName = config('services.telegram.bot_username', 'GameShopTopUpBot');
        $referralLink = "https://t.me/{$botName}?start={$user->referral_code}";
        
        if ($lang === 'kh') {
            $text = "👥 *កម្មវិធីណែនាំមិត្តភក្តិ ទទួលបានកាក់បន្ថែម!* 🎉\n-----------------------------------------\n"
                  . "💵 *ទទួលបានប្រាក់ឧបត្ថម្ភ \$0.50* រាល់ពេលមិត្តភក្តិដែលអ្នកណែនាំ ធ្វើការដាក់ប្រាក់ទិញជាលើកដំបូង Dean។\n\n"
                  . "🔗 *តំណភ្ជាប់ណែនាំមិត្តភក្តិរបស់អ្នក៖*\n`{$referralLink}`\n\n"
                  . "📊 ស្ថិតិរបស់អ្នក៖\n"
                  . "👥 មិត្តភក្តិដែលបានណែនាំ៖ *{$user->referrals_count} នាក់*\n"
                  . "💰 ប្រាក់រង្វាន់ដែលទទួលបានរួច៖ *\$" . number_format($user->referrals_count * 0.50, 2) . "*\n"
                  . "📢 _សូមចែករំលែកតំណភ្ជាប់ខាងលើដើម្បីចាប់ផ្តើមរកប្រាក់បន្ថែម!_";
        } else {
            $text = "👥 *Referral System - Earn Extra Wallet Balance!* 🎉\n-----------------------------------------\n"
                  . "💵 *Earn \$0.50 bonus* for every friend you refer who completes their first deposit/order.\n\n"
                  . "🔗 *Your Unique Referral Link:*\n`{$referralLink}`\n\n"
                  . "📊 Your Statistics:\n"
                  . "👥 Referred Friends: *{$user->referrals_count} members*\n"
                  . "💰 Bonus Earned to Date: *\$" . number_format($user->referrals_count * 0.50, 2) . "*\n"
                  . "📢 _Share your link now to start earning free shop credits!_";
        }

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getBackToHome($lang));
    }

    /**
     * Language Selection screen
     */
    protected function sendLanguageSelector(TelegramUser $user): void
    {
        $lang = $user->language;
        
        $text = $lang === 'kh'
            ? "🌐 *សូមជ្រើសរើសភាសារបស់អ្នក៖*"
            : "🌐 *Please select your preferred language:*";

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getLanguageSelector());
    }
}
