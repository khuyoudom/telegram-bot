<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TelegramUser;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\Payment\AbaPaymentService;
use App\Bots\Services\TelegramBotService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Exception;

class DashboardController extends Controller
{
    protected AbaPaymentService $abaPaymentService;
    protected TelegramBotService $botService;

    public function __construct(AbaPaymentService $abaPaymentService, TelegramBotService $botService)
    {
        $this->abaPaymentService = $abaPaymentService;
        $this->botService = $botService;
    }

    /**
     * Display the Admin control panel with analytics & management lists
     */
    public function index(Request $request)
    {
        // 1. Calculate Statistics
        $totalRevenue = Payment::where('status', 'paid')->sum('amount');
        $totalUsers = TelegramUser::count();
        $totalOrders = Order::count();
        $completedOrders = Order::where('status', 'completed')->count();
        $pendingOrders = Order::where('status', 'processing')->count();
        
        $stats = [
            'total_revenue' => number_format($totalRevenue, 2),
            'total_users' => $totalUsers,
            'total_orders' => $totalOrders,
            'completed_orders' => $completedOrders,
            'pending_orders' => $pendingOrders,
            'completion_rate' => $totalOrders > 0 ? round(($completedOrders / $totalOrders) * 100) : 0,
        ];

        // 2. Fetch Lists
        $users = TelegramUser::with('wallet')->orderBy('created_at', 'desc')->get();
        $orders = Order::with(['telegramUser', 'service'])->orderBy('created_at', 'desc')->get();
        $payments = Payment::with('telegramUser')->orderBy('created_at', 'desc')->get();
        $services = Service::with('category')->orderBy('sort_order')->get();
        $transactions = Transaction::with('telegramUser')->orderBy('created_at', 'desc')->limit(50)->get();

        return view('admin.dashboard', compact('stats', 'users', 'orders', 'payments', 'services', 'transactions'));
    }

    /**
     * AJAX Action: Ban/Unban Telegram user
     */
    public function toggleUserStatus(int $id): JsonResponse
    {
        try {
            $user = TelegramUser::findOrFail($id);
            $newStatus = $user->status === 'active' ? 'banned' : 'active';
            $user->update(['status' => $newStatus]);

            // Notify user if unbanned or banned
            if ($newStatus === 'banned') {
                $this->botService->sendMessage($user->chat_id, '⚠️ *Your account has been banned by the administrator.*');
            } else {
                $this->botService->sendMessage($user->chat_id, '✅ *Your account has been unbanned. Welcome back!*');
            }

            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'message' => "User status successfully changed to {$newStatus}."
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * AJAX Action: Manually override and verify payment status (simulating bank success notification)
     */
    public function verifyPayment(int $id): JsonResponse
    {
        try {
            $payment = Payment::findOrFail($id);

            if ($payment->status !== 'pending') {
                return response()->json(['success' => false, 'message' => 'Payment already completed or expired.'], 422);
            }

            // Generate simulated TXN ID
            $txnId = 'MANUAL-' . strtoupper(uniqid());

            // Run verification logic through service
            $verifiedPayment = $this->abaPaymentService->verifyPayment($payment->payment_code, $txnId, [
                'manual_verification' => true,
                'verified_by_ip' => request()->ip()
            ]);

            if (!$verifiedPayment) {
                return response()->json(['success' => false, 'message' => 'Verification logic failed.'], 500);
            }

            // Trigger notification
            $this->notifyUserOfManualPaymentSuccess($verifiedPayment);

            return response()->json([
                'success' => true,
                'message' => 'Payment verified successfully. Account balance credited.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * AJAX Action: Update Service Pricing or stock level
     */
    public function updateService(Request $request, int $id): JsonResponse
    {
        try {
            $service = Service::findOrFail($id);
            
            $request->validate([
                'price_usd' => 'required|numeric|min:0.01',
                'stock_count' => 'required|integer|min:0',
                'is_auto_stock' => 'required|boolean'
            ]);

            $service->update([
                'price_usd' => $request->price_usd,
                'stock_count' => $request->stock_count,
                'is_auto_stock' => $request->is_auto_stock
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Service updated successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Send Real-time notification to Telegram User when payment is manually verified
     */
    protected function notifyUserOfManualPaymentSuccess(Payment $payment): void
    {
        $user = $payment->telegramUser;
        if (!$user) {
            return;
        }

        $lang = $user->language;
        $amount = number_format($payment->amount, 2);

        if ($payment->type === 'deposit') {
            if ($lang === 'kh') {
                $text = "🔔 *ការទូទាត់ត្រូវបានបញ្ជាក់ដោយដៃ!* 🛠️\n-----------------------------------------\n"
                      . "🧾 លេខកូដទូទាត់៖ `{$payment->payment_code}`\n"
                      . "💵 ទឹកប្រាក់ទទួលបាន៖ *\${$amount}*\n"
                      . "💰 សមតុល្យសរុបក្នុងកាបូប៖ *\$" . number_format($user->wallet->balance, 2) . "*\n\n"
                      . "✅ _សមតុល្យត្រូវបានបញ្ចូលដោយអ្នកគ្រប់គ្រងប្រព័ន្ធ។ សូមអរគុណ!_";
            } else {
                $text = "🔔 *Payment Confirmed Manually!* 🛠️\n-----------------------------------------\n"
                      . "🧾 Payment Code: `{$payment->payment_code}`\n"
                      . "💵 Amount Deposited: *\${$amount}*\n"
                      . "💰 Total Wallet Balance: *\$" . number_format($user->wallet->balance, 2) . "*\n\n"
                      . "✅ _Credits have been added to your wallet manually by Admin. Thank you!_";
            }
            $this->botService->sendMessage($user->chat_id, $text);
        } elseif ($payment->type === 'direct_purchase') {
            $order = $payment->order;
            if ($order) {
                $order->update([
                    'status' => 'completed',
                    'completed_at' => now()
                ]);

                $cashback = number_format($order->price_usd * 0.02, 2);

                if ($lang === 'kh') {
                    $text = "🔔 *កុម្មង់ត្រូវបានបញ្ជាក់ដោយដៃ!* 🛠️\n-----------------------------------------\n"
                          . "🧾 លេខកូដកុម្មង់៖ `{$order->order_code}`\n"
                          . "💎 សេវាកម្ម៖ *{$order->service->name_kh}*\n"
                          . "🆔 Player ID: `{$order->player_id}`" . ($order->zone_id ? " (Zone: `{$order->zone_id}`)" : "") . "\n"
                          . "💵 បានបង់៖ *\${$amount}* (តាម Admin Manual)\n"
                          . "🎁 ទទួលបានប្រាក់ត្រឡប់វិញ (Cashback 2%): *\${$cashback}*\n\n"
                          . "⚡ _ពេជ្រហ្គេមនឹងចូលគណនីរបស់អ្នកក្នុងរយៈពេល ១ ទៅ ៥ នាទី។ សូមអរគុណ!_";
                } else {
                    $text = "🔔 *Fulfillment Completed Manually!* 🛠️\n-----------------------------------------\n"
                          . "🧾 Order Code: `{$order->order_code}`\n"
                          . "💎 Service: *{$order->service->name_en}*\n"
                          . "🆔 Player ID: `{$order->player_id}`" . ($order->zone_id ? " (Zone: `{$order->zone_id}`)" : "") . "\n"
                          . "💵 Amount Paid: *\${$amount}* (via Admin Override)\n"
                          . "🎁 Received Cashback (2%): *\${$cashback}*\n\n"
                          . "⚡ _Diamonds will be credited to your game account in 1-5 minutes. Thank you!_";
                }
                $this->botService->sendMessage($user->chat_id, $text);
            }
        }
    }
}
