<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks rapor entries whose scores/attendance were typed in by hand, so "Validasi" and
 * "Terbitkan" no longer overwrite them with the automatic recap. Existing rows stay automatic.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('eraport_entries') || Schema::hasColumn('eraport_entries', 'manual_at')) {
            return;
        }
        Schema::table('eraport_entries', function (Blueprint $table) {
            $table->timestamp('manual_at')->nullable();
            $table->unsignedBigInteger('manual_by')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('eraport_entries') && Schema::hasColumn('eraport_entries', 'manual_at')) {
            Schema::table('eraport_entries', fn (Blueprint $table) => $table->dropColumn(['manual_at', 'manual_by']));
        }
    }
};
