<?php

use App\Models\HomepageSection;
use Database\Seeders\CentralCStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->seed(CentralCStoreSeeder::class);
});

test('the central-cstore homepage is served with every section of the design', function () {
    $res = $this->getJson('/api/homepage?client=central-cstore')->assertOk();

    expect(collect($res->json('sections'))->pluck('type')->all())->toBe([
        'hero', 'category_strip', 'feature_list', 'product_carousel', 'banner',
        'product_carousel', 'product_carousel', 'product_carousel',
    ])
        ->and($res->json('site.site_name'))->toBe('Central C-Store Distributors')
        ->and($res->json('site.theme.red'))->toBe('#E31837')
        ->and($res->json('sections.3.anchor'))->toBe('deals')
        ->and($res->json('sections.3.data.product_ids'))->toHaveCount(5);
});

test('category cards carry a live product count', function () {
    $cards = collect($this->getJson('/api/homepage?client=central-cstore')->json('sections.1.items'));

    expect($cards)->toHaveCount(8)
        ->and($cards->firstWhere('title', 'Energy Drinks')['category']['product_count'])->toBe(2)
        ->and($cards->firstWhere('title', 'Bakery Treats')['category']['product_count'])->toBe(1);
});

test('guests see prices and badges when guest prices are switched on', function () {
    config(['catalog.guest_prices' => true]);

    $product = $this->getJson('/api/products?search=Hand-Rolled')->json('data.0');

    expect($product['prices_visible'])->toBeTrue()
        ->and((float) $product['current_price'])->toBe(61.8)
        ->and((float) $product['regular_price'])->toBe(72.0)
        ->and($product['badge'])->toBe('-15% OFF')
        ->and($product['sub_category']['name'])->toBe('Pipe Tobacco & Cigars');
});

test('newsletter sign-up stores an address once', function () {
    $this->postJson('/api/newsletter/subscribe', ['email' => 'Buyer@Example.com'])->assertOk()->assertJson(['status' => 'subscribed']);
    $this->postJson('/api/newsletter/subscribe', ['email' => 'buyer@example.com'])->assertOk();
    $this->postJson('/api/newsletter/subscribe', ['email' => 'not-an-email'])->assertUnprocessable();

    $this->assertDatabaseCount('newsletter_subscribers', 1);
});

test('the deals section keeps its countdown settings', function () {
    $deals = HomepageSection::where('settings->variant', 'deals')->firstOrFail();

    expect($deals->settings['ends_at'])->not->toBeEmpty()
        ->and($deals->settings['badge_text'])->toBe('Ends in');
});

test('a category filter matches products by their sub-category too', function () {
    $chocolate = \App\Models\Category::where('slug', 'chocolate')->firstOrFail();
    $candy = \App\Models\Category::where('slug', 'candy-snacks')->firstOrFail();

    expect($this->getJson("/api/products?category_id={$chocolate->id}")->json('meta.total'))->toBe(1)
        ->and($this->getJson("/api/products?category_id={$candy->id}")->json('meta.total'))->toBe(5)
        ->and($this->getJson("/api/products?category_id={$candy->id}&sub_category_id={$chocolate->id}")->json('meta.total'))->toBe(1);
});

test('the brand filter of a category lists only brands with products in it', function () {
    $beverages = \App\Models\Category::where('slug', 'beverages')->firstOrFail();
    $soda = \App\Models\Category::where('slug', 'soda')->firstOrFail();
    $drinks = \App\Models\Brand::create(['name' => 'Test Drinks Co', 'is_active' => true]);
    $other = \App\Models\Brand::create(['name' => 'Test Snacks Co', 'is_active' => true]);
    \App\Models\Product::where('sku', 'CCS-BV-1')->update(['brand_id' => $drinks->id]);
    \App\Models\Product::where('sku', 'CCS-CN-1')->update(['brand_id' => $other->id]);

    $names = fn (string $query) => collect($this->getJson("/api/brands?{$query}")->json('data'))->pluck('name')->all();

    expect($names("category_id={$beverages->id}"))->toBe(['Test Drinks Co'])
        ->and($names("category_id={$soda->id}"))->toBe(['Test Drinks Co'])
        ->and($names('on_sale=1'))->toBe(['Test Drinks Co', 'Test Snacks Co'])
        ->and($names(''))->toBe(['Test Drinks Co', 'Test Snacks Co']);
});

test('cart tax quote says tax is added on processing', function () {
    $user = \App\Models\User::factory()->create();
    $product = \App\Models\Product::where('sku', 'CCS-BV-1')->firstOrFail();
    $product->update(['regular_price' => 10, 'sale_price' => null]);

    $this->actingAs($user, 'api')
        ->postJson('/api/cart/tax', ['items' => [['product_id' => $product->id, 'quantity' => 3]]])
        ->assertOk()
        ->assertJsonPath('data.available', false)
        ->assertJsonPath('data.subtotal', 30)
        ->assertJsonPath('data.items.0.line_total', 30);
});
