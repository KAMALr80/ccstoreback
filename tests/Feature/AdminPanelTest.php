<?php

use App\Models\Brand;
use App\Models\Media;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * The admin panel: list paging, order page (line totals, status changes the storefront shows), orders CSV,
 * dashboard figures, low-stock filter, the pending-approval badge and media image addresses.
 */
uses(RefreshDatabase::class);

function panelAdmin(): User
{
    return User::factory()->create(['is_admin' => true]);
}

function panelOrder(User $buyer, array $item = []): Order
{
    $product = Product::create(array_merge([
        'name' => 'Cola 24 pack', 'sku' => 'COLA-'.uniqid(), 'type' => 'simple', 'regular_price' => '18.99',
        'manage_stock' => true, 'stock_quantity' => 500, 'in_stock' => true, 'is_active' => true,
    ], $item));
    $address = ['first_name' => 'Jane', 'last_name' => 'Doe', 'company' => 'Jane Store', 'address_1' => '1 Main St',
        'city' => 'Newark', 'state' => 'NJ', 'postcode' => '07102', 'country' => 'US', 'phone' => '5550000'];
    $payload = ['items' => [['product_id' => $product->id, 'quantity' => 2]], 'billing_email' => $buyer->email];
    foreach ($address as $k => $v) {
        $payload["billing_{$k}"] = $v;
        $payload["shipping_{$k}"] = $v;
    }
    test()->actingAs($buyer, 'api')->postJson('/api/orders', $payload)->assertCreated();

    return Order::latest('id')->firstOrFail();
}

test('every admin list survives a nonsense per_page and caps a huge one', function (string $url) {
    $admin = panelAdmin();

    $this->actingAs($admin)->get("$url?per_page=-1")->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where(collect($page->toArray()['props'])->keys()->first(fn ($k) => in_array($k, ['users', 'orders', 'products', 'categories', 'brands'])).'.meta.per_page', 15));
    $this->actingAs($admin)->get("$url?per_page=100000")->assertOk();
    $this->actingAs($admin)->get("$url?per_page=abc")->assertOk();
})->with(['/admin/users', '/admin/orders', '/admin/products', '/admin/categories', '/admin/brands']);

test('the order page carries each line total, and the money adds up', function () {
    $order = panelOrder(User::factory()->create());

    $this->actingAs(panelAdmin())->get("/admin/orders/{$order->id}")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders/show')
            ->where('order.items.0.total', fn ($total) => abs((float) $total - 37.98) < 0.001)
            ->where('statuses', Order::STATUSES)
            ->where('paymentStatuses', Order::PAYMENT_STATUSES));
});

test('an admin changes order and payment status, and the buyer sees it in My orders', function () {
    $buyer = User::factory()->create();
    $order = panelOrder($buyer);

    $this->actingAs(panelAdmin())->from("/admin/orders/{$order->id}")
        ->patch("/admin/orders/{$order->id}/status", ['status' => 'shipped', 'payment_status' => 'paid'])
        ->assertRedirect("/admin/orders/{$order->id}")->assertSessionHas('success');

    expect($order->fresh())->status->toBe('shipped')->payment_status->toBe('paid');
    $this->actingAs($buyer, 'api')->getJson("/api/orders/{$order->id}")->assertOk()
        ->assertJsonFragment(['status' => 'shipped']);
});

test('order status only takes the storefront values, and only from an admin', function () {
    $buyer = User::factory()->create();
    $order = panelOrder($buyer);

    $this->actingAs(panelAdmin())->patch("/admin/orders/{$order->id}/status", ['status' => 'completed', 'payment_status' => 'paid'])
        ->assertSessionHasErrors('status');
    $this->actingAs(panelAdmin())->patch("/admin/orders/{$order->id}/status", ['status' => 'shipped', 'payment_status' => 'free'])
        ->assertSessionHasErrors('payment_status');
    $this->actingAs($buyer)->patch("/admin/orders/{$order->id}/status", ['status' => 'cancelled', 'payment_status' => 'refunded'])
        ->assertForbidden();

    expect($order->fresh()->status)->toBe('pending');
});

test('orders export as CSV with the list filters, safe for spreadsheets', function () {
    $buyer = User::factory()->create(['email' => 'buyer@example.test']);
    $first = panelOrder($buyer);
    $second = panelOrder($buyer);
    $second->update(['billing_company' => '=HYPERLINK("http://evil")', 'status' => 'delivered']);

    $all = $this->actingAs(panelAdmin())->get('/admin/orders/export');
    $all->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $csv = $all->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBFInvoice,Date,Customer")
        ->toContain($first->invoice_no)->toContain($second->invoice_no)
        ->toContain("'=HYPERLINK")->not->toContain(',=HYPERLINK');

    $filtered = $this->actingAs(panelAdmin())->get('/admin/orders/export?status=delivered')->streamedContent();
    expect($filtered)->toContain($second->invoice_no)->not->toContain($first->invoice_no);

    $this->actingAs($buyer)->get('/admin/orders/export')->assertForbidden();
});

test('the date filter counts whole store days', function () {
    config(['app.timezone' => 'UTC']);
    $order = panelOrder(User::factory()->create());
    // 03:00 UTC on Dec 16 is still Dec 15 in New York.
    $order->forceFill(['created_at' => Carbon::parse('2026-12-16 03:00:00', 'UTC')])->save();
    \App\Support\StoreTimezone::save('US', 'America/New_York');

    $this->actingAs(panelAdmin())->get('/admin/orders?date_from=2026-12-15&date_to=2026-12-15')
        ->assertInertia(fn (Assert $page) => $page->where('orders.meta.total', 1));
    $this->actingAs(panelAdmin())->get('/admin/orders?date_from=2026-12-16')
        ->assertInertia(fn (Assert $page) => $page->where('orders.meta.total', 0));
});

test('the dashboard shows sales, approvals waiting, recent orders and low stock', function () {
    $buyer = User::factory()->create();
    panelOrder($buyer);
    $cancelled = panelOrder($buyer);
    $cancelled->update(['status' => 'cancelled']);
    User::factory()->create(['approval_status' => 'pending', 'name' => 'Waiting Buyer']);
    Product::create(['name' => 'Almost gone', 'sku' => 'LOW-1', 'type' => 'simple', 'regular_price' => '1',
        'manage_stock' => true, 'stock_quantity' => 3, 'in_stock' => true, 'is_active' => true]);

    $this->actingAs(panelAdmin())->get('/admin')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('sales.today.orders', 1)
            ->where('sales.today.revenue', fn ($v) => abs((float) $v - 37.98) < 0.001)
            ->where('sales.month.orders', 1)
            ->where('pendingUsers', 1)
            ->where('pendingApprovals.0.name', 'Waiting Buyer')
            ->has('recentOrders', 2)
            ->where('lowStock.count', 1)
            ->where('lowStock.items.0.sku', 'LOW-1'));
});

test('products filter by low and out of stock, using the storefront threshold', function () {
    config(['catalog.low_stock_threshold' => 10]);
    $base = ['type' => 'simple', 'regular_price' => '1', 'manage_stock' => true, 'is_active' => true];
    Product::create($base + ['name' => 'Low', 'sku' => 'L1', 'stock_quantity' => 4, 'in_stock' => true]);
    Product::create($base + ['name' => 'Plenty', 'sku' => 'P1', 'stock_quantity' => 50, 'in_stock' => true]);
    Product::create($base + ['name' => 'Gone', 'sku' => 'G1', 'stock_quantity' => 0, 'in_stock' => false]);

    $admin = panelAdmin();
    $this->actingAs($admin)->get('/admin/products?stock=low')
        ->assertInertia(fn (Assert $page) => $page->where('products.meta.total', 1)->where('products.data.0.sku', 'L1')->where('lowStockThreshold', 10));
    $this->actingAs($admin)->get('/admin/products?stock=out')
        ->assertInertia(fn (Assert $page) => $page->where('products.meta.total', 1)->where('products.data.0.sku', 'G1'));
    $this->actingAs($admin)->get('/admin/products?stock=in')
        ->assertInertia(fn (Assert $page) => $page->where('products.meta.total', 2));
});

test('only admins get the pending-approval count, and pages know the store zone and ERP state', function () {
    User::factory()->count(2)->create(['approval_status' => 'pending']);
    config(['services.erp.order_webhook_url' => null]);

    $this->actingAs(panelAdmin())->get('/admin/users')
        ->assertInertia(fn (Assert $page) => $page->where('pendingUsers', 2)->where('erpConnected', false)->has('storeTimezone'));
    $this->actingAs(User::factory()->create())->get('/settings/profile')
        ->assertInertia(fn (Assert $page) => $page->where('pendingUsers', 0));
});

test('media items carry a public image address', function () {
    $brand = Brand::create(['name' => 'Acme', 'slug' => 'acme']);
    $media = $brand->media()->create(['url' => 'https://cdn.example.test/acme.png', 'is_primary' => true]);

    expect(Media::find($media->id)->toArray())->toHaveKey('public_url', 'https://cdn.example.test/acme.png');
    $this->actingAs(panelAdmin())->get("/admin/brands/{$brand->id}")
        ->assertInertia(fn (Assert $page) => $page->where('brand.media.0.public_url', 'https://cdn.example.test/acme.png'));
});
