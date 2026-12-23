<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Catatan absensi: alasan izin/sakit (siswa) atau catatan sesi mengajar (mentor). Additive, nullable. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('attendances', 'catatan')) {
            Schema::table('attendances', fn (Blueprint $table) => $table->string('catatan', 1000)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('attendances', 'catatan')) {
            Schema::table('attendances', fn (Blueprint $table) => $table->dropColumn('catatan'));
        }
    }
};
