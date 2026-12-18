<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a self-registered user filled in (chosen school, requested role, ...), kept
 * apart from the live columns until an admin approves the account. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'registration_data')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('registration_data')->nullable()->after('approved_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'registration_data')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('registration_data');
            });
        }
    }
};
