<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\HomepageConfig;
use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Central C-Store Distributors: catalogue (categories + products) and the "central-cstore" homepage
 * (site settings, header/footer content and every homepage section), taken from the approved design.
 *
 * Everything the storefront shows comes from these rows, so it can all be changed later from the admin.
 * Images are copied from database/seeders/data/central-cstore into the public disk.
 *
 * Re-runnable: the "central-cstore" homepage is replaced, products/categories are matched by SKU/slug.
 *   php artisan db:seed --class=CentralCStoreSeeder
 */
class CentralCStoreSeeder extends Seeder
{
    public const CLIENT_KEY = 'central-cstore';

    private string $assets;

    public function run(): void
    {
        $this->assets = database_path('seeders/data/central-cstore');

        DB::transaction(function () {
            $categories = $this->seedCategories();
            $products = $this->seedProducts($categories);
            $this->seedHomepage($categories, $products);
        });
    }

    // ─── Catalogue ──────────────────────────────────────────────────────────────

    /** @return array<string, Category> keyed by slug */
    private function seedCategories(): array
    {
        $tree = [
            'pipe-tobacco' => ['name' => 'Pipe Tobacco', 'children' => [
                'pipe-tobacco-cigars' => 'Pipe Tobacco & Cigars',
                'store-supplies' => 'Store Supplies',
                'cleaning-supplies' => 'Cleaning & Supplies',
                'convenience' => 'Convenience',
            ]],
            'beverages' => ['name' => 'Beverages', 'children' => [
                'soda' => 'Soda',
                'bottled-water' => 'Bottled Water',
                'energy-drink' => 'Energy Drink',
                'cold-drinks' => 'Cold Drinks',
            ]],
            'candy-snacks' => ['name' => 'Candy & Snacks', 'children' => [
                'gummy-candy' => 'Gummy Candy',
                'chocolate' => 'Chocolate',
                'potato-chips' => 'Potato Chips',
                'bakery' => 'Bakery',
            ]],
        ];

        // Icons shown in the storefront's All Categories menu (editable per category in the admin).
        $icons = [
            'pipe-tobacco' => 'fa-solid fa-smoking',
            'pipe-tobacco-cigars' => 'fa-solid fa-smoking',
            'store-supplies' => 'fa-solid fa-box-archive',
            'cleaning-supplies' => 'fa-solid fa-spray-can-sparkles',
            'convenience' => 'fa-solid fa-pump-soap',
            'beverages' => 'fa-solid fa-bottle-water',
            'soda' => 'fa-solid fa-wine-bottle',
            'bottled-water' => 'fa-solid fa-droplet',
            'energy-drink' => 'fa-solid fa-bolt',
            'cold-drinks' => 'fa-solid fa-mug-hot',
            'candy-snacks' => 'fa-solid fa-candy-cane',
            'gummy-candy' => 'fa-solid fa-candy-cane',
            'chocolate' => 'fa-solid fa-cookie',
            'potato-chips' => 'fa-solid fa-bowl-food',
            'bakery' => 'fa-solid fa-cookie-bite',
        ];

        $bySlug = [];
        $order = 0;
        foreach ($tree as $slug => $root) {
            $parent = Category::updateOrCreate(['slug' => $slug], ['name' => $root['name'], 'parent_id' => null, 'icon' => $icons[$slug] ?? null, 'sort_order' => $order++, 'is_active' => true]);
            $bySlug[$slug] = $parent;
            $childOrder = 0;
            foreach ($root['children'] as $childSlug => $name) {
                $bySlug[$childSlug] = Category::updateOrCreate(['slug' => $childSlug], ['name' => $name, 'parent_id' => $parent->id, 'icon' => $icons[$childSlug] ?? null, 'sort_order' => $childOrder++, 'is_active' => true]);
            }
        }

        return $bySlug;
    }

    /**
     * @param  array<string, Category>  $categories
     * @return array<string, Product> keyed by SKU
     */
    private function seedProducts(array $categories): array
    {
        // [sku, name, category, sub-category, price, old price (null = not on sale), badge, image]
        $rows = [
            ['CCS-TB-1', 'Hand-Rolled Single Cigar (Display Box of 10)', 'pipe-tobacco', 'pipe-tobacco-cigars', 61.80, 72.00, '-15% OFF', '10_Tobacco_Generic_Cigar.png'],
            ['CCS-TB-2', 'Dairy & Grocery Fresh Essentials Pack (Case of 24)', 'pipe-tobacco', 'store-supplies', 34.50, 42.00, 'Best Seller', '14_Grocery_Dairy_Eggs_Cheese_Assortment.png'],
            ['CCS-TB-3', 'All-Purpose Trigger Spray Cleaner (32 oz Bottle)', 'pipe-tobacco', 'cleaning-supplies', 18.50, 22.00, 'Popular', '12_Convenience_Trigger_Spray_Cleaner.png'],
            ['CCS-TB-4', 'Bounty Paper Towels — 6 Double Rolls (Convenience)', 'pipe-tobacco', 'store-supplies', 21.99, 24.99, 'Popular', '11_Convenience_Paper_Towels_Multipack.png'],
            ['CCS-TB-5', 'Personal Care Lotion Bottle — Blue Cap (Case of 12)', 'pipe-tobacco', 'convenience', 16.49, 19.99, null, '13_Convenience_White_Bottle_Blue_Cap.png'],
            ['CCS-BV-1', 'Classic Cola Soda — 20 oz Bottle (Case of 24)', 'beverages', 'soda', 18.99, 22.00, 'Popular', '01_Beverages_Cola_Soda_Bottle.png'],
            ['CCS-BV-2', 'Purified Bottled Drinking Water (32-Pack Pallet Case)', 'beverages', 'bottled-water', 12.99, 15.00, 'Best Seller', '02_Beverages_Bottled_Water.png'],
            ['CCS-BV-3', 'Red Bull Energy Drink — 6 Pack (Wholesale Multi-Pack)', 'beverages', 'energy-drink', 32.50, 38.00, 'Popular', '03_Beverages_Red_Bull_Energy_Drink_Multipack.png'],
            ['CCS-BV-4', 'Assorted Cold Beverages Variety Pack (Case of 12)', 'beverages', 'cold-drinks', 26.99, 30.00, 'Popular', '04_Beverages_Assorted_Drinks.png'],
            ['CCS-BV-5', 'Red Bull Energy Drink — 24 Can Case Bulk Restock', 'beverages', 'energy-drink', 58.99, 65.00, null, '03_Beverages_Red_Bull_Energy_Drink_Multipack.png'],
            ['CCS-CN-1', 'Assorted Gummy Candy — Bulk Bag (Wholesale Display)', 'candy-snacks', 'gummy-candy', 14.50, 17.00, 'Best Seller', '08_Candy_Assorted_Gummy_Candy_Bag.png'],
            ['CCS-CN-2', 'Classic Milk Chocolate Bar (Counter Display Box of 36)', 'candy-snacks', 'chocolate', 24.99, null, null, '09_Candy_Chocolate_Bar.png'],
            ['CCS-CN-3', 'Ridged Potato Chips — Red Bag (Case of 24)', 'candy-snacks', 'potato-chips', 24.50, 28.00, 'Popular', '05_Snacks_Potato_Chips_Red_Bag.png'],
            ['CCS-CN-4', 'Lay’s Classic Potato Chips (Grab-and-Go Case of 24)', 'candy-snacks', 'potato-chips', 28.75, 32.00, 'Best Seller', '06_Snacks_Lays_Classic_Chips.png'],
            ['CCS-CN-5', 'Chocolate Chip Muffins — 2 Pack (Counter Case of 12)', 'candy-snacks', 'bakery', 15.99, null, 'New', '15_Bakery_Chocolate_Chip_Muffins_Two_Pack.png'],
        ];

        $products = [];
        foreach ($rows as [$sku, $name, $category, $subCategory, $price, $oldPrice, $badge, $image]) {
            $product = Product::updateOrCreate(['sku' => $sku], [
                'name' => $name,
                'category_id' => $categories[$category]->id,
                'sub_category_id' => $categories[$subCategory]->id,
                'type' => 'simple',
                'regular_price' => $oldPrice ?? $price,
                'sale_price' => $oldPrice !== null ? $price : null,
                'badge' => $badge,
                'manage_stock' => true,
                'stock_quantity' => 500,
                'in_stock' => true,
                'is_active' => true,
            ]);

            $this->attachImage($product, "products/{$image}", "products/{$image}", $name);
            $products[$sku] = $product;
        }

        return $products;
    }

    private function attachImage(Product|Category $model, string $source, string $target, string $alt): void
    {
        $this->copyAsset($source, $target);
        $model->media()->delete();
        Media::create([
            'mediable_type' => $model->getMorphClass(),
            'mediable_id' => $model->id,
            'disk' => 'public',
            'path' => $target,
            'url' => '',
            'alt' => $alt,
            'mime_type' => 'image/png',
            'size' => filesize("{$this->assets}/{$source}") ?: null,
            'is_primary' => true,
            'sort_order' => 0,
        ]);
    }

    private function copyAsset(string $source, string $target): string
    {
        Storage::disk('public')->put($target, file_get_contents("{$this->assets}/{$source}"));

        return $target;
    }

    // ─── Homepage ───────────────────────────────────────────────────────────────

    /**
     * @param  array<string, Category>  $categories
     * @param  array<string, Product>  $products
     */
    private function seedHomepage(array $categories, array $products): void
    {
        $key = self::CLIENT_KEY;
        $ids = fn (array $skus) => array_map(fn ($sku) => $products[$sku]->id, $skus);

        $config = HomepageConfig::updateOrCreate(['client_key' => $key], [
            'label' => 'Central C-Store Distributors',
            'is_active' => true,
            'site_logo_path' => $this->copyAsset('images/central-cstore-logo.png', "homepage/{$key}/site/central-cstore-logo.png"),
            'site_settings' => $this->siteSettings($categories),
        ]);

        // Replace this client's sections (items go with them through the foreign key cascade).
        foreach ($config->sections()->pluck('id') as $oldSectionId) {
            Storage::disk('public')->deleteDirectory("homepage/{$key}/{$oldSectionId}");
        }
        $config->sections()->delete();

        $section = function (string $type, string $title, array $settings, array $items = []) use ($config, $key) {
            /** @var HomepageSection $section */
            $section = $config->sections()->create([
                'type' => $type,
                'title' => $title,
                'sort_order' => $config->sections()->count(),
                'is_active' => true,
                'settings' => $settings,
            ]);
            foreach ($items as $index => $item) {
                $file = basename($item['image']);
                $section->items()->create([
                    'kind' => $item['kind'],
                    'title' => $item['title'] ?? null,
                    'alt_text' => $item['alt'] ?? '',
                    'link_url' => $item['link'] ?? null,
                    'category_id' => $item['category_id'] ?? null,
                    'desktop_image_path' => $this->copyAsset($item['image'], "homepage/{$key}/{$section->id}/{$file}"),
                    'sort_order' => $index,
                    'is_active' => true,
                ]);
            }

            return $section;
        };

        // 1. Hero: one large banner with text + two image banners on the right.
        $section('hero', 'Hero Banner Grid', [
            'layout' => 'bento',
            'heading' => 'High-Velocity Tobacco,',
            'heading_highlight' => 'Cold Beverages & Snacks.',
            'subtitle' => 'Direct manufacturer case pricing, guaranteed fresh date codes & scheduled next-day pallet freight delivery for East Coast retailers.',
            'cta_text' => 'Shop Wholesale Catalog',
            'cta_url' => '#row-tobacco',
            'background_color' => '#031424',
        ], [
            ['kind' => 'slide', 'image' => 'media/hero-banner-2-cigar.png', 'alt' => 'Central C-Store Wholesale - High-Velocity Tobacco, Cold Beverages & Snacks'],
            ['kind' => 'content', 'image' => 'images/beverages.png', 'title' => 'Stock the Cooler: Cold Beverages', 'alt' => 'Stock the Cooler: Cold Beverages — Top Brands & Everyday Favorites', 'link' => '#row-beverages'],
            ['kind' => 'content', 'image' => 'images/cigar-samplers.png', 'title' => 'Premium Selection: Curated Cigar Samplers', 'alt' => 'Premium Selection: Curated Handmade Cigar Samplers & Humidors', 'link' => '#row-tobacco'],
        ]);

        // 2. Shop by Categories: product counts are live (category_id); each card opens its category listing.
        $card = fn (string $title, string $image, string $alt, string $category) => [
            'kind' => 'category', 'title' => $title, 'image' => "products/{$image}", 'alt' => $alt, 'link' => '/category/' . $categories[$category]->id, 'category_id' => $categories[$category]->id,
        ];
        $section('category_strip', 'Shop by Categories', [
            'action_text' => 'View All Categories',
            'action_url' => '/shop',
        ], [
            $card('Pipe & Cigars', '10_Tobacco_Generic_Cigar.png', 'Pipe Tobacco & Cigars', 'pipe-tobacco-cigars'),
            $card('Energy Drinks', '03_Beverages_Red_Bull_Energy_Drink_Multipack.png', 'Red Bull & Energy Drinks', 'energy-drink'),
            $card('Cold Sodas', '01_Beverages_Cola_Soda_Bottle.png', 'Cold Bottled Sodas', 'soda'),
            $card('Bottled Iced Tea', '04_Beverages_Assorted_Drinks.png', 'Bottled Iced Teas & Drinks', 'cold-drinks'),
            $card('Bottled Water', '02_Beverages_Bottled_Water.png', 'Purified Bottled Water', 'bottled-water'),
            $card('Gummy Candy', '08_Candy_Assorted_Gummy_Candy_Bag.png', 'Gummy Candy', 'gummy-candy'),
            $card('Chips & Snacks', '06_Snacks_Lays_Classic_Chips.png', 'Chips & Salty Snacks', 'potato-chips'),
            $card('Bakery Treats', '15_Bakery_Chocolate_Chip_Muffins_Two_Pack.png', 'Bakery Treats & Muffins', 'bakery'),
        ]);

        // 3. Service highlights bar.
        $section('feature_list', 'Service Highlights', [
            'layout' => 'bar',
            'features' => [
                ['icon' => 'fa-solid fa-truck-fast', 'title' => 'Fast Next-Day Delivery', 'text' => 'Free delivery on wholesale orders $500+'],
                ['icon' => 'fa-solid fa-percent', 'title' => 'Weekly Case Discounts', 'text' => 'Save up to 20% on multi-case packs'],
                ['icon' => 'fa-solid fa-shield-halved', 'title' => '100% Authentic Stock', 'text' => 'Fresh factory-sealed sleeves & cases'],
                ['icon' => 'fa-solid fa-headset', 'title' => 'Dedicated C-Store Support', 'text' => 'Wholesale specialists Mon–Sat'],
            ],
        ]);

        // 4. Deals of the Week (countdown to the end of the week).
        $section('product_carousel', 'Deals of the Week', [
            'variant' => 'deals',
            'anchor' => 'deals',
            'subtitle' => 'Special weekly wholesale pricing on featured cases',
            'badge_text' => 'Ends in',
            'ends_at' => Carbon::now()->endOfWeek(Carbon::SUNDAY)->toIso8601String(),
            'empty_text' => 'No deals match your search criteria.',
            'source' => 'manual',
            'limit' => 5,
            'product_ids' => $ids(['CCS-TB-1', 'CCS-BV-3', 'CCS-BV-1', 'CCS-BV-2', 'CCS-CN-1']),
        ]);

        // 5. Three promotional banners.
        $section('banner', 'Promotional Banners', ['layout' => 'trio'], [
            ['kind' => 'content', 'image' => 'media/pipe-and-tobacco.png', 'title' => 'Bulk Pipe Tobacco Deals', 'alt' => 'Ohm & Gambler Bulk Pipe Tobacco', 'link' => '#row-tobacco'],
            ['kind' => 'content', 'image' => 'media/cooler-walt-fav.png', 'title' => 'Cooler Favorites Drinks', 'alt' => 'Clearly Canadian & Wawa Cold Brew Favorites', 'link' => '#row-beverages'],
            ['kind' => 'content', 'image' => 'media/grab-and-go.png', 'title' => 'Fresh Grab & Go Snacks', 'alt' => 'Soft Pretzels, Tubs & Gourmet Pastries', 'link' => '#row-candy'],
        ]);

        // 6–8. Product rows.
        $row = fn (string $anchor, string $title, array $tabs, array $skus) => $section('product_carousel', $title, [
            'variant' => 'grid',
            'anchor' => $anchor,
            'tabs' => $tabs,
            'source' => 'manual',
            'limit' => count($skus),
            'product_ids' => $ids($skus),
        ]);
        $row('row-tobacco', 'Tobacco, Store Supplies & Essentials', [
            ['label' => 'All Essentials'], ['label' => 'Tobacco', 'url' => '/category/' . $categories['pipe-tobacco-cigars']->id], ['label' => 'Store Supplies', 'url' => '/category/' . $categories['store-supplies']->id],
        ], ['CCS-TB-1', 'CCS-TB-2', 'CCS-TB-3', 'CCS-TB-4', 'CCS-TB-5']);
        $row('row-beverages', 'Cold Vault Beverages & Iced Teas', [
            ['label' => 'All Beverages'], ['label' => 'Iced Teas', 'url' => '/category/' . $categories['cold-drinks']->id], ['label' => 'Energy Drinks', 'url' => '/category/' . $categories['energy-drink']->id],
        ], ['CCS-BV-1', 'CCS-BV-2', 'CCS-BV-3', 'CCS-BV-4', 'CCS-BV-5']);
        $row('row-candy', 'Candy, Pretzels & Checkout Snacks', [
            ['label' => 'All Snacks'], ['label' => 'Peg Candy', 'url' => '/category/' . $categories['gummy-candy']->id], ['label' => 'Pretzels & Bakery', 'url' => '/category/' . $categories['bakery']->id],
        ], ['CCS-CN-1', 'CCS-CN-2', 'CCS-CN-3', 'CCS-CN-4', 'CCS-CN-5']);
    }

    /**
     * Header, navigation, footer and theme of the storefront.
     * Category links open the category listing page (/category/{id}), like a filtered shop.
     *
     * @param  array<string, Category>  $categories
     */
    private function siteSettings(array $categories): array
    {
        $cat = fn (string $slug) => '/category/' . $categories[$slug]->id;

        return $this->siteSettingsWith($cat, $categories);
    }

    /**
     * @param  callable(string): string  $cat
     * @param  array<string, Category>  $categories
     */
    private function siteSettingsWith(callable $cat, array $categories): array
    {
        return [
            'site_name' => 'Central C-Store Distributors',
            'seo_title' => 'Central C-Store Distributors | Beverages, Tobacco, Candy & Convenience',
            'seo_description' => 'Your trusted convenience store wholesale partner for premium pipe tobacco, cold vault beverages, candy, and daily snacks.',
            'homepage_heading' => 'Central C-Store Distributors',

            'theme' => [
                'navy' => '#0A2240',
                'red' => '#E31837',
                'red_hover' => '#C4122D',
                'bg' => '#F7F8FA',
                'border' => '#EAECEF',
                'text' => '#1E293B',
                'muted' => '#64748B',
            ],

            // Top bar
            'top_links' => [
                ['label' => 'Store Locator', 'url' => '/contact', 'icon' => 'fa-solid fa-location-dot', 'tone' => 'red'],
                ['label' => 'Track Your Order', 'url' => '/orders', 'icon' => 'fa-solid fa-truck-fast', 'tone' => 'navy'],
            ],
            'helpline_label' => 'Need help? Call us:',
            'phone' => '1-800-555-0199',
            'email' => 'orders@centralcstore.com',
            'utility_links' => [
                ['label' => 'About Us', 'url' => '/about'],
                ['label' => 'Wholesale FAQ', 'url' => '/about'],
            ],
            'language_label' => 'English',
            'currency_label' => 'USD ($)',

            // Header
            'search_placeholder' => 'Search for Captain Black, Wawa Iced Tea, Pretzels, Candy...',
            'search_all_label' => 'All Categories',
            'search_button_text' => 'Search',
            'login_text' => 'Sign In',
            'register_text' => 'Register',
            'account_text' => 'My Account',
            'cart_label' => 'Shopping Cart',

            // Navigation bar
            'all_categories_label' => 'All Categories',
            'all_categories' => [
                // The menu lists the live category tree (icons are set on each category); add extra links here.
            ],
            'nav_links' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Deals of the Week', 'url' => '/sale'],
                ['label' => 'Pipe Tobacco', 'url' => $cat('pipe-tobacco')],
                ['label' => 'Cold Beverages', 'url' => $cat('beverages')],
                ['label' => 'Candy & Snacks', 'url' => $cat('candy-snacks')],
                ['label' => 'Contact', 'url' => '/contact'],
            ],
            'nav_groups' => [],
            'nav_promo' => [
                'icon' => 'fa-solid fa-tag',
                'label' => 'Weekly Wholesale Special:',
                'highlight' => 'Free Delivery on Orders $500+',
            ],

            // Footer
            'newsletter_enabled' => true,
            'newsletter_title' => 'Join Our Wholesale Newsletter',
            'newsletter_text' => 'Get weekly flyers and special case discounts delivered straight to your inbox.',
            'newsletter_placeholder' => 'Your email address...',
            'newsletter_button_text' => 'Subscribe',
            'newsletter_success' => 'Subscribed to weekly wholesale offers!',
            'footer_about' => 'Your trusted convenience store wholesale partner for premium pipe tobacco, cold vault beverages, candy, and daily snacks.',
            'footer_columns' => [
                ['title' => 'Categories', 'links' => [
                    ['label' => 'Pipe Tobacco & Cigars', 'url' => $cat('pipe-tobacco-cigars')],
                    ['label' => 'Store Supplies', 'url' => $cat('store-supplies')],
                    ['label' => 'Cold Beverages', 'url' => $cat('beverages')],
                    ['label' => 'Energy Drinks', 'url' => $cat('energy-drink')],
                    ['label' => 'Candy & Snacks', 'url' => $cat('candy-snacks')],
                ]],
                ['title' => 'Customer Care', 'links' => [
                    ['label' => 'Weekly Deals', 'url' => '/sale'],
                    ['label' => 'Shipping & Delivery', 'url' => '/terms-and-conditions'],
                    ['label' => 'Wholesale Account', 'url' => '/register'],
                    ['label' => 'Return Policy', 'url' => '/terms-and-conditions'],
                    ['label' => 'Contact Support', 'url' => '/contact'],
                ]],
            ],
            'business_hours_title' => 'Store Hours',
            'business_hours' => [
                'Mon – Fri: 6:00 AM – 8:00 PM',
                'Saturday: 7:00 AM – 5:00 PM',
                'Sunday: Closed',
            ],
            'footer_copyright' => '© 2025 Central C-Store Distributors. All rights reserved.',
            'payment_labels' => ['Visa', 'Mastercard', 'Amex', 'Net-30 Terms'],

            // Small interface texts
            'labels' => [
                'view_all_products' => 'View All Products',
                'phone' => 'Phone:',
                'email' => 'Email:',
                'products_suffix' => 'Products',
                'add_to_cart' => 'Add',
                'added_to_cart' => 'Added {name} to cart',
                'cart_title' => 'Shopping Cart',
                'cart_subtotal' => 'Subtotal:',
                'cart_checkout' => 'Proceed to Checkout',
                'cart_empty' => 'Your cart is empty.',
            ],
        ];
    }
}
