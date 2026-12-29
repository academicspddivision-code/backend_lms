<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enrollment requests of a school PIC, a stock of Scratch accounts (encrypted passwords),
 * certificate templates, Scratch projects, and the school data (NIS, NPSN) the rapor import matches on.
 * Additive: no row is removed. Scratch passwords already stored are encrypted in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('enrollment_requests')) {
            Schema::create('enrollment_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('sekolah_id')->constrained('sekolah')->cascadeOnDelete();
                $table->string('status', 10)->default('PENDING'); // PENDING | APPROVED | REJECTED
                $table->string('catatan', 500)->nullable();
                $table->string('alasan', 500)->nullable();
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'course_id']);
                $table->index(['course_id', 'user_id']);
            });
        }

        // An account without a student is in stock ("available")
        Schema::table('student_scratch_credentials', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->text('scratch_password')->nullable()->change();
        });
        DB::table('student_scratch_credentials')->whereNotNull('scratch_password')->orderBy('id')->get(['id', 'scratch_password'])
            ->each(function ($r) {
                try {
                    Crypt::decryptString($r->scratch_password);
                } catch (\Throwable) {
                    DB::table('student_scratch_credentials')->where('id', $r->id)->update(['scratch_password' => Crypt::encryptString($r->scratch_password)]);
                }
            });

        if (! Schema::hasTable('certificate_templates')) {
            Schema::create('certificate_templates', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 150);
                $table->string('background_path');
                $table->string('orientasi', 10)->default('landscape');
                $table->json('fields');
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        $this->kolom('certificates', 'template_id', fn (Blueprint $t) => $t->foreignId('template_id')->nullable()->constrained('certificate_templates')->restrictOnDelete());
        $this->kolom('projects', 'link_scratch', fn (Blueprint $t) => $t->string('link_scratch')->nullable());
        $this->kolom('users', 'nis', fn (Blueprint $t) => $t->string('nis', 30)->nullable()->index());
        $this->kolom('sekolah', 'npsn', fn (Blueprint $t) => $t->string('npsn', 20)->nullable());
        $this->kolom('eraport_entries', 'lampiran_path', function (Blueprint $t) {
            $t->string('lampiran_path')->nullable();
            $t->string('lampiran_nama')->nullable();
        });
    }

    private function kolom(string $table, string $column, \Closure $add): void
    {
        if (Schema::hasTable($table) && ! Schema::hasColumn($table, $column)) {
            Schema::table($table, $add);
        }
    }

    public function down(): void
    {
        // Scratch accounts stay encrypted (the model reads both) and user_id stays nullable: the stock has no student
        Schema::table('eraport_entries', fn (Blueprint $t) => $t->dropColumn(['lampiran_path', 'lampiran_nama']));
        Schema::table('sekolah', fn (Blueprint $t) => $t->dropColumn('npsn'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('nis'));
        Schema::table('projects', fn (Blueprint $t) => $t->dropColumn('link_scratch'));
        Schema::table('certificates', fn (Blueprint $t) => $t->dropConstrainedForeignId('template_id'));
        Schema::dropIfExists('certificate_templates');
        Schema::dropIfExists('enrollment_requests');
    }
};
