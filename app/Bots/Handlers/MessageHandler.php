<?php

namespace App\Bots\Handlers;

use App\Models\TelegramUser;
use App\Models\Service;
use App\Bots\Services\TelegramApiService;
use App\Bots\Keyboards\TelegramKeyboard;
use App\Bots\Commands\StartCommand;
use App\Bots\Commands\MenuCommand;
use App\Bots\Commands\BalanceCommand;
use App\Bots\Commands\DepositCommand;
use App\Bots\Commands\HistoryCommand;
use App\Bots\Commands\SupportCommand;
use App\Bots\Commands\CancelCommand;
use App\Bots\Commands\PromoCommand;
use App\Repositories\Interfaces\TelegramUserRepositoryInterface;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Services\Payment\AbaPaymentService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MessageHandler
{
    protected TelegramApiService $apiService;
    protected TelegramUserRepositoryInterface $userRepository;
    protected ServiceRepositoryInterface $serviceRepository;
    protected AbaPaymentService $abaPaymentService;

    // Commands instances
    protected StartCommand $startCommand;
    protected MenuCommand $menuCommand;
    protected BalanceCommand $balanceCommand;
    protected DepositCommand $depositCommand;
    protected HistoryCommand $historyCommand;
    protected SupportCommand $supportCommand;
    protected CancelCommand $cancelCommand;
    protected PromoCommand $promoCommand;

    public function __construct(
        TelegramApiService $apiService,
        TelegramUserRepositoryInterface $userRepository,
        ServiceRepositoryInterface $serviceRepository,
        AbaPaymentService $abaPaymentService,
        StartCommand $startCommand,
        MenuCommand $menuCommand,
        BalanceCommand $balanceCommand,
        DepositCommand $depositCommand,
        HistoryCommand $historyCommand,
        SupportCommand $supportCommand,
        CancelCommand $cancelCommand,
        PromoCommand $promoCommand
    ) {
        $this->apiService = $apiService;
        $this->userRepository = $userRepository;
        $this->serviceRepository = $serviceRepository;
        $this->abaPaymentService = $abaPaymentService;

        $this->startCommand = $startCommand;
        $this->menuCommand = $menuCommand;
        $this->balanceCommand = $balanceCommand;
        $this->depositCommand = $depositCommand;
        $this->historyCommand = $historyCommand;
        $this->supportCommand = $supportCommand;
        $this->cancelCommand = $cancelCommand;
        $this->promoCommand = $promoCommand;
    }

    /**
     * Handle incoming Text message
     */
    public function handle(TelegramUser $user, array $message): void
    {
        $text = trim($message['text'] ?? '');

        if (empty($text)) {
            return;
        }

        // 1. Process standard slash commands
        if (Str::startsWith($text, '/')) {
            $command = explode(' ', $text)[0];

            switch ($command) {
                case '/start':
                    $this->startCommand->handle($user);
                    break;
                case '/menu':
                    $this->menuCommand->handle($user);
                    break;
                case '/balance':
                    $this->balanceCommand->handle($user);
                    break;
                case '/deposit':
                    $this->depositCommand->handle($user);
                    break;
                case '/history':
                    $this->historyCommand->handle($user);
                    break;
                case '/support':
                    $this->supportCommand->handle($user);
                    break;
                case '/cancel':
                    $this->cancelCommand->handle($user);
                    break;
                case '/promo':
                    $this->promoCommand->handle($user);
                    break;
                case '/search':
                    $this->triggerSearchPrompt($user);
                    break;
                case '/cart':
                    $this->showCart($user);
                    break;
                default:
                    $lang = $user->language;
                    $msg = $lang === 'kh' ? '❌ មិនស្គាល់ពាក្យបញ្ជានេះទេ។ សូមវាយ /menu' : '❌ Command not recognized. Type /menu';
                    $this->apiService->sendMessage($user->chat_id, $msg);
                    break;
            }
            return;
        }

        // 2. Process conversation state flow step steps
        if ($user->current_step) {
            $this->processStepFlow($user, $text);
            return;
        }

        // Default fallback: show welcome menu
        $this->startCommand->handle($user);
    }

    /**
     * Multi-step dialog parser
     */
    protected function processStepFlow(TelegramUser $user, string $input): void
    {
        $step = $user->current_step;
        $tempData = $user->temp_data ?? [];
        $lang = $user->language;

        // A. Buy service Player ID collection step
        if ($step === 'buy:ask_player_id') {
            $tempData['player_id'] = $input;
            $service = $this->serviceRepository->find($tempData['service_id']);

            if (!$service) {
                $this->apiService->sendMessage($user->chat_id, '❌ Service not found.', TelegramKeyboard::getBackToHome($lang));
                $this->userRepository->updateStep($user->id, null);
                return;
            }

            $categorySlug = $service->category->slug;
            if (in_array($categorySlug, ['mlbb', 'pubg'])) {
                $this->userRepository->updateStep($user->id, 'buy:ask_zone_id', $tempData);
                $msg = $lang === 'kh' 
                    ? '👇 សូមវាយបញ្ចូល Zone ID ហ្គេមរបស់អ្នក (ឧទាហរណ៍៖ 1234)៖'
                    : '👇 Please enter your game Zone ID (e.g. 1234):';
                $this->apiService->sendMessage($user->chat_id, $msg);
            } elseif ($categorySlug === 'honor_of_kings') {
                $this->userRepository->updateStep($user->id, 'buy:ask_server_id', $tempData);
                $msg = $lang === 'kh'
                    ? '👇 សូមវាយបញ្ចូល Server ID ហ្គេមរបស់អ្នក (ឧទاهرណ៍៖ Europe, Asia)៖'
                    : '👇 Please enter your game Server ID (e.g. Europe, Asia):';
                $this->apiService->sendMessage($user->chat_id, $msg);
            } else {
                $tempData['zone_id'] = null;
                $tempData['server_id'] = null;
                $this->showOrderConfirm($user, $service, $tempData);
            }
        } 
        // B. Buy service Zone ID collection step
        elseif ($step === 'buy:ask_zone_id') {
            $tempData['zone_id'] = $input;
            $service = $this->serviceRepository->find($tempData['service_id']);
            $this->showOrderConfirm($user, $service, $tempData);
        } 
        // C. Buy service Server ID collection step
        elseif ($step === 'buy:ask_server_id') {
            $tempData['server_id'] = $input;
            $service = $this->serviceRepository->find($tempData['service_id']);
            $this->showOrderConfirm($user, $service, $tempData);
        }
        // D. Deposit credits amount step
        elseif ($step === 'deposit:ask_amount') {
            $amount = (float)$input;
            if ($amount < 0.50 || $amount > 1000.00) {
                $msg = $lang === 'kh'
                    ? '❌ ចំនួនទឹកប្រាក់ដាក់ត្រូវតែស្ថិតនៅចន្លោះពី $0.50 ដល់ $1,000.00។ សូមវាយបញ្ចូលឡើងវិញ៖'
                    : '❌ Deposit amount must be between $0.50 and $1,000.00. Please enter again:';
                $this->apiService->sendMessage($user->chat_id, $msg);
                return;
            }

            $this->generateDepositPayment($user, $amount);
        }
        // E. Promo code validation step
        elseif ($step === 'promo:ask_code') {
            $this->applyPromoCode($user, $input);
        }
        // F. Product Search Query step
        elseif ($step === 'search:ask_query') {
            $this->processSearchQuery($user, $input);
        }
        // G. Cart Checkout Player ID step
        elseif ($step === 'cart:ask_player_id') {
            $tempData['player_id'] = $input;
            // Ask for Zone ID as standard precaution or proceed
            $this->userRepository->updateStep($user->id, 'cart:ask_zone_id', $tempData);
            $msg = $lang === 'kh'
                ? '👇 (តាមជម្រើស) សូមវាយបញ្ចូល Zone ID / Server ID (បើមាន) ឬវាយ "skip" ៖'
                : '👇 (Optional) Please enter Zone ID / Server ID (if applicable) or type "skip":';
            $this->apiService->sendMessage($user->chat_id, $msg);
        }
        // H. Cart Checkout Zone ID step
        elseif ($step === 'cart:ask_zone_id') {
            if (strtolower(trim($input)) !== 'skip') {
                $tempData['zone_id'] = $input;
            } else {
                $tempData['zone_id'] = null;
            }
            $this->showCartOrderConfirm($user, $tempData);
        }
    }

    /**
     * Trigger search input phase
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
     * Run product search queries and show results
     */
    protected function processSearchQuery(TelegramUser $user, string $query): void
    {
        $lang = $user->language;
        
        $services = DB::table('services')
            ->join('categories', 'services.category_id', '=', 'categories.id')
            ->select('services.*', 'categories.slug as category_slug')
            ->where('services.status', 'active')
            ->where(function($q) use ($query) {
                $q->where('services.name_en', 'LIKE', "%{$query}%")
                  ->orWhere('services.name_kh', 'LIKE', "%{$query}%")
                  ->orWhere('categories.name_en', 'LIKE', "%{$query}%")
                  ->orWhere('categories.name_kh', 'LIKE', "%{$query}%");
            })
            ->limit(10)
            ->get();

        // Clear active step
        $this->userRepository->updateStep($user->id, null);

        if ($services->isEmpty()) {
            $msg = $lang === 'kh'
                ? "❌ មិនមានទិន្នន័យស្វែងរកសម្រាប់ `{$query}` ទេ។"
                : "❌ No products or services found matching `{$query}`.";
            $this->apiService->sendMessage($user->chat_id, $msg, TelegramKeyboard::getBackToHome($lang));
            return;
        }

        $msg = $lang === 'kh'
            ? "🔍 *លទ្ធផលស្វែងរកសម្រាប់ `{$query}` ៖*"
            : "🔍 *Search Results for `{$query}`:*";

        $keyboard = [];
        foreach ($services as $service) {
            $name = $lang === 'kh' ? $service->name_kh : $service->name_en;
            $price = number_format($service->price_usd, 2);
            $keyboard[] = [
                ['text' => "💎 {$name} - \${$price}", 'callback_data' => "svc:{$service->id}"]
            ];
        }
        $keyboard[] = [
            ['text' => $lang === 'kh' ? '🏠 ម៉ឺនុយដើម' : '🏠 Back to Home', 'callback_data' => 'menu_home']
        ];

        $this->apiService->sendMessage($user->chat_id, $msg, ['inline_keyboard' => $keyboard]);
    }

    /**
     * Renders shopping cart view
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
     * Render Purchase Confirmation details
     */
    protected function showOrderConfirm(TelegramUser $user, Service $service, array $tempData): void
    {
        $lang = $user->language;
        $playerId = $tempData['player_id'];
        $zoneId = $tempData['zone_id'] ?? null;
        $serverId = $tempData['server_id'] ?? null;
        
        $originalPrice = $service->price_usd;
        $discountAmount = 0.00;
        $finalPrice = $originalPrice;

        if (isset($tempData['applied_promo_code_id'])) {
            $promoVal = (float)$tempData['applied_promo_value'];
            if ($tempData['applied_promo_type'] === 'percent') {
                $discountAmount = round($originalPrice * ($promoVal / 100), 2);
            } else {
                $discountAmount = min($promoVal, $originalPrice);
            }
            $finalPrice = max(0.00, $originalPrice - $discountAmount);
            
            $tempData['discount_amount'] = $discountAmount;
            $tempData['price_usd'] = $finalPrice;
        } else {
            $tempData['discount_amount'] = 0.00;
            $tempData['price_usd'] = $originalPrice;
        }

        $this->userRepository->updateStep($user->id, 'buy:confirm_payment', $tempData);

        $priceStr = number_format($originalPrice, 2);
        $finalStr = number_format($finalPrice, 2);
        $discountStr = number_format($discountAmount, 2);

        if ($lang === 'kh') {
            $text = "📝 *ពិនិត្យព័ត៌មានកុម្មង់របស់អ្នកឡើងវិញ៖*\n-----------------------------------------\n"
                  . "🎮 ហ្គេម៖ *{$service->category->name_kh}*\n"
                  . "💎 សេវាកម្ម៖ *{$service->name_kh}*\n"
                  . "🆔 Player ID: `{$playerId}`"
                  . ($zoneId ? " (Zone ID: `{$zoneId}`)" : "")
                  . ($serverId ? " (Server: `{$serverId}`)" : "") . "\n"
                  . "💵 តម្លៃដើម៖ *\${$priceStr}*\n";
                  
            if ($discountAmount > 0) {
                $text .= "🎁 បញ្ចុះតម្លៃ (Promo `{$tempData['applied_promo_code']}`): *-\${$discountStr}*\n"
                       . "💰 តម្លៃទូទាត់ចុងក្រោយ៖ *\${$finalStr}*\n";
            } else {
                $text .= "💰 តម្លៃទូទាត់៖ *\${$priceStr}*\n";
            }
            
            $text .= "-----------------------------------------\n"
                  . "👇 សូមជ្រើសរើសវិធីទូទាត់ប្រាក់៖";
        } else {
            $text = "📝 *Review Your Purchase Details:*\n-----------------------------------------\n"
                  . "🎮 Game: *{$service->category->name_en}*\n"
                  . "💎 Service: *{$service->name_en}*\n"
                  . "🆔 Player ID: `{$playerId}`"
                  . ($zoneId ? " (Zone ID: `{$zoneId}`)" : "")
                  . ($serverId ? " (Server: `{$serverId}`)" : "") . "\n"
                  . "💵 Original Price: *\${$priceStr}*\n";

            if ($discountAmount > 0) {
                $text .= "🎁 Coupon Discount (`{$tempData['applied_promo_code']}`): *-\${$discountStr}*\n"
                       . "💰 Final Purchase Price: *\${$finalStr}*\n";
            } else {
                $text .= "💰 Purchase Price: *\${$priceStr}*\n";
            }

            $text .= "-----------------------------------------\n"
                  . "👇 Please select a payment option:";
        }

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getPaymentMethodsKeyboard($service->id, $lang));
    }

    /**
     * Render multi-item Cart Order details before payment
     */
    protected function showCartOrderConfirm(TelegramUser $user, array $tempData): void
    {
        $lang = $user->language;
        $playerId = $tempData['player_id'];
        $zoneId = $tempData['zone_id'] ?? null;
        $cart = $tempData['cart'] ?? [];

        if (empty($cart)) {
            $this->apiService->sendMessage($user->chat_id, '❌ Cart is empty.', TelegramKeyboard::getBackToHome($lang));
            return;
        }

        $totalOriginalPrice = 0.00;
        $itemsText = "";

        foreach ($cart as $svcId => $qty) {
            $service = Service::find($svcId);
            if ($service) {
                $price = $service->price_usd * $qty;
                $totalOriginalPrice += $price;
                $name = $lang === 'kh' ? $service->name_kh : $service->name_en;
                $itemsText .= "• {$name} (x{$qty}) - \${$price}\n";
            }
        }

        $discountAmount = 0.00;
        $finalPrice = $totalOriginalPrice;

        if (isset($tempData['applied_promo_code_id'])) {
            $promoVal = (float)$tempData['applied_promo_value'];
            if ($tempData['applied_promo_type'] === 'percent') {
                $discountAmount = round($totalOriginalPrice * ($promoVal / 100), 2);
            } else {
                $discountAmount = min($promoVal, $totalOriginalPrice);
            }
            $finalPrice = max(0.00, $totalOriginalPrice - $discountAmount);
            
            $tempData['discount_amount'] = $discountAmount;
            $tempData['price_usd'] = $finalPrice;
        } else {
            $tempData['discount_amount'] = 0.00;
            $tempData['price_usd'] = $totalOriginalPrice;
        }

        $this->userRepository->updateStep($user->id, 'cart:confirm_payment', $tempData);

        $priceStr = number_format($totalOriginalPrice, 2);
        $finalStr = number_format($finalPrice, 2);
        $discountStr = number_format($discountAmount, 2);

        if ($lang === 'kh') {
            $text = "📝 *ពិនិត្យព័ត៌មានកន្ត្រកទំនិញរបស់អ្នក៖*\n-----------------------------------------\n"
                  . "📦 ទំនិញក្នុងកន្ត្រក៖\n{$itemsText}\n"
                  . "🆔 Player ID: `{$playerId}`"
                  . ($zoneId ? " (Zone/Server: `{$zoneId}`)" : "") . "\n"
                  . "💵 តម្លៃដើម៖ *\${$priceStr}*\n";

            if ($discountAmount > 0) {
                $text .= "🎁 បញ្ចុះតម្លៃ (Promo `{$tempData['applied_promo_code']}`): *-\${$discountStr}*\n"
                       . "💰 តម្លៃទូទាត់ចុងក្រោយ៖ *\${$finalStr}*\n";
            } else {
                $text .= "💰 តម្លៃទូទាត់៖ *\${$priceStr}*\n";
            }

            $text .= "-----------------------------------------\n"
                  . "👇 សូមជ្រើសរើសវិធីទូទាត់ប្រាក់៖";
        } else {
            $text = "📝 *Review Your Cart Checkout Details:*\n-----------------------------------------\n"
                  . "📦 Items in Cart:\n{$itemsText}\n"
                  . "🆔 Player ID: `{$playerId}`"
                  . ($zoneId ? " (Zone/Server: `{$zoneId}`)" : "") . "\n"
                  . "💵 Original Price: *\${$priceStr}*\n";

            if ($discountAmount > 0) {
                $text .= "🎁 Coupon Discount (`{$tempData['applied_promo_code']}`): *-\${$discountStr}*\n"
                       . "💰 Final Purchase Price: *\${$finalStr}*\n";
            } else {
                $text .= "💰 Purchase Price: *\${$priceStr}*\n";
            }

            $text .= "-----------------------------------------\n"
                  . "👇 Please select a payment option:";
        }

        $this->apiService->sendMessage($user->chat_id, $text, TelegramKeyboard::getPaymentMethodsKeyboard(0, $lang, true));
    }

    /**
     * Generate dynamic payment model for Deposits
     */
    protected function generateDepositPayment(TelegramUser $user, float $amount): void
    {
        $lang = $user->language;

        try {
            $paymentCode = 'PM-' . strtoupper(Str::random(8));
            $expiresAt = now()->addMinutes(10);
            
            $qrPayload = $this->abaPaymentService->generateKhqrPayload($paymentCode, $amount, 'USD');
            $qrImageUrl = $this->abaPaymentService->getQrImageUrl($qrPayload);

            $payment = \App\Models\Payment::create([
                'payment_code' => $paymentCode,
                'telegram_user_id' => $user->id,
                'amount' => $amount,
                'currency' => 'USD',
                'type' => 'deposit',
                'status' => 'pending',
                'qr_payload' => $qrPayload,
                'qr_image_url' => $qrImageUrl,
                'expires_at' => $expiresAt
            ]);

            // Clear state step
            $this->userRepository->updateStep($user->id, null);
            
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
            Log::error("Failed to generate deposit payment: " . $e->getMessage());
            $errMsg = $lang === 'kh' ? "❌ កំហុសបច្ចេកទេស៖ " . $e->getMessage() : "❌ Technical error: " . $e->getMessage();
            $this->apiService->sendMessage($user->chat_id, $errMsg, TelegramKeyboard::getBackToHome($lang));
        }
    }

    /**
     * Validate and Apply Promo Code
     */
    protected function applyPromoCode(TelegramUser $user, string $inputCode): void
    {
        $lang = $user->language;
        $code = strtoupper(trim($inputCode));

        $promo = DB::table('promo_codes')
            ->where('code', $code)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$promo || ($promo->max_uses !== null && $promo->uses_count >= $promo->max_uses)) {
            $msg = $lang === 'kh' 
                ? '❌ លេខកូដនេះមិនត្រឹមត្រូវ ហួសកំណត់ ឬត្រូវបានប្រើប្រាស់អស់នាយករួចហើយ។' 
                : '❌ This promo code is invalid, expired, or has reached its maximum usage limit.';
            $this->apiService->sendMessage($user->chat_id, $msg, TelegramKeyboard::getBackToHome($lang));
            $this->userRepository->updateStep($user->id, null);
            return;
        }

        $tempData = $user->temp_data ?? [];
        $tempData['applied_promo_code_id'] = $promo->id;
        $tempData['applied_promo_code'] = $promo->code;
        $tempData['applied_promo_value'] = $promo->value;
        $tempData['applied_promo_type'] = $promo->type;
        $this->userRepository->updateStep($user->id, null, $tempData);

        $discountVal = $promo->type === 'percent' ? $promo->value . '%' : '$' . number_format($promo->value, 2);

        if ($lang === 'kh') {
            $msg = "✅ *បានដាក់បញ្ចូលកូដបញ្ចុះតម្លៃជោគជ័យ!* 🎉\n"
                 . "🎁 លេខកូដ៖ `{$promo->code}`\n"
                 . "💸 ទទួលបានការបញ្ចុះតម្លៃ៖ *{$discountVal}* នៅពេលទិញកាក់បន្ទាប់របស់អ្នក។";
        } else {
            $msg = "✅ *Promo Code Applied Successfully!* 🎉\n"
                 . "🎁 Code: `{$promo->code}`\n"
                 . "💸 You will receive a discount of *{$discountVal}* on your next purchase.";
        }

        $this->apiService->sendMessage($user->chat_id, $msg, TelegramKeyboard::getBackToHome($lang));
    }
}
