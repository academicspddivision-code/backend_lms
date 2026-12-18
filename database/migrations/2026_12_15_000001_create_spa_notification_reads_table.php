<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Read" markers for the SPA topbar notifications.
 *
 * Notifications are not stored: they are derived on the fly from existing data
 * (meetings, assignment deadlines, grades, certificates, e-raports, helpdesk...),
 * each with a stable key such as "graded:123". This table only remembers which
 * keys a user has already read. Additive: touches no existing table.
 *
 * Run only this file (this DB has older pending migrations):
 *   php artisan migrate --path=database/migrations/2026_12_15_000001_create_spa_notification_reads_table.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spa_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('notif_key', 80);
            $table->timestamp('read_at')->useCurrent();
            $table->unique(['user_id', 'notif_key']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spa_notification_reads');
    }
};
