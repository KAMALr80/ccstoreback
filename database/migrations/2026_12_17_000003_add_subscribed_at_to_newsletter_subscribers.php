<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When each address signed up, for the admin Newsletter list (search, date range, CSV). Existing rows take their
 * created_at. Additive: no row or column is removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->timestamp('subscribed_at')->nullable()->index()->after('email');
        });

        DB::table('newsletter_subscribers')->whereNull('subscribed_at')->update(['subscribed_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropIndex(['subscribed_at']);
            $table->dropColumn('subscribed_at');
        });
    }
};
