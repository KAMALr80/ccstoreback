<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use GdImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Demo catalog for testing: 1,500 storefront products spread over every sub-category and 21 brands, each with
 * its own generated product image (the category photo on a white card with the brand and pack size).
 * Around 4% of them are grouped products with 3 variants each, so grouped pages can be tested too.
 *
 * Needs the categories from CentralCStoreSeeder. Safe to run again: rows are matched on SKU (all start "DM-").
 *   php artisan db:seed --class=DemoCatalogSeeder
 */
class DemoCatalogSeeder extends Seeder
{
    private const TOTAL = 1500;
    private const SKU_PREFIX = 'DM-';
    private const IMAGE_DIR = 'products/demo';

    private string $assets;
    private ?string $font = null;

    /** @var array<string, GdImage> */
    private array $photos = [];

    /** Brands by parent category slug: [name, hex colour]. Invented names, not real companies. */
    private const BRANDS = [
        'pipe-tobacco' => [
            ['Harbor Leaf', '#7C2D12'], ['Old Mill Tobacco Co.', '#78350F'], ['Briarwood', '#3F6212'],
            ['CleanPro Supply', '#0369A1'], ['Everfresh Home', '#047857'], ['Northpoint Essentials', '#1E3A8A'], ['PureCare', '#0E7490'],
        ],
        'beverages' => [
            ['Summit Springs', '#0284C7'], ['Volt Energy', '#1D4ED8'], ['Fizzline', '#DC2626'],
            ['Crystal Peak', '#0891B2'], ['Sunbrook', '#EA580C'], ['Arctic Rush', '#2563EB'], ['Citrus Bay', '#CA8A04'],
        ],
        'candy-snacks' => [
            ['Sweet Harbor', '#DB2777'], ['Cocoa Lane', '#7C2D12'], ['Crunch Co.', '#B91C1C'],
            ['Goldleaf Crisps', '#D97706'], ['Gummy Grove', '#9333EA'], ["Baker's Corner", '#A16207'], ['Fieldstone Snacks', '#15803D'],
        ],
    ];

    /**
     * Per sub-category: code, source photos, product types, variants, unit sizes, packs, price range.
     */
    private const SUBS = [
        'pipe-tobacco-cigars' => ['CG', ['10_Tobacco_Generic_Cigar.png'], ['Hand-Rolled Cigar', 'Cigarillo', 'Pipe Tobacco Pouch', 'Little Cigar', 'Premium Robusto'], ['Natural', 'Sweet Aromatic', 'Cherry', 'Vanilla', 'Wine Tipped', 'Black Cavendish', 'Honey Bourbon', 'Maduro', 'Connecticut Shade', 'Classic Blend'], ['Single', '1.5 oz', '5 Pack', '12 oz Tub', '2 Pack'], ['Display Box of 10', 'Box of 20', 'Case of 30', 'Carton of 50'], [12, 95]],
        'store-supplies' => ['SS', ['11_Convenience_Paper_Towels_Multipack.png', '14_Grocery_Dairy_Eggs_Cheese_Assortment.png'], ['Paper Towels', 'Bath Tissue', 'Napkins', 'Deli Wrap', 'Grocery Bags', 'Fresh Essentials Pack', 'Coffee Cups'], ['Select-A-Size', 'Ultra Strong', 'Everyday', 'Recycled', 'Premium', 'Heavy Duty', 'Compact'], ['6 Rolls', '12 Rolls', '500 ct', '1000 ct', '16 oz', '24 ct'], ['Case of 4', 'Case of 6', 'Case of 12', 'Pallet Case'], [9, 70]],
        'cleaning-supplies' => ['CL', ['12_Convenience_Trigger_Spray_Cleaner.png'], ['All-Purpose Cleaner', 'Glass Cleaner', 'Degreaser', 'Disinfectant Spray', 'Floor Cleaner', 'Bathroom Cleaner'], ['Lemon', 'Fresh Scent', 'Unscented', 'Lavender', 'Pine', 'Ocean Breeze', 'Citrus'], ['16 oz', '32 oz', '1 Gallon', '24 oz'], ['Case of 6', 'Case of 8', 'Case of 12'], [8, 55]],
        'convenience' => ['CV', ['13_Convenience_White_Bottle_Blue_Cap.png'], ['Hand Lotion', 'Body Wash', 'Shampoo', 'Hand Sanitizer', 'Liquid Soap', 'Mouthwash'], ['Original', 'Aloe', 'Sensitive', 'Cocoa Butter', 'Fresh Mint', 'Coconut', 'Oatmeal'], ['3 oz', '8 oz', '12 oz', '16 oz'], ['Case of 6', 'Case of 12', 'Case of 24'], [10, 48]],
        'soda' => ['SD', ['01_Beverages_Cola_Soda_Bottle.png'], ['Cola', 'Lemon-Lime Soda', 'Root Beer', 'Orange Soda', 'Ginger Ale', 'Cream Soda', 'Grape Soda'], ['Classic', 'Zero Sugar', 'Diet', 'Cherry', 'Vanilla', 'Caffeine Free'], ['12 oz Can', '20 oz Bottle', '2 L Bottle', '16.9 oz Bottle'], ['Case of 12', 'Case of 24', 'Case of 8'], [9, 32]],
        'bottled-water' => ['WT', ['02_Beverages_Bottled_Water.png'], ['Purified Water', 'Spring Water', 'Sparkling Water', 'Alkaline Water', 'Flavored Water'], ['Natural', 'Lemon', 'Lime', 'Berry', 'Electrolyte', 'Mineral'], ['16.9 oz', '1 L', '20 oz', '500 mL'], ['24-Pack', '32-Pack', '35-Pack', 'Case of 12'], [6, 24]],
        'energy-drink' => ['EN', ['03_Beverages_Red_Bull_Energy_Drink_Multipack.png'], ['Energy Drink', 'Energy Shot', 'Sugar-Free Energy', 'Sports Energy', 'Hydration Boost'], ['Original', 'Tropical', 'Berry Blast', 'Mango', 'Watermelon', 'Citrus Rush', 'Blue Razz'], ['8.4 oz Can', '12 oz Can', '16 oz Can', '2 oz Shot'], ['4 Pack', '6 Pack', 'Case of 12', 'Case of 24'], [14, 68]],
        'cold-drinks' => ['CD', ['04_Beverages_Assorted_Drinks.png'], ['Iced Tea', 'Lemonade', 'Juice Drink', 'Cold Brew Coffee', 'Sports Drink', 'Variety Pack'], ['Peach', 'Sweet', 'Unsweetened', 'Strawberry', 'Fruit Punch', 'Mocha', 'Assorted'], ['16 oz', '18.5 oz', '11 oz', '20 oz'], ['Case of 12', 'Case of 15', 'Case of 24'], [11, 42]],
        'gummy-candy' => ['GM', ['08_Candy_Assorted_Gummy_Candy_Bag.png'], ['Gummy Bears', 'Sour Worms', 'Fruit Chews', 'Gummy Rings', 'Jelly Beans', 'Sour Belts'], ['Assorted', 'Sour', 'Tropical', 'Wild Berry', 'Peach', 'Cola', 'Watermelon'], ['3.5 oz Bag', '5 oz Peg Bag', '2 lb Bulk Bag', '1.8 oz'], ['Display of 12', 'Display of 24', 'Case of 6'], [8, 46]],
        'chocolate' => ['CH', ['09_Candy_Chocolate_Bar.png'], ['Milk Chocolate Bar', 'Dark Chocolate Bar', 'Peanut Butter Cups', 'Caramel Bar', 'Wafer Bar', 'Almond Bar'], ['Classic', 'Sea Salt', '70% Cacao', 'King Size', 'Crispy', 'Hazelnut'], ['1.5 oz', '2.6 oz', '3.5 oz', 'King Size 3 oz'], ['Counter Box of 24', 'Box of 36', 'Display of 18'], [15, 62]],
        'potato-chips' => ['PC', ['05_Snacks_Potato_Chips_Red_Bag.png', '06_Snacks_Lays_Classic_Chips.png'], ['Potato Chips', 'Kettle Chips', 'Ridged Chips', 'Tortilla Chips', 'Cheese Puffs', 'Pretzels'], ['Classic', 'Sour Cream & Onion', 'BBQ', 'Salt & Vinegar', 'Jalapeño', 'Cheddar', 'Sea Salt'], ['1 oz', '2.5 oz', '7.75 oz', '1.5 oz'], ['Case of 24', 'Case of 50', 'Case of 12'], [12, 45]],
        'bakery' => ['BK', ['15_Bakery_Chocolate_Chip_Muffins_Two_Pack.png'], ['Muffins', 'Honey Bun', 'Cinnamon Roll', 'Donut Sticks', 'Brownie', 'Cookies'], ['Chocolate Chip', 'Blueberry', 'Glazed', 'Banana Nut', 'Double Chocolate', 'Oatmeal Raisin'], ['2 Pack', '4 oz', '3 oz', '6 Pack'], ['Counter Case of 12', 'Case of 6', 'Display of 8'], [10, 40]],
    ];

    public function run(): void
    {
        $this->assets = database_path('seeders/data/central-cstore/products');
        $this->font = collect([
            resource_path('fonts/demo-bold.ttf'),
            'C:/Windows/Fonts/arialbd.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/Library/Fonts/Arial Bold.ttf',
        ])->first(fn ($path) => is_file($path));

        mt_srand(20261214);

        $categories = Category::whereIn('slug', [...array_keys(self::BRANDS), ...array_keys(self::SUBS)])->get()->keyBy('slug');
        foreach ([...array_keys(self::BRANDS), ...array_keys(self::SUBS)] as $slug) {
            if (!$categories->has($slug)) {
                throw new RuntimeException("Category '{$slug}' is missing: run CentralCStoreSeeder first.");
            }
        }

        $brands = $this->seedBrands();

        $subs = array_keys(self::SUBS);
        $perSub = intdiv(self::TOTAL, count($subs));
        $extra = self::TOTAL % count($subs);
        $made = 0;

        foreach ($subs as $i => $subSlug) {
            $sub = $categories[$subSlug];
            $parentSlug = $categories->firstWhere('id', $sub->parent_id)->slug;
            $count = $perSub + ($i < $extra ? 1 : 0);

            DB::transaction(function () use ($subSlug, $sub, $parentSlug, $count, $brands, &$made) {
                foreach ($this->namesFor($subSlug, $parentSlug, $count) as $n => $row) {
                    $this->seedProduct($row, $n + 1, $subSlug, $sub, $brands[$row['brand']]);
                    $made++;
                }
            });
            $this->command?->info("  {$subSlug}: {$count} products (total {$made})");
        }

        foreach ($this->photos as $photo) {
            imagedestroy($photo);
        }
    }

    /** @return array<string, Brand> */
    private function seedBrands(): array
    {
        $brands = [];
        foreach (self::BRANDS as $group) {
            foreach ($group as [$name, $color]) {
                $brand = Brand::updateOrCreate(['name' => $name], [
                    'description' => "{$name} — wholesale lines for convenience stores, stocked by the case.",
                    'is_active' => true,
                ]);
                $path = 'brands/demo/' . $brand->slug . '.webp';
                if (!Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->put($path, $this->brandLogo($name, $color));
                }
                $this->attachMedia($brand, $path, "{$name} logo", 300);
                $brands[$name] = ['model' => $brand, 'color' => $color];
            }
        }

        return $brands;
    }

    /**
     * Unique product rows for one sub-category: brand × variant × type × size, picked in a fixed random order.
     *
     * @return list<array{brand: string, name: string, type: string, variant: string, size: string, pack: string}>
     */
    private function namesFor(string $subSlug, string $parentSlug, int $count): array
    {
        [, , $types, $variants, $sizes, $packs] = self::SUBS[$subSlug];
        $brandNames = array_column(self::BRANDS[$parentSlug], 0);

        $combos = [];
        foreach ($brandNames as $brand) {
            foreach ($types as $type) {
                foreach ($variants as $variant) {
                    foreach ($sizes as $size) {
                        $combos[] = [$brand, $type, $variant, $size];
                    }
                }
            }
        }
        // Fisher–Yates with the seeded generator, so every run gives the same catalog.
        for ($i = count($combos) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$combos[$i], $combos[$j]] = [$combos[$j], $combos[$i]];
        }

        return array_map(function ($combo) use ($packs) {
            [$brand, $type, $variant, $size] = $combo;
            $pack = $packs[mt_rand(0, count($packs) - 1)];

            return [
                'brand' => $brand,
                'type' => $type,
                'variant' => $variant,
                'size' => $size,
                'pack' => $pack,
                'name' => "{$brand} {$variant} {$type} — {$size} ({$pack})",
            ];
        }, array_slice($combos, 0, $count));
    }

    /** @param array{model: Brand, color: string} $brand */
    private function seedProduct(array $row, int $n, string $subSlug, Category $sub, array $brand): void
    {
        [$code, $photos, , , , , [$min, $max]] = self::SUBS[$subSlug];
        $sku = sprintf('%s%s-%04d', self::SKU_PREFIX, $code, $n);

        $price = round(mt_rand($min * 100, $max * 100) / 100, 2);
        $onSale = mt_rand(1, 100) <= 35;
        $regular = $onSale ? round($price * (1 + mt_rand(8, 30) / 100), 2) : $price;
        $roll = mt_rand(1, 100);
        $stock = $roll <= 5 ? 0 : ($roll <= 15 ? mt_rand(1, 9) : mt_rand(20, 900));
        $badge = match (true) {
            $onSale && mt_rand(1, 3) === 1 => '-' . (int) round((1 - $price / $regular) * 100) . '% OFF',
            default => [null, null, null, null, 'New', 'Popular', 'Best Seller', 'Hot'][mt_rand(0, 7)],
        };
        $grouped = $n % 25 === 0;

        $attributes = [
            'Brand' => $row['brand'],
            'Flavor / Variant' => $row['variant'],
            'Unit size' => $row['size'],
            'Pack' => $row['pack'],
            'Units per case' => (string) ([6, 8, 10, 12, 18, 24, 30, 36, 50][mt_rand(0, 8)]),
            'Shelf life' => ['6 months', '9 months', '12 months', '18 months', '24 months'][mt_rand(0, 4)],
        ];

        $product = Product::updateOrCreate(['sku' => $sku], [
            'name' => $row['name'],
            'category_id' => $sub->parent_id,
            'sub_category_id' => $sub->id,
            'brand_id' => $brand['model']->id,
            'parent_id' => null,
            'type' => $grouped ? 'grouped' : 'simple',
            'short_description' => "{$row['variant']} {$row['type']} from {$row['brand']}, {$row['size']} — sold as {$row['pack']}.",
            'description' => "{$row['brand']} {$row['type']} in {$row['variant']}. Each unit is {$row['size']}, packed {$row['pack']} for wholesale restocking. "
                . 'Fast-moving line for convenience stores, gas stations and grocery counters. Demo product for testing.',
            'regular_price' => $regular,
            'sale_price' => $onSale ? $price : null,
            'badge' => $badge,
            'manage_stock' => true,
            'stock_quantity' => $stock,
            'in_stock' => $stock > 0,
            'is_active' => true,
            'attributes' => $attributes,
        ]);

        $photo = $photos[$n % count($photos)];
        $this->attachMedia($product, $this->productImage($sku, $photo, $brand['color'], $row['brand'], $row['size']), $row['name'], 600);

        if ($grouped) {
            $this->seedVariants($product, $row, $sku, $photo, $brand);
        }
    }

    /** Three pack-size variants under a grouped product. */
    private function seedVariants(Product $parent, array $row, string $sku, string $photo, array $brand): void
    {
        foreach (['Single Case', 'Double Case', 'Pallet (10 Cases)'] as $i => $pack) {
            $multiplier = [1, 1.9, 9][$i];
            $price = round((float) ($parent->sale_price ?? $parent->regular_price) * $multiplier, 2);
            $childSku = "{$sku}-V" . ($i + 1);
            $child = Product::updateOrCreate(['sku' => $childSku], [
                'name' => "{$row['brand']} {$row['variant']} {$row['type']} — {$row['size']} ({$pack})",
                'category_id' => $parent->category_id,
                'sub_category_id' => $parent->sub_category_id,
                'brand_id' => $parent->brand_id,
                'parent_id' => $parent->id,
                'type' => 'simple',
                'regular_price' => $price,
                'sale_price' => null,
                'manage_stock' => true,
                'stock_quantity' => mt_rand(10, 400),
                'in_stock' => true,
                'is_active' => true,
                'attributes' => ['Pack' => $pack, 'Unit size' => $row['size']],
            ]);
            $this->attachMedia($child, $this->productImage($childSku, $photo, $brand['color'], $row['brand'], $pack), $child->name, 600);
        }
    }

    private function attachMedia(Product|Brand $model, string $path, string $alt, int $size): void
    {
        $model->media()->delete();
        Media::create([
            'mediable_type' => $model->getMorphClass(),
            'mediable_id' => $model->id,
            'disk' => 'public',
            'path' => $path,
            'url' => '',
            'alt' => $alt,
            'mime_type' => 'image/webp',
            'size' => Storage::disk('public')->size($path),
            'width' => $size,
            'height' => $size,
            'is_primary' => true,
            'sort_order' => 0,
        ]);
    }

    // ─── Images ─────────────────────────────────────────────────────────────────

    /** The category photo on a white card, with the brand and size in pills and a brand-coloured band. Returns the public-disk path. */
    private function productImage(string $sku, string $photo, string $color, string $brand, string $label): string
    {
        $path = self::IMAGE_DIR . '/' . strtolower($sku) . '.webp';
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        $size = 600;
        $img = imagecreatetruecolor($size, $size);
        [$r, $g, $b] = $this->rgb($color);
        // White card (the source photos are on white) with a thin brand-coloured band along the bottom.
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagefilledrectangle($img, 0, $size - 8, $size, $size, imagecolorallocate($img, $r, $g, $b));

        $src = $this->photo($photo);
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = mt_rand(78, 92) / 100 * min(430 / $sw, 430 / $sh);
        $dw = (int) ($sw * $scale);
        $dh = (int) ($sh * $scale);
        imagecopyresampled($img, $src, (int) (($size - $dw) / 2), (int) (300 - $dh / 2), 0, 0, $dw, $dh, $sw, $sh);

        $this->pill($img, $brand, 24, 24, imagecolorallocate($img, $r, $g, $b), imagecolorallocate($img, 255, 255, 255), 15);
        $this->pill($img, $label, 24, $size - 70, imagecolorallocate($img, 10, 34, 64), imagecolorallocate($img, 255, 255, 255), 14);

        ob_start();
        imagewebp($img, null, 80);
        Storage::disk('public')->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }

    private function brandLogo(string $name, string $color): string
    {
        $img = imagecreatetruecolor(300, 300);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        [$r, $g, $b] = $this->rgb($color);
        imagefilledellipse($img, 150, 150, 260, 260, imagecolorallocate($img, $r, $g, $b));
        $initials = collect(preg_split('/\s+/', preg_replace('/[^A-Za-z ]/', '', $name)))->filter()->take(2)->map(fn ($w) => strtoupper($w[0]))->implode('');
        $white = imagecolorallocate($img, 255, 255, 255);
        if ($this->font) {
            $box = imagettfbbox(88, 0, $this->font, $initials);
            imagettftext($img, 88, 0, (int) (150 - ($box[2] - $box[0]) / 2), (int) (150 + ($box[1] - $box[7]) / 2), $white, $this->font, $initials);
        } else {
            imagestring($img, 5, 150 - strlen($initials) * 5, 142, $initials, $white);
        }
        ob_start();
        imagewebp($img, null, 85);
        imagedestroy($img);

        return ob_get_clean();
    }

    private function pill(GdImage $img, string $text, int $x, int $y, int $bg, int $fg, int $pt): void
    {
        if ($this->font) {
            $box = imagettfbbox($pt, 0, $this->font, $text);
            $w = $box[2] - $box[0];
            $h = $box[1] - $box[7];
        } else {
            $w = strlen($text) * 9;
            $h = 15;
        }
        $padX = 16;
        $height = $h + 20;
        $width = $w + $padX * 2;
        $radius = (int) ($height / 2);
        imagefilledrectangle($img, $x + $radius, $y, $x + $width - $radius, $y + $height, $bg);
        imagefilledellipse($img, $x + $radius, $y + $radius, $height, $height, $bg);
        imagefilledellipse($img, $x + $width - $radius, $y + $radius, $height, $height, $bg);
        if ($this->font) {
            imagettftext($img, $pt, 0, $x + $padX, $y + 10 + $h, $fg, $this->font, $text);
        } else {
            imagestring($img, 4, $x + $padX, $y + 10, $text, $fg);
        }
    }

    private function photo(string $file): GdImage
    {
        return $this->photos[$file] ??= imagecreatefrompng("{$this->assets}/{$file}")
            ?: throw new RuntimeException("Cannot read {$file}");
    }

    /** @return array{int, int, int} */
    private function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }
}
