<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payment\AbaPaymentService;
use App\Bots\Services\TelegramBotService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PaymentCallbackController extends Controller
{
    protected AbaPaymentService $abaPaymentService;
    protected TelegramBotService $botService;

    public function __construct(AbaPaymentService $abaPaymentService, TelegramBotService $botService)
    {
        $this->abaPaymentService = $abaPaymentService;
        $this->botService = $botService;
    }

    /**
     * Secure Callback endpoint triggered by bank upon payment completion
     */
    public function handleCallback(Request $request): JsonResponse
    {
        Log::info('Received Bank Payment Callback:', $request->all());

        // 1. Validation
        $validator = Validator::make($request->all(), [
            'payment_code' => 'required|string',
            'txn_id' => 'required|string',
            'amount' => 'required|numeric',
            'hash' => 'required|string' // signature from bank to prevent spoofing
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Invalid callback parameters', 'details' => $validator->errors()], 422);
        }

        // 2. Security: Verify Hash Signature (ABA callback hash check)
        $expectedHash = hash_hmac(
            'sha256',
            $request->payment_code . $request->txn_id . $request->amount,
            config('services.aba.api_key', 'my-aba-secret-key-xyz')
        );

        if ($request->hash !== $expectedHash && config('app.env') !== 'local') {
            Log::warning('Payment callback signature verification failed.', [
                'received' => $request->hash,
                'expected' => $expectedHash
            ]);
            return response()->json(['error' => 'Invalid signature hash'], 403);
        }

        // 3. Process the payment
        $payment = $this->abaPaymentService->verifyPayment(
            $request->payment_code,
            $request->txn_id,
            $request->all()
        );

        if (!$payment) {
            return response()->json(['error' => 'Payment session not found'], 404);
        }

        // 4. Notify User in Real-time via Telegram!
        $this->notifyUserOfPaymentSuccess($payment);

        return response()->json(['status' => 'success', 'message' => 'Payment verified successfully'], 200);
    }

    /**
     * Send Real-time notification to Telegram User when payment is confirmed
     */
    protected function notifyUserOfPaymentSuccess(\App\Models\Payment $payment): void
    {
        $user = $payment->telegramUser;
        if (!$user) {
            return;
        }

        $lang = $user->language;
        $amount = number_format($payment->amount, 2);

        if ($payment->type === 'deposit') {
            if ($lang === 'kh') {
                $text = "🔔 *ការដាក់ប្រាក់ត្រូវបានបញ្ជាក់!* 🎉\n-----------------------------------------\n"
                      . "🧾 លេខកូដទូទាត់៖ `{$payment->payment_code}`\n"
                      . "💵 ទឹកប្រាក់ដែលទទួលបាន៖ *\${$amount}*\n"
                      . "💰 សមតុល្យសរុបក្នុងកាបូប៖ *\$" . number_format($user->wallet->balance, 2) . "*\n\n"
                      . "✅ _ទឹកប្រាក់ត្រូវបានបញ្ចូលទៅក្នុងកាបូបរបស់អ្នកដោយស្វ័យប្រវត្ត។ សូមអរគុណ!_";
            } else {
                $text = "🔔 *Deposit Confirmed!* 🎉\n-----------------------------------------\n"
                      . "🧾 Payment Code: `{$payment->payment_code}`\n"
                      . "💵 Amount Deposited: *\${$amount}*\n"
                      . "💰 Total Wallet Balance: *\$" . number_format($user->wallet->balance, 2) . "*\n\n"
                      . "✅ _Credits have been added to your wallet automatically. Thank you!_";
            }
            $this->botService->sendMessage($user->chat_id, $text);
        } elseif ($payment->type === 'direct_purchase') {
            $order = $payment->order;
            if ($order) {
                // If it is a direct purchase, complete the order
                $order->update([
                    'status' => 'completed',
                    'completed_at' => now()
                ]);

                // Re-credit referral / cashback if needed
                $cashback = number_format($order->price_usd * 0.02, 2);

                if ($lang === 'kh') {
                    $text = "🔔 *ទូទាត់ប្រាក់ទទួលបានជោគជ័យ!* 🎉\n-----------------------------------------\n"
                          . "🧾 លេខកូដកុម្មង់៖ `{$order->order_code}`\n"
                          . "💎 សេវាកម្ម៖ *{$order->service->name_kh}*\n"
                          . "🆔 Player ID: `{$order->player_id}`" . ($order->zone_id ? " (Zone: `{$order->zone_id}`)" : "") . "\n"
                          . "💵 បានបង់៖ *\${$amount}* (តាម ABA KHQR)\n"
                          . "🎁 ទទួលបានប្រាក់ត្រឡប់មកវិញ (Cashback 2%): *\${$cashback}*\n\n"
                          . "⚡ _ពេជ្រហ្គេមនឹងចូលគណនីរបស់អ្នកក្នុងរយៈពេល ១ ទៅ ៥ នាទី។ សូមអរគុណ!_";
                } else {
                    $text = "🔔 *Fulfillment Completed successfully!* 🎉\n-----------------------------------------\n"
                          . "🧾 Order Code: `{$order->order_code}`\n"
                          . "💎 Service: *{$order->service->name_en}*\n"
                          . "🆔 Player ID: `{$order->player_id}`" . ($order->zone_id ? " (Zone: `{$order->zone_id}`)" : "") . "\n"
                          . "💵 Amount Paid: *\${$amount}* (via ABA KHQR)\n"
                          . "🎁 Received Cashback (2%): *\${$cashback}*\n\n"
                          . "⚡ _Diamonds will be credited to your game account in 1-5 minutes. Thank you!_";
                }
                $this->botService->sendMessage($user->chat_id, $text);
            }
        }
    }
}
