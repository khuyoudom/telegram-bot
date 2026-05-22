<?php

namespace App\Repositories\Eloquent;

use App\Models\TelegramUser;
use App\Models\Wallet;
use App\Repositories\Interfaces\TelegramUserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TelegramUserRepository extends BaseRepository implements TelegramUserRepositoryInterface
{
    public function __construct(TelegramUser $model)
    {
        parent::__construct($model);
    }

    public function findByTelegramId(int $telegramId): ?TelegramUser
    {
        return $this->model->find($telegramId);
    }

    public function getOrCreateTelegramUser(array $data): TelegramUser
    {
        return DB::transaction(function () use ($data) {
            $user = $this->model->find($data['id']);

            if (!$user) {
                // Generate a unique referral code
                $referralCode = 'REF' . strtoupper(Str::random(8));
                while ($this->model->where('referral_code', $referralCode)->exists()) {
                    $referralCode = 'REF' . strtoupper(Str::random(8));
                }

                $user = $this->model->create([
                    'id' => $data['id'],
                    'first_name' => $data['first_name'] ?? null,
                    'last_name' => $data['last_name'] ?? null,
                    'username' => $data['username'] ?? null,
                    'chat_id' => $data['chat_id'],
                    'language' => $data['language'] ?? 'en',
                    'referral_code' => $referralCode,
                    'referred_by' => $data['referred_by'] ?? null,
                ]);

                // Create associated wallet
                $user->wallet()->create([
                    'balance' => 0.00
                ]);

                // If referred by someone, increment their referral count
                if ($user->referred_by) {
                    $referrer = $this->model->find($user->referred_by);
                    if ($referrer) {
                        $referrer->increment('referrals_count');
                        
                        // Log the referral
                        DB::table('referrals')->insert([
                            'referrer_id' => $referrer->id,
                            'referred_id' => $user->id,
                            'reward_amount' => 0.50, // e.g. $0.50 bonus for referral (pending deposit/activation)
                            'is_paid' => false,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    }
                }
            } else {
                // Update basic info in case it changed
                $user->update([
                    'first_name' => $data['first_name'] ?? $user->first_name,
                    'last_name' => $data['last_name'] ?? $user->last_name,
                    'username' => $data['username'] ?? $user->username,
                ]);
            }

            return $user;
        });
    }

    public function findByReferralCode(string $code): ?TelegramUser
    {
        return $this->model->where('referral_code', $code)->first();
    }

    public function updateStep(int $telegramId, ?string $step, array $tempData = []): bool
    {
        $user = $this->findByTelegramId($telegramId);
        if (!$user) {
            return false;
        }

        return $user->update([
            'current_step' => $step,
            'temp_data' => array_merge($user->temp_data ?? [], $tempData)
        ]);
    }
}
