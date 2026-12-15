<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Services\CatalogCacheService;
use Illuminate\Database\Seeder;

class DigitalCatalogExpansionSeeder extends Seeder
{
    /**
     * Definisi katalog produk digital tervalidasi (MTG-09) — idempoten & bebas redundansi.
     *
     * @return list<array{
     *     category_name: string,
     *     description: string,
     *     products: list<array{
     *         product_name: string,
     *         description: string,
     *         variants: list<string>
     *     }>
     * }>
     */
    public static function catalogDefinition(): array
    {
        return [
            [
                'category_name' => 'Game Accounts',
                'description' => 'Akun game digital lintas platform yang diperjualbelikan dengan perlindungan rekening bersama.',
                'products' => [
                    [
                        'product_name' => 'Mobile Legends — Account',
                        'description' => 'Akun Mobile Legends berbagai tier, koleksi skin, dan emblem.',
                        'variants' => ['Starter / Smurf Account', 'Epic — Legend Account', 'Mythic / Collector Account'],
                    ],
                    [
                        'product_name' => 'Valorant — Account',
                        'description' => 'Akun Valorant siap ranked maupun koleksi bundle skin.',
                        'variants' => ['Ranked Ready Account', 'Skin Bundle Account', 'High Elo Account'],
                    ],
                    [
                        'product_name' => 'Genshin Impact — Account',
                        'description' => 'Akun Genshin Impact starter hingga end-game AR tinggi.',
                        'variants' => ['Starter 5-Star Account', 'Mid-Game AR 45+ Account', 'End-Game AR 55+ Account'],
                    ],
                    [
                        'product_name' => 'Roblox — Account',
                        'description' => 'Akun Roblox dengan item avatar, limiteds, atau progres game.',
                        'variants' => ['Avatar & Limiteds Account', 'Game-Specific Progress Account'],
                    ],
                    [
                        'product_name' => 'Free Fire — Account',
                        'description' => 'Akun Free Fire dengan koleksi bundle maupun vault langka.',
                        'variants' => ['Standard Bundle Account', 'Old / Rare Vault Account'],
                    ],
                ],
            ],
            [
                'category_name' => 'Digital Creative Services',
                'description' => 'Jasa kreatif dan teknis digital murni yang diserahkan secara daring melalui sistem transaksi.',
                'products' => [
                    [
                        'product_name' => 'Graphic Design & Branding',
                        'description' => 'Pembuatan logo, banner, thumbnail, dan materi visual digital.',
                        'variants' => ['Logo & Brand Identity', 'Banner & Thumbnail Pack', 'Poster / Feed Design'],
                    ],
                    [
                        'product_name' => 'Video Editing & Motion',
                        'description' => 'Layanan penyuntingan video pendek, panjang, dan animasi grafis.',
                        'variants' => ['Short-Form Video (Reels / TikTok)', 'Long-Form YouTube Editing', 'Intro / Outro Motion Graphic'],
                    ],
                    [
                        'product_name' => 'Web & Bot Development',
                        'description' => 'Pengembangan halaman web, bot komunitas, dan optimasi teknis.',
                        'variants' => ['Landing Page Custom', 'Discord / Telegram Bot Setup', 'Bug Fixing & Optimization'],
                    ],
                ],
            ],
            [
                'category_name' => 'Game Currency',
                'description' => 'Mata uang dalam game untuk top-up legal dan cepat.',
                'products' => [
                    [
                        'product_name' => 'Valorant — Valorant Points',
                        'description' => 'Top-up Valorant Points (VP) resmi untuk region Indonesia/APAC.',
                        'variants' => ['475 VP', '1.000 VP', '2.050 VP', '3.650 VP', '5.350 VP'],
                    ],
                    [
                        'product_name' => 'PUBG Mobile — UC',
                        'description' => 'Top-up Unknown Cash (UC) PUBG Mobile.',
                        'variants' => ['60 UC', '325 UC', '660 UC', '1.800 UC'],
                    ],
                    [
                        'product_name' => 'Roblox — Robux',
                        'description' => 'Pengisian Robux untuk kebutuhan avatar dan gamepass Roblox.',
                        'variants' => ['400 Robux', '800 Robux', '1.700 Robux', '4.500 Robux'],
                    ],
                    [
                        'product_name' => 'Honkai: Star Rail — Oneiric Shard',
                        'description' => 'Top-up Oneiric Shard Honkai: Star Rail.',
                        'variants' => ['60 Shards', '300 + 30 Shards', '980 + 110 Shards'],
                    ],
                ],
            ],
            [
                'category_name' => 'Game Items',
                'description' => 'Item, skin, pet, dan perlengkapan dalam game.',
                'products' => [
                    [
                        'product_name' => 'CS2 / Steam — Skins',
                        'description' => 'Skin senjata dan item Steam Trade untuk Counter-Strike 2.',
                        'variants' => ['Field-Tested Skin', 'Minimal Wear Skin', 'Factory New / Knife Skin'],
                    ],
                    [
                        'product_name' => 'Mobile Legends — Gift Skin',
                        'description' => 'Layanan gift skin Mobile Legends legal via in-game.',
                        'variants' => ['Normal / Elite Skin', 'Special / Epic Skin', 'Collector / Limited Skin'],
                    ],
                    [
                        'product_name' => 'Dota 2 — Items & Arcana',
                        'description' => 'Item Immortal, bundle set, dan Arcana Dota 2.',
                        'variants' => ['Immortal Item', 'Arcana Bundle'],
                    ],
                ],
            ],
            [
                'category_name' => 'Game Pass & Membership',
                'description' => 'Langganan musiman, battlepass, dan keanggotaan in-game.',
                'products' => [
                    [
                        'product_name' => 'Genshin Impact — Welkin Moon',
                        'description' => 'Langganan Blessing of the Welkin Moon Genshin Impact.',
                        'variants' => ['Blessing of the Welkin Moon (30 Days)', '2x Welkin Moon (60 Days)'],
                    ],
                    [
                        'product_name' => 'Honkai: Star Rail — Supply Pass',
                        'description' => 'Langganan Express Supply Pass Honkai: Star Rail.',
                        'variants' => ['Express Supply Pass (30 Days)'],
                    ],
                ],
            ],
            [
                'category_name' => 'Gift Card & Voucher',
                'description' => 'Kode voucher dan gift card digital lintas ekosistem.',
                'products' => [
                    [
                        'product_name' => 'Apple Gift Card',
                        'description' => 'Voucher App Store & Apple Services resmi.',
                        'variants' => ['Rp50.000', 'Rp100.000', 'Rp250.000', 'Rp500.000'],
                    ],
                    [
                        'product_name' => 'PlayStation Store Gift Card',
                        'description' => 'Voucher saldo PlayStation Store (PSN).',
                        'variants' => ['Rp100.000', 'Rp250.000', 'Rp500.000'],
                    ],
                    [
                        'product_name' => 'Nintendo eShop Card',
                        'description' => 'Gift card saldo Nintendo eShop digital.',
                        'variants' => ['USD 10', 'USD 20', 'USD 50'],
                    ],
                ],
            ],
            [
                'category_name' => 'Software License',
                'description' => 'Lisensi perangkat lunak legal untuk produktivitas, keamanan, dan pengembangan.',
                'products' => [
                    [
                        'product_name' => 'Antivirus & Security License',
                        'description' => 'Lisensi software keamanan perangkat dan antivirus resmi.',
                        'variants' => ['1 Device — 1 Year', '3 Devices — 1 Year'],
                    ],
                    [
                        'product_name' => 'Creative & Design Software',
                        'description' => 'Lisensi aplikasi desain grafis, foto, dan penyuntingan.',
                        'variants' => ['Individual — 1 Month', 'Individual — 1 Year'],
                    ],
                    [
                        'product_name' => 'Developer Tools & IDE',
                        'description' => 'Lisensi alat pengembangan perangkat lunak dan IDE profesional.',
                        'variants' => ['Personal — 1 Year', 'Team — 1 Year'],
                    ],
                ],
            ],
            [
                'category_name' => 'Digital Subscription',
                'description' => 'Langganan layanan digital untuk hiburan, cloud, komunikasi, dan AI.',
                'products' => [
                    [
                        'product_name' => 'Entertainment & Streaming',
                        'description' => 'Langganan platform streaming musik dan video digital.',
                        'variants' => ['Music Streaming — 1 Month', 'Video Streaming — 1 Month', 'Video Streaming — 1 Year'],
                    ],
                    [
                        'product_name' => 'Cloud Storage Subscription',
                        'description' => 'Paket kapasitas penyimpanan cloud pribadi dan tim.',
                        'variants' => ['100 GB — 1 Year', '200 GB — 1 Year', '2 TB — 1 Year'],
                    ],
                    [
                        'product_name' => 'AI Tools Subscription',
                        'description' => 'Langganan asisten AI generatif untuk produktivitas dan riset.',
                        'variants' => ['Pro Plan — 1 Month', 'Pro Plan — 1 Year'],
                    ],
                    [
                        'product_name' => 'Discord Nitro',
                        'description' => 'Langganan Discord Nitro untuk personalisasi dan boost server.',
                        'variants' => ['Nitro Basic — 1 Month', 'Nitro Full — 1 Month', 'Nitro Full — 1 Year'],
                    ],
                ],
            ],
            [
                'category_name' => 'Digital Assets',
                'description' => 'Aset digital siap pakai seperti template, e-book, source code, dan media.',
                'products' => [
                    [
                        'product_name' => 'E-Books & Digital Guides',
                        'description' => 'Buku elektronik, modul pembelajaran, dan panduan praktis PDF.',
                        'variants' => ['PDF Guide / Playbook', 'Complete E-Book Bundle'],
                    ],
                    [
                        'product_name' => 'Source Code & Starter Kits',
                        'description' => 'Template kode aplikasi web, mobile, dan skrip otomasi siap pakai.',
                        'variants' => ['Web App Starter Kit', 'Mobile App Starter Kit', 'Automation Script Pack'],
                    ],
                    [
                        'product_name' => '3D Models & Audio Assets',
                        'description' => 'Paket model 3D, tekstur, efek suara, dan musik bebas royalti.',
                        'variants' => ['3D Asset Pack', 'Royalty-Free Audio & SFX Pack'],
                    ],
                ],
            ],
            [
                'category_name' => 'Game Services',
                'description' => 'Layanan pendampingan, coaching, dan bantuan progres permainan.',
                'products' => [
                    [
                        'product_name' => 'Rank Boosting & Push Rank',
                        'description' => 'Layanan bantuan pencapaian peringkat kompetitif secara aman.',
                        'variants' => ['Per Tier / Division', 'Placement Matches', 'Seasonal Target Package'],
                    ],
                    [
                        'product_name' => 'In-Game Quest & Event Assistance',
                        'description' => 'Bantuan penyelesaian misi harian, mingguan, dan event terbatas.',
                        'variants' => ['Daily / Weekly Maintenance', 'Event Completion Package'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::catalogDefinition() as $categoryData) {
            $category = ProductCategory::firstOrCreate(
                ['category_name' => $categoryData['category_name']],
                [
                    'description' => $categoryData['description'],
                    'is_active' => true,
                ]
            );

            foreach ($categoryData['products'] as $productData) {
                $product = Product::firstOrCreate(
                    [
                        'category_id' => $category->category_id,
                        'product_name' => $productData['product_name'],
                    ],
                    [
                        'description' => $productData['description'],
                        'is_active' => true,
                    ]
                );

                foreach ($productData['variants'] as $variantName) {
                    ProductVariant::firstOrCreate(
                        [
                            'product_id' => $product->product_id,
                            'variant_name' => $variantName,
                        ],
                        [
                            'is_active' => true,
                        ]
                    );
                }
            }
        }

        app(CatalogCacheService::class)->forgetCatalog();
    }
}
