<?php

namespace App\Bots\Keyboards;

class TelegramKeyboard
{
    /**
     * Get Main Menu Keyboard (Khmer / English)
     */
    public static function getMainMenu(string $lang = 'en'): array
    {
        if ($lang === 'kh') {
            return [
                'inline_keyboard' => [
                    [
                        ['text' => '🎮 ទិញពេជ្រហ្គេម', 'callback_data' => 'menu_buy'],
                        ['text' => '🔍 ស្វែងរកសេវាកម្ម', 'callback_data' => 'menu_search']
                    ],
                    [
                        ['text' => '🛒 កន្ត្រកទំនិញ', 'callback_data' => 'menu_cart'],
                        ['text' => '👛 ពិនិត្យសមតុល្យ', 'callback_data' => 'menu_balance']
                    ],
                    [
                        ['text' => '💰 ដាក់ប្រាក់ចូលកាបូប', 'callback_data' => 'menu_deposit'],
                        ['text' => '📜 ប្រវត្តិកុម្មង់ទិញ', 'callback_data' => 'menu_history']
                    ],
                    [
                        ['text' => '🎁 លេខកូដបញ្ចុះតម្លៃ', 'callback_data' => 'menu_promo'],
                        ['text' => '👥 ប្រព័ន្ធណែនាំមិត្ត', 'callback_data' => 'menu_referral']
                    ],
                    [
                        ['text' => '☎️ ជំនួយបច្ចេកទេស', 'callback_data' => 'menu_support'],
                        ['text' => '🌐 ផ្លាស់ប្តូរភាសា', 'callback_data' => 'menu_language']
                    ]
                ]
            ];
        }

        return [
            'inline_keyboard' => [
                [
                    ['text' => '🎮 Buy Game Diamonds', 'callback_data' => 'menu_buy'],
                    ['text' => '🔍 Search Products', 'callback_data' => 'menu_search']
                ],
                [
                    ['text' => '🛒 View Cart', 'callback_data' => 'menu_cart'],
                    ['text' => '👛 Wallet Balance', 'callback_data' => 'menu_balance']
                ],
                [
                    ['text' => '💰 Deposit Credits', 'callback_data' => 'menu_deposit'],
                    ['text' => '📜 Order History', 'callback_data' => 'menu_history']
                ],
                [
                    ['text' => '🎁 Promo Code', 'callback_data' => 'menu_promo'],
                    ['text' => '👥 Referral System', 'callback_data' => 'menu_referral']
                ],
                [
                    ['text' => '☎️ Help Desk', 'callback_data' => 'menu_support'],
                    ['text' => '🌐 Change Language', 'callback_data' => 'menu_language']
                ]
            ]
        ];
    }

    /**
     * Get Categories Listing Keyboard
     */
    public static function getCategoriesKeyboard(array $categories, string $lang = 'en'): array
    {
        $keyboard = [];

        foreach ($categories as $category) {
            $name = $lang === 'kh' ? $category['name_kh'] : $category['name_en'];
            $keyboard[] = [
                ['text' => "🎮 {$name}", 'callback_data' => "cat:{$category['id']}"]
            ];
        }

        $keyboard[] = [
            ['text' => $lang === 'kh' ? '⬅️ ត្រឡប់ទៅម៉ឺនុយដើម' : '⬅️ Back to Main Menu', 'callback_data' => 'menu_home']
        ];

        return ['inline_keyboard' => $keyboard];
    }

    /**
     * Get Services Listing Keyboard
     */
    public static function getServicesKeyboard(array $services, int $categoryId, string $lang = 'en'): array
    {
        $keyboard = [];

        foreach ($services as $service) {
            $name = $lang === 'kh' ? $service['name_kh'] : $service['name_en'];
            $price = number_format($service['price_usd'], 2);
            $keyboard[] = [
                ['text' => "💎 {$name} - \${$price}", 'callback_data' => "svc:{$service['id']}"]
            ];
        }

        $keyboard[] = [
            ['text' => $lang === 'kh' ? '⬅️ ថយក្រោយ' : '⬅️ Back', 'callback_data' => 'menu_buy'],
            ['text' => $lang === 'kh' ? '🏠 ម៉ឺនុយដើម' : '🏠 Home', 'callback_data' => 'menu_home']
        ];

        return ['inline_keyboard' => $keyboard];
    }

    /**
     * Get Product Details Action Screen Keyboard
     */
    public static function getProductDetailsKeyboard(int $serviceId, string $lang = 'en'): array
    {
        if ($lang === 'kh') {
            return [
                'inline_keyboard' => [
                    [
                        ['text' => '🛒 បន្ថែមទៅកន្ត្រកទំនិញ', 'callback_data' => "cart_add:{$serviceId}"],
                        ['text' => '⚡ ទិញភ្លាមៗ', 'callback_data' => "svc_buy:{$serviceId}"]
                    ],
                    [
                        ['text' => '⬅️ ត្រឡប់ក្រោយ', 'callback_data' => 'menu_buy']
                    ]
                ]
            ];
        }

        return [
            'inline_keyboard' => [
                [
                    ['text' => '🛒 Add to Cart', 'callback_data' => "cart_add:{$serviceId}"],
                    ['text' => '⚡ Buy Now', 'callback_data' => "svc_buy:{$serviceId}"]
                ],
                [
                    ['text' => '⬅️ Back', 'callback_data' => 'menu_buy']
                ]
            ]
        ];
    }

    /**
     * Get Cart View Action Screen Keyboard
     */
    public static function getCartKeyboard(bool $isEmpty = false, string $lang = 'en'): array
    {
        if ($isEmpty) {
            return [
                'inline_keyboard' => [
                    [
                        ['text' => $lang === 'kh' ? '🎮 ទៅទិញឥឡូវនេះ' : '🎮 Go Shopping', 'callback_data' => 'menu_buy']
                    ],
                    [
                        ['text' => $lang === 'kh' ? '🏠 ម៉ឺនុយដើម' : '🏠 Home', 'callback_data' => 'menu_home']
                    ]
                ]
            ];
        }

        if ($lang === 'kh') {
            return [
                'inline_keyboard' => [
                    [
                        ['text' => '💳 ទូទាត់កន្ត្រកទំនិញ', 'callback_data' => 'cart_checkout'],
                        ['text' => '❌ សំអាតកន្ត្រក', 'callback_data' => 'cart_clear']
                    ],
                    [
                        ['text' => '🎮 បន្ថែមទំនិញទៀត', 'callback_data' => 'menu_buy'],
                        ['text' => '🏠 ម៉ឺនុយដើម', 'callback_data' => 'menu_home']
                    ]
                ]
            ];
        }

        return [
            'inline_keyboard' => [
                [
                    ['text' => '💳 Checkout Cart', 'callback_data' => 'cart_checkout'],
                    ['text' => '❌ Clear Cart', 'callback_data' => 'cart_clear']
                ],
                [
                    ['text' => '🎮 Continue Shopping', 'callback_data' => 'menu_buy'],
                    ['text' => '🏠 Home', 'callback_data' => 'menu_home']
                ]
            ]
        ];
    }

    /**
     * Get Buy Order Payment Options Keyboard
     */
    public static function getPaymentMethodsKeyboard(int $serviceId, string $lang = 'en', bool $isCart = false): array
    {
        $callbackSuffix = $isCart ? "cart" : $serviceId;
        
        return [
            'inline_keyboard' => [
                [
                    ['text' => '👛 ទូទាត់តាមកាបូបសមតុល្យ (Wallet)', 'callback_data' => "pay_wallet:{$callbackSuffix}"]
                ],
                [
                    ['text' => '📱 ទូទាត់តាម ABA KHQR ស្វ័យប្រវត្ត', 'callback_data' => "pay_khqr:{$callbackSuffix}"]
                ],
                [
                    ['text' => $lang === 'kh' ? '❌ បោះបង់' : '❌ Cancel Order', 'callback_data' => 'menu_home']
                ]
            ]
        ];
    }

    /**
     * Get Payment Scanning Countdown Screen Keyboard
     */
    public static function getPaymentPendingKeyboard(string $paymentCode, string $lang = 'en'): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => $lang === 'kh' ? '🔄 ពិនិត្យការបង់ប្រាក់ឡើងវិញ' : '🔄 Refresh Payment Status', 'callback_data' => "check_pay:{$paymentCode}"]
                ],
                [
                    ['text' => $lang === 'kh' ? '❌ បោះបង់ការទូទាត់' : '❌ Cancel Payment', 'callback_data' => 'menu_home']
                ]
            ]
        ];
    }

    /**
     * Language Selector Keyboard
     */
    public static function getLanguageSelector(): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '🇰🇭 Khmer (ភាសាខ្មែរ)', 'callback_data' => 'set_lang_kh'],
                    ['text' => '🇬🇧 English (អង់គ្លេស)', 'callback_data' => 'set_lang_en']
                ],
                [
                    ['text' => '⬅️ Back to Home', 'callback_data' => 'menu_home']
                ]
            ]
        ];
    }

    /**
     * Simple Back to Home keyboard
     */
    public static function getBackToHome(string $lang = 'en'): array
    {
        return [
            'inline_keyboard' => [
                [
                    ['text' => $lang === 'kh' ? '🏠 ត្រឡប់ទៅម៉ឺនុយដើម' : '🏠 Back to Main Menu', 'callback_data' => 'menu_home']
                ]
            ]
        ];
    }
}
