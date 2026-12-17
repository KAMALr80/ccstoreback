<?php

use App\Models\EmailDelivery;
use App\Models\HomepageConfig;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\AccountApplicationReceived;
use App\Notifications\AccountApproved;
use App\Notifications\OrderReceived;
use App\Support\StoreTimezone;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Newsletter sign-ups (storefront footer → Admin → Newsletter) and customer emails: application received,
 * account approved, order received and the password reset link, each tracked on Admin → Emails.
 * Mail goes to the array mailer (phpunit.xml) or a fake; nothing is really sent.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.frontend.client_key' => 'test-store', 'app.frontend_url' => 'https://shop.example.test']);
    HomepageConfig::create(['client_key' => 'test-store', 'label' => 'Test', 'is_active' => true, 'site_settings' => [
        'site_name' => 'Test Wholesale', 'phone' => '1-800-555-0100', 'email' => 'sales@example.test',
    ]]);
});

function emailAdmin(): User
{
    return User::factory()->create(['is_admin' => true, 'approval_status' => 'approved']);
}

function placeTestOrder(User $user): Order
{
    $product = Product::create([
        'name' => 'Cola *Classic* | 24 pack', 'sku' => 'COLA-24', 'type' => 'simple', 'regular_price' => '18.99',
        'manage_stock' => true, 'stock_quantity' => 50, 'in_stock' => true, 'is_active' => true,
    ]);
    $address = ['first_name' => 'Jane', 'last_name' => 'Doe', 'company' => 'Jane Store', 'address_1' => '1 Main St',
        'city' => 'Newark', 'state' => 'NJ', 'postcode' => '07102', 'country' => 'US', 'phone' => '5550000'];
    $payload = ['items' => [['product_id' => $product->id, 'quantity' => 2]], 'billing_email' => $user->email];
    foreach ($address as $k => $v) {
        $payload["billing_{$k}"] = $v;
        $payload["shipping_{$k}"] = $v;
    }
    test()->actingAs($user, 'api')->postJson('/api/orders', $payload)->assertCreated();

    return Order::latest('id')->firstOrFail();
}

// ── Newsletter ───────────────────────────────────────────────────────────────

test('a sign-up is stored once, lower-cased, with clear messages for a bad address', function () {
    $this->postJson('/api/newsletter/subscribe', ['email' => '  Buyer@Example.COM '])
        ->assertOk()->assertJson(['status' => 'subscribed', 'message' => "Thank you, you're subscribed."]);
    $this->postJson('/api/newsletter/subscribe', ['email' => 'buyer@example.com'])->assertOk()->assertJson(['status' => 'subscribed']);
    $this->postJson('/api/newsletter/subscribe', ['email' => ''])->assertUnprocessable()->assertJsonPath('errors.email.0', 'Enter your email address.');
    $this->postJson('/api/newsletter/subscribe', ['email' => 'no-at-sign'])->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Enter a valid email address, like name@example.com.');

    $row = NewsletterSubscriber::sole();
    expect($row->email)->toBe('buyer@example.com')->and($row->subscribed_at)->not->toBeNull();
});

test('newsletter sign-ups are rate limited per visitor', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/newsletter/subscribe', ['email' => "person{$i}@example.com"])->assertOk();
    }
    $this->postJson('/api/newsletter/subscribe', ['email' => 'person6@example.com'])->assertStatus(429);
});

test('admins list, search, filter by date, delete and export subscribers; others cannot', function () {
    NewsletterSubscriber::create(['email' => 'alpha@example.com', 'subscribed_at' => '2026-12-01 10:00:00']);
    NewsletterSubscriber::create(['email' => 'beta@shop.test', 'subscribed_at' => '2026-12-10 10:00:00']);
    NewsletterSubscriber::create(['email' => '=cmd@evil.test', 'subscribed_at' => '2026-12-12 10:00:00']);
    $admin = emailAdmin();

    $this->actingAs($admin)->get('/admin/newsletter')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/newsletter/index')->where('total', 3)->has('subscribers.data', 3));
    $this->actingAs($admin)->get('/admin/newsletter?search=SHOP')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('subscribers.data', 1)->where('subscribers.data.0.email', 'beta@shop.test'));
    $this->actingAs($admin)->get('/admin/newsletter?from=2026-12-05&to=2026-12-11')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('subscribers.data', 1));

    $csv = $this->actingAs($admin)->get('/admin/newsletter/export')->assertOk()->streamedContent();
    expect($csv)->toStartWith("\xEF\xBB\xBFEmail,")
        ->toContain('alpha@example.com')
        ->toContain("'=cmd@evil.test");   // a formula is never run by Excel

    $beta = NewsletterSubscriber::where('email', 'beta@shop.test')->firstOrFail();
    $this->actingAs($admin)->delete("/admin/newsletter/{$beta->id}")->assertRedirect();
    expect(NewsletterSubscriber::count())->toBe(2);

    $buyer = User::factory()->create(['approval_status' => 'approved']);
    $this->actingAs($buyer)->get('/admin/newsletter')->assertForbidden();
    $this->actingAs($buyer)->get('/admin/newsletter/export')->assertForbidden();
});

// ── Customer emails ──────────────────────────────────────────────────────────

test('registering sends "application received" and never says the account is approved', function () {
    Notification::fake();
    $this->postJson('/api/auth/register', [
        'name' => 'New Buyer', 'email' => 'new@example.com', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
    ])->assertCreated();

    $user = User::where('email', 'new@example.com')->firstOrFail();
    Notification::assertSentTo($user, AccountApplicationReceived::class, function ($n) use ($user) {
        $html = (string) $n->toMail($user)->render();

        return str_contains($html, 'Test Wholesale') && str_contains($html, 'call us at 1-800-555-0100 or email sales@example.test')
            && str_contains($html, 'will email you as soon as your account has been approved')
            && ! str_contains($html, 'Good news');
    });
    expect(EmailDelivery::where('user_id', $user->id)->value('type'))->toBe('AccountApplicationReceived');
});

test('approving an account emails it once with a sign-in link; approving again sends nothing', function () {
    Notification::fake();
    $admin = emailAdmin();
    $user = User::factory()->create(['approval_status' => 'pending']);

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/status", ['approval_status' => 'approved'])->assertRedirect();
    $this->actingAs($admin)->patch("/admin/users/{$user->id}/status", ['approval_status' => 'approved'])->assertRedirect();

    Notification::assertSentToTimes($user, AccountApproved::class, 1);
    Notification::assertSentTo($user, AccountApproved::class, fn ($n) => str_contains((string) $n->toMail($user)->render(), 'https://shop.example.test/login'));
    expect($user->fresh()->approval_status)->toBe('approved');

    // Rejecting sends nothing; approving after a rejection sends it again.
    $this->actingAs($admin)->patch("/admin/users/{$user->id}/status", ['approval_status' => 'rejected']);
    $this->actingAs($admin)->patch("/admin/users/{$user->id}/status", ['approval_status' => 'approved']);
    Notification::assertSentToTimes($user, AccountApproved::class, 2);
});

test('editing an approved user does not email them again', function () {
    Notification::fake();
    $admin = emailAdmin();
    $user = User::factory()->create(['approval_status' => 'approved']);

    $this->actingAs($admin)->patch("/admin/users/{$user->id}", [
        'name' => 'Renamed', 'email' => $user->email, 'approval_status' => 'approved', 'is_admin' => false,
    ])->assertRedirect();

    Notification::assertNothingSentTo($user);
    expect($user->fresh()->name)->toBe('Renamed');
});

test('placing an order sends "order received" with its lines, ship-to and a link, without a made-up total', function () {
    Queue::fake();   // the ERP sync job and the email stay on the queue
    $user = User::factory()->create(['approval_status' => 'approved', 'name' => 'Jane Buyer']);
    $order = placeTestOrder($user);

    Queue::assertPushed(\Illuminate\Notifications\SendQueuedNotifications::class, fn ($job) => $job->notification instanceof OrderReceived);
    expect(EmailDelivery::where('order_id', $order->id)->value('status'))->toBe(EmailDelivery::QUEUED);

    $html = (string) (new OrderReceived($order))->toMail($user)->render();
    // Markdown characters in a product name are shown as written, not turned into emphasis or a table break.
    expect($html)->toContain($order->invoice_no)
        ->toContain('Cola *Classic* | 24 pack')
        ->toContain('COLA-24')
        ->toContain('$37.98')
        ->toContain('Jane Store')
        ->toContain('Added when we process your order')
        ->toContain('https://shop.example.test/orders/'.$order->id)
        ->not->toContain('Total:</strong> $37.98');
});

test('a queued email is recorded as sent once the mailer accepts it', function () {
    $user = User::factory()->create(['approval_status' => 'approved']);
    placeTestOrder($user);   // QUEUE_CONNECTION=sync: the email goes out at once (array mailer)

    $row = EmailDelivery::where('type', 'OrderReceived')->sole();
    expect($row->status)->toBe(EmailDelivery::SENT)->and($row->mailer)->toBe('array')->and($row->sent_at)->not->toBeNull();
});

test('a mail failure never fails the order', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    $user = User::factory()->create(['approval_status' => 'approved']);

    placeTestOrder($user);   // asserts 201

    expect(Order::count())->toBe(1)
        ->and(EmailDelivery::where('type', 'OrderReceived')->value('status'))->toBeIn([EmailDelivery::FAILED, EmailDelivery::QUEUED]);
});

test('the password reset link opens the storefront for customers and the admin page for admins', function () {
    Notification::fake();
    $buyer = User::factory()->create(['approval_status' => 'approved']);
    $admin = emailAdmin();

    $this->postJson('/api/auth/forgot-password', ['email' => $buyer->email])->assertOk();
    $this->postJson('/api/auth/forgot-password', ['email' => $admin->email])->assertOk();
    $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.com'])->assertOk();   // same answer

    Notification::assertSentTo($buyer, ResetPassword::class, function ($n) use ($buyer) {
        $url = $n->toMail($buyer)->actionUrl;

        return str_starts_with($url, 'https://shop.example.test/reset-password?token=') && str_contains($url, 'email='.urlencode($buyer->email));
    });
    Notification::assertSentTo($admin, ResetPassword::class, fn ($n) => ! str_contains($n->toMail($admin)->actionUrl, 'shop.example.test'));
});

test('a sent password reset email is listed on the email status page', function () {
    $buyer = User::factory()->create(['approval_status' => 'approved']);
    $this->postJson('/api/auth/forgot-password', ['email' => $buyer->email])->assertOk();

    expect(EmailDelivery::where('type', 'ResetPassword')->value('status'))->toBe(EmailDelivery::SENT);

    $this->actingAs(emailAdmin())->get('/admin/emails')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/emails/index')
            ->where('deliveries.data.0.type', 'Password reset link')
            ->where('config.mailer', 'array')
            ->where('config.delivers', false));
});

test('the email status page shows configuration as present or missing, never its values', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.test', 'mail.mailers.smtp.username' => 'user',
        'mail.mailers.smtp.password' => 'very-secret', 'mail.from.address' => 'orders@example.test']);

    $response = $this->actingAs(emailAdmin())->get('/admin/emails')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('config.delivers', true)->where('config.smtp.password', true)->where('config.smtp.host', true));
    expect($response->getContent())->not->toContain('very-secret')->not->toContain('smtp.example.test');
});

test('only admins see the email page and choose the store time zone', function () {
    $buyer = User::factory()->create(['approval_status' => 'approved']);
    $this->actingAs($buyer)->get('/admin/emails')->assertForbidden();
    $this->actingAs($buyer)->get('/settings/store-timezone')->assertForbidden();

    $admin = emailAdmin();
    $this->actingAs($admin)->get('/settings/store-timezone')->assertOk();
    $this->actingAs($admin)->patch('/settings/store-timezone', ['country' => 'US', 'timezone' => 'America/New_York'])->assertRedirect();
    expect(StoreTimezone::current())->toBe('America/New_York');

    // A zone outside the chosen country is refused.
    $this->actingAs($admin)->patch('/settings/store-timezone', ['country' => 'US', 'timezone' => 'Asia/Kolkata'])->assertSessionHasErrors('timezone');
    expect(StoreTimezone::current())->toBe('America/New_York');
});
