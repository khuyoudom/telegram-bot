<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Payment;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Repositories\Interfaces\WalletRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class OrderService
{
    protected OrderRepositoryInterface $orderRepository;
    protected ServiceRepositoryInterface $serviceRepository;
    protected WalletRepositoryInterface $walletRepository;

    public function __construct(
        OrderRepositoryInterface $orderRepository,
        ServiceRepositoryInterface $serviceRepository,
        WalletRepositoryInterface $walletRepository
    ) {
        $this->orderRepository = $orderRepository;
        $this->serviceRepository = $serviceRepository;
        $this->walletRepository = $walletRepository;
    }

    /**
     * Create order using wallet balance (immediate deduction + instant fulfillment attempt)
     */
    public function createOrderFromWallet(
        int $telegramUserId, 
        int $serviceId, 
        string $playerId, 
        ?string $zoneId = null, 
        ?string $serverId = null,
        ?int $promoCodeId = null,
        float $discountAmount = 0.00
    ): Order {
        return DB::transaction(function () use ($telegramUserId, $serviceId, $playerId, $zoneId, $serverId, $promoCodeId, $discountAmount) {
            $service = $this->serviceRepository->findOrFail($serviceId);

            if (!$service->hasStock()) {
                throw new Exception("This service is currently out of stock.");
            }

            if ($service->status !== 'active') {
                throw new Exception("This service is currently unavailable.");
            }

            // Generate unique Order Code
            $orderCode = 'ORD-' . strtoupper(Str::random(8));
            while ($this->findByByCode($orderCode)) {
                $orderCode = 'ORD-' . strtoupper(Str::random(8));
            }

            $finalPrice = max(0.00, $service->price_usd - $discountAmount);

            // Debit user wallet
            $description = "Purchase service: {$service->name_en} ({$orderCode})";
            $this->walletRepository->debit($telegramUserId, $finalPrice, $description);

            // Decrement Stock
            $this->serviceRepository->decrementStock($serviceId, 1);

            // Create the Order
            $order = $this->orderRepository->create([
                'order_code' => $orderCode,
                'telegram_user_id' => $telegramUserId,
                'service_id' => $serviceId,
                'payment_id' => null,
                'player_id' => $playerId,
                'zone_id' => $zoneId,
                'server_id' => $serverId,
                'promo_code_id' => $promoCodeId,
                'discount_amount' => $discountAmount,
                'price_usd' => $finalPrice,
                'status' => 'completed', // Complete automatically for dynamic wallet orders
                'payment_method' => 'wallet',
                'completed_at' => now(),
            ]);

            // Create associated Order Item record
            DB::table('order_items')->insert([
                'order_id' => $order->id,
                'service_id' => $serviceId,
                'quantity' => 1,
                'price_usd' => $service->price_usd,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Increment coupon uses count if code was applied
            if ($promoCodeId) {
                DB::table('promo_codes')->where('id', $promoCodeId)->increment('uses_count');
            }

            // Apply Promo/Cashback System (bonus!)
            $this->processCashback($telegramUserId, $order);

            return $order;
        });
    }

    /**
     * Create order from KHQR (will start as pending/processing and get completed upon payment)
     */
    public function createOrderFromKhqr(
        int $telegramUserId, 
        int $serviceId, 
        string $playerId, 
        ?string $zoneId = null, 
        ?string $serverId = null,
        int $paymentId = 0,
        ?int $promoCodeId = null,
        float $discountAmount = 0.00
    ): Order {
        return DB::transaction(function () use ($telegramUserId, $serviceId, $playerId, $zoneId, $serverId, $paymentId, $promoCodeId, $discountAmount) {
            $service = $this->serviceRepository->findOrFail($serviceId);

            $orderCode = 'ORD-' . strtoupper(Str::random(8));
            while ($this->findByByCode($orderCode)) {
                $orderCode = 'ORD-' . strtoupper(Str::random(8));
            }

            $finalPrice = max(0.00, $service->price_usd - $discountAmount);

            // Create Order in pending state
            $order = $this->orderRepository->create([
                'order_code' => $orderCode,
                'telegram_user_id' => $telegramUserId,
                'service_id' => $serviceId,
                'payment_id' => $paymentId,
                'player_id' => $playerId,
                'zone_id' => $zoneId,
                'server_id' => $serverId,
                'promo_code_id' => $promoCodeId,
                'discount_amount' => $discountAmount,
                'price_usd' => $finalPrice,
                'status' => 'processing',
                'payment_method' => 'khqr',
            ]);

            // Create Order Item record
            DB::table('order_items')->insert([
                'order_id' => $order->id,
                'service_id' => $serviceId,
                'quantity' => 1,
                'price_usd' => $service->price_usd,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Increment coupon uses count if code was applied
            if ($promoCodeId) {
                DB::table('promo_codes')->where('id', $promoCodeId)->increment('uses_count');
            }

            return $order;
        });
    }

    /**
     * Cancel an order and issue a full balance refund if paid via wallet
     */
    public function cancelOrder(int $orderId, string $reason): Order
    {
        return DB::transaction(function () use ($orderId, $reason) {
            $order = $this->orderRepository->findOrFail($orderId);

            if (in_array($order->status, ['completed', 'cancelled'])) {
                throw new Exception("Order already finalized and cannot be cancelled.");
            }

            // Update status
            $this->orderRepository->updateStatus($orderId, 'cancelled', $reason);

            // Refund if paid via wallet
            if ($order->payment_method === 'wallet') {
                $description = "Refund for cancelled order {$order->order_code}";
                $this->walletRepository->credit(
                    $order->telegram_user_id,
                    $order->price_usd,
                    $description,
                    $order->id,
                    'Order'
                );
            }

            // Re-increment stock if stock was reserved
            $service = $order->service;
            if (!$service->is_auto_stock) {
                $service->increment('stock_count', 1);
            }

            return $order;
        });
    }

    /**
     * Calculate and issue 2% cashback for completed purchases
     */
    protected function processCashback(int $telegramUserId, Order $order): void
    {
        // 2% cashback
        $cashbackAmount = round($order->price_usd * 0.02, 2);
        if ($cashbackAmount > 0) {
            $this->walletRepository->credit(
                $telegramUserId,
                $cashbackAmount,
                "2% Cashback on Order: {$order->order_code}",
                $order->id,
                'Order'
            );
        }
    }

    /**
     * Checkout entire Cart (supports wallet and khqr checkout)
     */
    public function checkoutCart(
        int $telegramUserId,
        array $tempData,
        string $paymentMethod,
        ?int $paymentId = null
    ): Order {
        return DB::transaction(function () use ($telegramUserId, $tempData, $paymentMethod, $paymentId) {
            $cart = $tempData['cart'] ?? [];
            if (empty($cart)) {
                throw new Exception("Your shopping cart is empty.");
            }

            // Calculate totals
            $totalOriginalPrice = 0.00;
            foreach ($cart as $svcId => $qty) {
                $service = $this->serviceRepository->findOrFail($svcId);
                if ($service->status !== 'active') {
                    throw new Exception("Service {$service->name_en} is no longer active.");
                }
                if (!$service->hasStock()) {
                    throw new Exception("Service {$service->name_en} is currently out of stock.");
                }
                $totalOriginalPrice += ($service->price_usd * $qty);
            }

            // Apply discounts
            $discountAmount = $tempData['discount_amount'] ?? 0.00;
            $finalPrice = max(0.00, $totalOriginalPrice - $discountAmount);

            // Generate unique Order Code
            $orderCode = 'ORD-' . strtoupper(Str::random(8));
            while ($this->findByByCode($orderCode)) {
                $orderCode = 'ORD-' . strtoupper(Str::random(8));
            }

            // If wallet, perform balance deduction
            if ($paymentMethod === 'wallet') {
                $description = "Cart checkout: {$orderCode}";
                $this->walletRepository->debit($telegramUserId, $finalPrice, $description);
            }

            // Create Order
            $order = $this->orderRepository->create([
                'order_code' => $orderCode,
                'telegram_user_id' => $telegramUserId,
                'service_id' => array_key_first($cart), // Associate with first item as a fallback
                'payment_id' => $paymentId,
                'player_id' => $tempData['player_id'],
                'zone_id' => $tempData['zone_id'] ?? null,
                'server_id' => $tempData['server_id'] ?? null,
                'promo_code_id' => $tempData['applied_promo_code_id'] ?? null,
                'discount_amount' => $discountAmount,
                'price_usd' => $finalPrice,
                'status' => $paymentMethod === 'wallet' ? 'completed' : 'processing',
                'payment_method' => $paymentMethod,
                'completed_at' => $paymentMethod === 'wallet' ? now() : null,
            ]);

            // Create multiple Order Item records
            foreach ($cart as $svcId => $qty) {
                $service = $this->serviceRepository->findOrFail($svcId);
                
                // Decrement Stock
                $this->serviceRepository->decrementStock($svcId, $qty);

                DB::table('order_items')->insert([
                    'order_id' => $order->id,
                    'service_id' => $svcId,
                    'quantity' => $qty,
                    'price_usd' => $service->price_usd,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Increment coupon uses count if code was applied
            if (isset($tempData['applied_promo_code_id'])) {
                DB::table('promo_codes')->where('id', $tempData['applied_promo_code_id'])->increment('uses_count');
            }

            // Apply cashback if wallet payment completed
            if ($paymentMethod === 'wallet') {
                $this->processCashback($telegramUserId, $order);
            }

            return $order;
        });
    }

    /**
     * Find by code helper (avoids typing problems in Repository wrapper)
     */
    protected function findByByCode(string $code): ?Order
    {
        return Order::where('order_code', $code)->first();
    }
}
