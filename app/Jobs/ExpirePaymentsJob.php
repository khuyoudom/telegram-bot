<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Models\Order;
use App\Repositories\Interfaces\PaymentRepositoryInterface;
use App\Services\Order\OrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ExpirePaymentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(PaymentRepositoryInterface $paymentRepository, OrderService $orderService): void
    {
        Log::info('Running background job to expire outstanding payment invoices...');

        // 1. Expire payments in the repository
        $expiredCount = $paymentRepository->expirePendingPayments();
        Log::info("Expired {$expiredCount} pending payment invoices.");

        // 2. Fetch all orders where the payment status is now expired and cancel them
        $expiredOrders = Order::whereHas('payment', function ($query) {
            $query->where('status', 'expired');
        })->where('status', 'processing')->get();

        foreach ($expiredOrders as $order) {
            try {
                $orderService->cancelOrder($order->id, 'Associated payment session expired.');
                Log::info("Cancelled processing order: {$order->order_code} due to expired payment.");
            } catch (\Exception $e) {
                Log::error("Failed to cancel expired order {$order->id}: " . $e->getMessage());
            }
        }
    }
}
