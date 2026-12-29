<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Classes created by a mentor (type + free-text schedule) and draft/published assignments.
 * Existing assignments become status = terbit, so nothing disappears for students.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('courses') && ! Schema::hasColumn('courses', 'tipe_kelas')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->string('tipe_kelas', 10)->nullable();   // Offline | Online
                $table->string('jadwal')->nullable();
            });
        }
        if (Schema::hasTable('assignments') && ! Schema::hasColumn('assignments', 'status')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->string('tipe', 10)->default('tugas');     // tugas | kuis
                $table->string('status', 10)->default('terbit');  // draft | terbit
                $table->timestamp('published_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('courses', 'tipe_kelas')) {
            Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['tipe_kelas', 'jadwal']));
        }
        if (Schema::hasColumn('assignments', 'status')) {
            Schema::table('assignments', fn (Blueprint $table) => $table->dropColumn(['tipe', 'status', 'published_at']));
        }
    }
};
