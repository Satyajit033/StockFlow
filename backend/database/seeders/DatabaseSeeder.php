<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Create Core Users for each role ────────────────────────────────
        $admin = User::firstOrCreate(['email' => 'admin@stockflow.com'], [
            'name'      => 'System Administrator',
            'password'  => Hash::make('password123'),
            'role'      => 'admin',
            'phone'     => '+8801700000001',
            'is_active' => true,
        ]);

        $staff = User::firstOrCreate(['email' => 'staff@stockflow.com'], [
            'name'      => 'Operational Staff',
            'password'  => Hash::make('password123'),
            'role'      => 'staff',
            'phone'     => '+8801700000002',
            'is_active' => true,
        ]);

        $customer = User::firstOrCreate(['email' => 'customer@stockflow.com'], [
            'name'      => 'Rahim Ahmed',
            'password'  => Hash::make('password123'),
            'role'      => 'customer',
            'phone'     => '+8801700000003',
            'is_active' => true,
        ]);

        // ── 2. Create Default System Settings ─────────────────────────────────
        $settings = [
            'business_name'           => 'StockFlow eCommerce',
            'currency'                => 'BDT',
            'currency_symbol'         => '৳',
            'default_stock_threshold' => '10',
            'order_prefix'            => 'ORD-',
        ];
        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        // ── 3. Create Categories ──────────────────────────────────────────────
        $categoriesData = [
            [
                'name'        => 'Electronics & Gadgets',
                'slug'        => 'electronics-gadgets',
                'description' => 'Latest gadgets, smartphones, laptops and accessories.',
            ],
            [
                'name'        => 'Fashion & Apparel',
                'slug'        => 'fashion-apparel',
                'description' => 'Trendy clothing, footwear, and accessories.',
            ],
            [
                'name'        => 'Home & Living',
                'slug'        => 'home-living',
                'description' => 'Home decor, furniture, and kitchen appliances.',
            ],
            [
                'name'        => 'Sports & Outdoor',
                'slug'        => 'sports-outdoor',
                'description' => 'Fitness gear, sportswear, and camping equipment.',
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cData) {
            $categories[$cData['slug']] = Category::firstOrCreate(['slug' => $cData['slug']], $cData);
        }

        // ── 4. Create Products & Initial Inventory ────────────────────────────
        $inventoryService = app(InventoryService::class);

        $productsData = [
            [
                'category_id'         => $categories['electronics-gadgets']->id,
                'name'                => 'Wireless Noise-Canceling Headphones',
                'sku'                 => 'ELEC-WNC-001',
                'description'         => 'Premium over-ear Bluetooth headphones with active noise cancellation.',
                'selling_price'       => 4500.00,
                'cost_price'          => 2800.00,
                'low_stock_threshold' => 5,
                'initial_stock'       => 25,
            ],
            [
                'category_id'         => $categories['electronics-gadgets']->id,
                'name'                => 'Smart Fitness Watch Series 5',
                'sku'                 => 'ELEC-SFW-002',
                'description'         => 'Heart rate monitoring, SPO2 sensor, 14-day battery life, waterproof.',
                'selling_price'       => 3200.00,
                'cost_price'          => 1900.00,
                'low_stock_threshold' => 10,
                'initial_stock'       => 8, // Low stock demo!
            ],
            [
                'category_id'         => $categories['electronics-gadgets']->id,
                'name'                => 'Ergonomic Mechanical Keyboard',
                'sku'                 => 'ELEC-EMK-003',
                'description'         => 'RGB backlit hot-swappable mechanical gaming keyboard with wrist rest.',
                'selling_price'       => 2800.00,
                'cost_price'          => 1600.00,
                'low_stock_threshold' => 5,
                'initial_stock'       => 0, // Out of stock demo!
            ],
            [
                'category_id'         => $categories['fashion-apparel']->id,
                'name'                => 'Men Premium Cotton Polo Shirt',
                'sku'                 => 'FASH-MPP-001',
                'description'         => '100% breathable organic cotton polo shirt available in multiple colors.',
                'selling_price'       => 1250.00,
                'cost_price'          => 650.00,
                'low_stock_threshold' => 15,
                'initial_stock'       => 50,
            ],
            [
                'category_id'         => $categories['home-living']->id,
                'name'                => 'Air Purifier HEPA Filter H13',
                'sku'                 => 'HOME-APH-001',
                'description'         => '3-stage filtration system capturing 99.97% of airborne particles.',
                'selling_price'       => 8900.00,
                'cost_price'          => 5400.00,
                'low_stock_threshold' => 5,
                'initial_stock'       => 12,
            ],
        ];

        foreach ($productsData as $pData) {
            $initialStock = $pData['initial_stock'];
            unset($pData['initial_stock']);

            $product = Product::firstOrCreate(['sku' => $pData['sku']], $pData);

            // Seed initial stock if inventory not created yet
            if (!$product->inventory) {
                if ($initialStock > 0) {
                    $inventoryService->stockIn(
                        $product,
                        $initialStock,
                        'SEED_STOCK',
                        'Initial database seed stock',
                        $admin->id
                    );
                } else {
                    // Create 0 quantity inventory
                    $product->inventory()->create(['quantity' => 0, 'reserved_quantity' => 0]);
                }
            }
        }

        // ── 5. Create Default Discounts ───────────────────────────────────────
        Discount::firstOrCreate(['code' => 'WELCOME10'], [
            'name'             => 'Welcome 10% Discount',
            'type'             => 'percentage',
            'value'            => 10.00,
            'min_order_amount' => 1000.00,
            'max_discount'     => 500.00,
            'starts_at'        => now()->subDays(30),
            'expires_at'       => now()->addDays(90),
            'usage_limit'      => 500,
            'used_count'       => 0,
            'is_active'        => true,
        ]);

        Discount::firstOrCreate(['code' => 'FLAT500'], [
            'name'             => 'Flat ৳500 Off',
            'type'             => 'fixed_amount',
            'value'            => 500.00,
            'min_order_amount' => 3000.00,
            'starts_at'        => now()->subDays(10),
            'expires_at'       => now()->addDays(30),
            'usage_limit'      => 100,
            'used_count'       => 0,
            'is_active'        => true,
        ]);
    }
}
