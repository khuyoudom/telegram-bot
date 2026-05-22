<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Service;
use App\Models\TelegramUser;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create standard administrator user for web portal
        User::updateOrCreate(
            ['email' => 'admin@gameshop.com'],
            [
                'name' => 'Shop Manager',
                'password' => bcrypt('admin12345'),
            ]
        );

        // 2. Create categories
        $mlbb = Category::create([
            'name_en' => 'Mobile Legends: Bang Bang',
            'name_kh' => 'ម៉ូបាលលីជេន (MLBB)',
            'slug' => 'mlbb',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $freefire = Category::create([
            'name_en' => 'Free Fire',
            'name_kh' => 'ហ្វ្រីហ្វាយ (Free Fire)',
            'slug' => 'free_fire',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $pubg = Category::create([
            'name_en' => 'PUBG Mobile',
            'name_kh' => 'ផាប់ជីម៉ូបាល (PUBG Mobile)',
            'slug' => 'pubg',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        // 3. Create services
        // MLBB Services
        Service::create([
            'category_id' => $mlbb->id,
            'name_en' => '86 Diamonds',
            'name_kh' => '៨៦ គ្រាប់ (ពេជ្រ)',
            'description_en' => 'Get 86 Diamonds instantly to unlock heroes, skins, and participate in special draws in Mobile Legends: Bang Bang!',
            'description_kh' => 'ទទួលបាន ៨៦ ពេជ្រភ្លាមៗ ដើម្បីទិញ skin វីរបុរស និងចូលរួមការចាប់ឆ្នោតពិសេសក្នុងហ្គេម Mobile Legends!',
            'image_url' => 'https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=400&auto=format&fit=crop', // beautiful game controller mock
            'price_usd' => 1.30,
            'stock_count' => 0,
            'is_auto_stock' => true,
            'status' => 'active',
            'sort_order' => 1,
        ]);

        Service::create([
            'category_id' => $mlbb->id,
            'name_en' => '257 Diamonds',
            'name_kh' => '២៥៧ គ្រាប់ (ពេជ្រ)',
            'description_en' => 'Get 257 Diamonds! The perfect mid-tier top-up pack to get skins, emotes, and level up your Twilight Pass!',
            'description_kh' => 'ទទួលបាន ២៥៧ ពេជ្រ! កញ្ចប់កម្រិតមធ្យមដ៏ល្អបំផុតសម្រាប់ទិញ skin កាយវិការ និងបង្កើន Twilight Pass របស់អ្នក!',
            'image_url' => 'https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=400&auto=format&fit=crop',
            'price_usd' => 3.80,
            'stock_count' => 0,
            'is_auto_stock' => true,
            'status' => 'active',
            'sort_order' => 2,
        ]);

        Service::create([
            'category_id' => $mlbb->id,
            'name_en' => '706 Diamonds',
            'name_kh' => '៧០៦ គ្រាប់ (ពេជ្រ)',
            'description_en' => 'Supercharge your account with 706 Diamonds! Instantly obtain premium skins, Starlight Memberships, and massive rewards!',
            'description_kh' => 'បង្កើនគណនីរបស់អ្នកជាមួយ ៧០៦ ពេជ្រ! ទទួលបាន skin លំដាប់ premium, សមាជិកភាព Starlight និងរង្វាន់ដ៏ធំភ្លាមៗ!',
            'image_url' => 'https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=400&auto=format&fit=crop',
            'price_usd' => 9.99,
            'stock_count' => 0,
            'is_auto_stock' => true,
            'status' => 'active',
            'sort_order' => 3,
        ]);

        // Free Fire Services
        Service::create([
            'category_id' => $freefire->id,
            'name_en' => '100 Diamonds',
            'name_kh' => '១០០ គ្រាប់ (ពេជ្រ)',
            'description_en' => 'Top up 100 Diamonds to unlock characters, cool weapon skins, and exclusive bundles in Free Fire!',
            'description_kh' => 'បញ្ចូល ១០០ ពេជ្រ ដើម្បីបើកតួអង្គថ្មី skin កាំភ្លើងឡូយៗ និងកញ្ចប់ផ្តាច់មុខក្នុងហ្គេម Free Fire!',
            'image_url' => 'https://images.unsplash.com/photo-1511512578047-dfb367046420?q=80&w=400&auto=format&fit=crop', // classic gaming setup
            'price_usd' => 0.90,
            'stock_count' => 0,
            'is_auto_stock' => true,
            'status' => 'active',
            'sort_order' => 1,
        ]);

        Service::create([
            'category_id' => $freefire->id,
            'name_en' => '530 Diamonds',
            'name_kh' => '៥៣០ គ្រាប់ (ពេជ្រ)',
            'description_en' => 'Get 530 Diamonds! Participate in Luck Royale draws and secure premium outfits and special bundle crates!',
            'description_kh' => 'ទទួលបាន ៥៣០ ពេជ្រ! ចូលរួមការចាប់រង្វាន់ Luck Royale និងទទួលបានឈុតសម្លៀកបំពាក់ដ៏ស្រស់ស្អាតភ្លាមៗ!',
            'image_url' => 'https://images.unsplash.com/photo-1511512578047-dfb367046420?q=80&w=400&auto=format&fit=crop',
            'price_usd' => 4.50,
            'stock_count' => 0,
            'is_auto_stock' => true,
            'status' => 'active',
            'sort_order' => 2,
        ]);

        // PUBG Mobile UC
        Service::create([
            'category_id' => $pubg->id,
            'name_en' => '60 UC',
            'name_kh' => '៦០ យូស៊ី (UC)',
            'description_en' => 'Purchase 60 UC for PUBG Mobile to buy battle crates, weapon finishes, and cool parity items!',
            'description_kh' => 'ទិញ ៦០ UC សម្រាប់ PUBG Mobile ដើម្បីបើកប្រអប់សំណាង skin កាំភ្លើង និងសម្ភារៈតុបតែងជាច្រើនទៀត!',
            'image_url' => 'https://images.unsplash.com/photo-1552820728-8b83bb6b773f?q=80&w=400&auto=format&fit=crop', // vibrant screen
            'price_usd' => 0.95,
            'stock_count' => 10,
            'is_auto_stock' => false,
            'status' => 'active',
            'sort_order' => 1,
        ]);

        Service::create([
            'category_id' => $pubg->id,
            'name_en' => '325 UC',
            'name_kh' => '៣២៥ យូស៊ី (UC)',
            'description_en' => 'Get 325 UC! Access Royale Pass rewards, high-tier vehicle finishes, and join premium lucky crates!',
            'description_kh' => 'ទទួលបាន ៣២៥ UC! អាចទិញ Royale Pass, skin ឡានទំនើបៗ និងបើកប្រអប់សំណាងលំដាប់ខ្ពស់!',
            'image_url' => 'https://images.unsplash.com/photo-1552820728-8b83bb6b773f?q=80&w=400&auto=format&fit=crop',
            'price_usd' => 4.80,
            'stock_count' => 50,
            'is_auto_stock' => false,
            'status' => 'active',
            'sort_order' => 2,
        ]);

        // 4. Create sample Telegram users & wallets & transaction ledger entries
        // User 1: Active user with balance
        $user1 = TelegramUser::create([
            'id' => 987654321,
            'first_name' => 'Sopheap',
            'last_name' => 'Rin',
            'username' => 'sopheap_rin',
            'chat_id' => 987654321,
            'language' => 'kh',
            'referral_code' => 'REF' . strtoupper(Str::random(6)),
            'status' => 'active',
        ]);

        $wallet1 = Wallet::where('telegram_user_id', $user1->id)->first();
        if ($wallet1) {
            $wallet1->update(['balance' => 50.00]);
        } else {
            $wallet1 = Wallet::create([
                'telegram_user_id' => $user1->id,
                'balance' => 50.00,
            ]);
        }

        Transaction::create([
            'wallet_id' => $wallet1->id,
            'telegram_user_id' => $user1->id,
            'amount' => 50.00,
            'direction' => 'in',
            'type' => 'deposit',
            'description' => 'Initial deposit via ABA KHQR Pay',
            'reference_id' => null,
            'reference_type' => null,
        ]);

        // User 2: Banned user demo
        $user2 = TelegramUser::create([
            'id' => 123456789,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'username' => 'johndoe',
            'chat_id' => 123456789,
            'language' => 'en',
            'referral_code' => 'REF' . strtoupper(Str::random(6)),
            'status' => 'banned',
        ]);

        // 5. Create some mock orders & payments for live stats
        // Paid payment and Completed order
        $payment1 = Payment::create([
            'payment_code' => 'PM-MOCK888',
            'telegram_user_id' => $user1->id,
            'amount' => 9.99,
            'currency' => 'USD',
            'type' => 'direct_purchase',
            'status' => 'paid',
            'qr_payload' => 'dummy-qr-string',
            'qr_image_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=dummy',
            'txn_id' => 'TXNABA99901',
            'expires_at' => now()->addMinutes(10),
            'paid_at' => now(),
        ]);

        $service1 = Service::where('name_en', '706 Diamonds')->first();
        Order::create([
            'order_code' => 'ORD-MOCK999',
            'telegram_user_id' => $user1->id,
            'service_id' => $service1->id,
            'payment_id' => $payment1->id,
            'player_id' => '5432167',
            'zone_id' => '8821',
            'price_usd' => 9.99,
            'status' => 'completed',
            'payment_method' => 'khqr',
            'completed_at' => now(),
        ]);

        // Pending payment for dashboard Force Verify trigger testing
        Payment::create([
            'payment_code' => 'PM-PEND999',
            'telegram_user_id' => $user1->id,
            'amount' => 25.00,
            'currency' => 'USD',
            'type' => 'deposit',
            'status' => 'pending',
            'qr_payload' => 'dummy-qr-string',
            'qr_image_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=dummy',
            'txn_id' => null,
            'expires_at' => now()->addMinutes(10),
        ]);
    }
}
