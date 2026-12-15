<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database: an admin account and the Central C-Store catalogue + homepage.
     * Admin password: SEED_ADMIN_PASSWORD from .env, "password" when not set (change it after the first login).
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('SEED_ADMIN_EMAIL', 'admin@centralcstore.com')],
            [
                'name' => 'Central C-Store Admin',
                'password' => env('SEED_ADMIN_PASSWORD', 'password'),
                'approval_status' => 'approved',
                'is_admin' => true,
            ],
        )->forceFill(['email_verified_at' => now()])->save();

        $this->call(CentralCStoreSeeder::class);
    }
}
