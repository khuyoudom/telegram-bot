<?php

namespace App\Services\Payment;

use App\Models\Payment;
use App\Repositories\Interfaces\PaymentRepositoryInterface;
use App\Repositories\Interfaces\WalletRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Exception;

class AbaPaymentService
{
    protected PaymentRepositoryInterface $paymentRepository;
    protected WalletRepositoryInterface $walletRepository;

    // Default ABA Merchant Credentials (typical configuration)
    protected string $merchantId;
    protected string $merchantName;
    protected string $merchantAcc;

    public function __construct(
        PaymentRepositoryInterface $paymentRepository,
        WalletRepositoryInterface $walletRepository
    ) {
        $this->paymentRepository = $paymentRepository;
        $this->walletRepository = $walletRepository;

        $this->merchantId = config('services.aba.merchant_id', 'MERCH000001');
        $this->merchantName = config('services.aba.merchant_name', 'GAME SHOP BOT');
        $this->merchantAcc = config('services.aba.merchant_account', '000555999'); // ABA Account number
    }

    /**
     * Generate dynamic EMVCo KHQR Payload for ABA KHQR scans
     */
    public function generateKhqrPayload(string $paymentCode, float $amount, string $currency = 'USD'): string
    {
        $currencyCode = ($currency === 'KHR') ? '116' : '840'; // ISO 4217

        // Format amount: 2 decimal places, e.g. "1.50"
        $formattedAmount = number_format($amount, 2, '.', '');

        // EMVCo tags
        $tags = [
            '00' => '01', // Payload Format Indicator
            '01' => '12', // Point of Initiation Method: 12 (Dynamic QR)
        ];

        // Merchant Account Info (tag 30 for ABA)
        $subTags30 = [
            '00' => 'kh.com.aba', // Global Unique Identifier
            '01' => $this->merchantAcc, // Merchant Account ID
            '02' => str_replace(' ', '', $this->merchantName), // Merchant Name (no spaces for EMVCo tag 30 subtag 2)
        ];
        $merchantInfoPayload = $this->buildEmvcoString($subTags30);
        $tags['30'] = $merchantInfoPayload;

        $tags['52'] = '5999'; // Merchant Category Code (Miscellaneous)
        $tags['53'] = $currencyCode; // Currency
        $tags['54'] = $formattedAmount; // Amount
        $tags['58'] = 'KH'; // Country Code
        $tags['59'] = substr($this->merchantName, 0, 25); // Merchant Name
        $tags['60'] = 'Phnom Penh'; // Merchant City

        // Additional Data Field (tag 62)
        $subTags62 = [
            '01' => $paymentCode, // Bill Number
            '05' => $paymentCode, // Reference Label
        ];
        $tags['62'] = $this->buildEmvcoString($subTags62);

        // Build string without CRC
        $preCrcString = $this->buildEmvcoString($tags) . '6304';

        // Calculate CRC16 CCITT
        $crc = $this->calculateCrc16($preCrcString);

        return $preCrcString . $crc;
    }

    /**
     * Build standard EMVCo tag length value structure
     */
    protected function buildEmvcoString(array $tags): string
    {
        $emvco = '';
        foreach ($tags as $tag => $value) {
            $len = str_pad(strlen($value), 2, '0', STR_PAD_LEFT);
            $emvco .= $tag . $len . $value;
        }
        return $emvco;
    }

    /**
     * Calculate CRC-16 CCITT Checksum for EMVCo
     */
    protected function calculateCrc16(string $str): string
    {
        $crc = 0xFFFF;
        $len = strlen($str);
        for ($c = 0; $c < $len; $c++) {
            $crc ^= (ord($str[$c]) << 8);
            for ($i = 0; $i < 8; $i++) {
                if ($crc & 0x8000) {
                    $crc = ($crc << 1) ^ 0x1021;
                } else {
                    $crc = $crc << 1;
                }
            }
        }
        $crc &= 0xFFFF;
        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /**
     * Generate QR image URL utilizing high-availability QRServer API
     */
    public function getQrImageUrl(string $qrPayload): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . urlencode($qrPayload);
    }

    /**
     * Simulate or perform webhook payment verification
     */
    public function verifyPayment(string $paymentCode, string $txnId, array $callbackData = []): ?Payment
    {
        Log::info("ABA Callback received for code: {$paymentCode}, TxnId: {$txnId}");

        $payment = $this->paymentRepository->findByCode($paymentCode);
        if (!$payment) {
            Log::warning("Payment not found for code: {$paymentCode}");
            return null;
        }

        if ($payment->status !== 'pending') {
            Log::info("Payment {$paymentCode} already processed. Status: {$payment->status}");
            return $payment;
        }

        // Mark as paid in database repository (safely locked)
        $payment = $this->paymentRepository->markAsPaid($paymentCode, $txnId, $callbackData);
        
        if ($payment && $payment->status === 'paid') {
            // Process the business logic:
            if ($payment->type === 'deposit') {
                // Deposit wallet
                $this->walletRepository->credit(
                    $payment->telegram_user_id,
                    $payment->amount,
                    "Deposit via ABA KHQR Ref: {$txnId}",
                    $payment->id,
                    'Payment'
                );

                // Check for referral reward validation (e.g. payout $0.50 if referred user deposits for the first time)
                $this->processReferralReward($payment->telegram_user_id);
            }
        }

        return $payment;
    }

    /**
     * Checks if user has a pending referral payout, credits referrer if criteria is met
     */
    protected function processReferralReward(int $telegramUserId): void
    {
        $referral = \App\Models\Referral::where('referred_id', $telegramUserId)
            ->where('is_paid', false)
            ->first();

        if ($referral) {
            $referrer = \App\Models\TelegramUser::find($referral->referrer_id);
            if ($referrer) {
                // Credit referrer with bonus
                $this->walletRepository->credit(
                    $referrer->id,
                    $referral->reward_amount,
                    "Referral Bonus from User ID: {$telegramUserId}",
                    $referral->id,
                    'Payment'
                );

                // Mark referral as paid
                $referral->update(['is_paid' => true]);
            }
        }
    }
}
