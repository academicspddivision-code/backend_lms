<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Detail kegiatan per pertemuan (tujuan, materi, kegiatan khusus, durasi, catatan, lampiran).
 *
 * One row per meetings row (1:1, optional). Number, title, date and time stay in `meetings`,
 * so existing attendances, scores, notes and lessons keep pointing at the same meeting id.
 * Additive only: no existing table or row is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('course_sessions')) {
            return;
        }
        Schema::create('course_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->unique()->constrained('meetings')->cascadeOnDelete();
            $table->text('tujuan')->nullable();
            $table->text('materi')->nullable();
            $table->text('kegiatan_khusus')->nullable();
            $table->unsignedSmallInteger('durasi_menit')->nullable();
            $table->text('catatan_mentor')->nullable();
            $table->json('lampiran')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_sessions');
    }
};
