<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Student page: finished materials, converted slide decks and multiple-choice quizzes. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lesson_progress')) {
            Schema::create('lesson_progress', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
                $table->timestamp('completed_at');
                $table->unique(['user_id', 'lesson_id']);
            });
        }
        if (! Schema::hasTable('lesson_decks')) {
            Schema::create('lesson_decks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lesson_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('path');                               // the PPT/PPTX these slides came from
                $table->string('status', 12)->default('processing');  // processing | ready | text | failed
                $table->json('slides')->nullable();                   // [{index, image, title, text[], notes}]
                $table->string('pdf_path')->nullable();
                $table->text('error')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasColumn('assignments', 'soal')) {
            // [{id, teks, opsi[], jawaban (index), pembahasan}]; null = answered with a file or link
            Schema::table('assignments', fn (Blueprint $table) => $table->json('soal')->nullable());
        }
        if (! Schema::hasColumn('assignment_submissions', 'jawaban')) {
            Schema::table('assignment_submissions', fn (Blueprint $table) => $table->json('jawaban')->nullable());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_decks');
        Schema::dropIfExists('lesson_progress');
        if (Schema::hasColumn('assignments', 'soal')) {
            Schema::table('assignments', fn (Blueprint $table) => $table->dropColumn('soal'));
        }
        if (Schema::hasColumn('assignment_submissions', 'jawaban')) {
            Schema::table('assignment_submissions', fn (Blueprint $table) => $table->dropColumn('jawaban'));
        }
    }
};
