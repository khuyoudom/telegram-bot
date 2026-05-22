<?php

namespace App\Repositories\Eloquent;

use App\Models\Wallet;
use App\Models\Transaction;
use App\Repositories\Interfaces\WalletRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Exception;

class WalletRepository extends BaseRepository implements WalletRepositoryInterface
{
    public function __construct(Wallet $model)
    {
        parent::__construct($model);
    }

    public function findByTelegramUserId(int $telegramUserId): ?Wallet
    {
        return $this->model->where('telegram_user_id', $telegramUserId)->first();
    }

    public function credit(int $telegramUserId, float $amount, string $description, ?int $referenceId = null, ?string $referenceType = null): Wallet
    {
        if ($amount <= 0) {
            throw new Exception("Amount to credit must be positive.");
        }

        return DB::transaction(function () use ($telegramUserId, $amount, $description, $referenceId, $referenceType) {
            $wallet = $this->model->where('telegram_user_id', $telegramUserId)->lockForUpdate()->first();

            if (!$wallet) {
                $wallet = $this->model->create([
                    'telegram_user_id' => $telegramUserId,
                    'balance' => 0.00
                ]);
            }

            $balanceBefore = $wallet->balance;
            $wallet->balance += $amount;
            $wallet->save();

            // Create ledger entry
            Transaction::create([
                'wallet_id' => $wallet->id,
                'telegram_user_id' => $telegramUserId,
                'type' => $referenceType === 'Payment' ? 'deposit' : 'referral_bonus',
                'amount' => $amount,
                'direction' => 'in',
                'description' => $description,
                'reference_id' => $referenceId,
                'reference_type' => $referenceType
            ]);

            // Log detailed wallet history change
            DB::table('wallet_histories')->insert([
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $wallet->balance,
                'type' => 'credit',
                'reason' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $wallet;
        });
    }

    public function debit(int $telegramUserId, float $amount, string $description, ?int $referenceId = null, ?string $referenceType = null): Wallet
    {
        if ($amount <= 0) {
            throw new Exception("Amount to debit must be positive.");
        }

        return DB::transaction(function () use ($telegramUserId, $amount, $description, $referenceId, $referenceType) {
            $wallet = $this->model->where('telegram_user_id', $telegramUserId)->lockForUpdate()->firstOrFail();

            if ($wallet->balance < $amount) {
                throw new Exception("Insufficient wallet balance.");
            }

            $balanceBefore = $wallet->balance;
            $wallet->balance -= $amount;
            $wallet->save();

            // Create ledger entry
            Transaction::create([
                'wallet_id' => $wallet->id,
                'telegram_user_id' => $telegramUserId,
                'type' => 'purchase',
                'amount' => $amount,
                'direction' => 'out',
                'description' => $description,
                'reference_id' => $referenceId,
                'reference_type' => $referenceType
            ]);

            // Log detailed wallet history change
            DB::table('wallet_histories')->insert([
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $wallet->balance,
                'type' => 'debit',
                'reason' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $wallet;
        });
    }
}
