<?php

use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

/*
 | The admin panel has no self sign-up. Buyers register on the storefront (POST /api/auth/register), where the
 | account stays pending until an admin approves it; admins are created under Admin → Users.
 */

test('the admin panel has no registration page', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Test User', 'email' => 'test@example.com', 'password' => 'password', 'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

test('an account created without a status is pending, never approved', function () {
    $user = User::create(['name' => 'No Status', 'email' => 'nostatus@example.com', 'password' => 'Secret-pass-123']);

    expect($user->fresh()->approval_status)->toBe('pending');
});
