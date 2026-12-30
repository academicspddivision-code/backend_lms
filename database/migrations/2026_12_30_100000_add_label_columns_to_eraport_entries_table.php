<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Text of the rapor sheet the admin may type in per student. Empty = taken from the student and course data. */
return new class extends Migration
{
    private const KOLOM = ['kelas_label' => 60, 'sekolah_label' => 160, 'program_label' => 160];

    public function up(): void
    {
        foreach (self::KOLOM as $kolom => $panjang) {
            if (Schema::hasTable('eraport_entries') && ! Schema::hasColumn('eraport_entries', $kolom)) {
                Schema::table('eraport_entries', fn (Blueprint $table) => $table->string($kolom, $panjang)->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::KOLOM) as $kolom) {
            if (Schema::hasColumn('eraport_entries', $kolom)) {
                Schema::table('eraport_entries', fn (Blueprint $table) => $table->dropColumn($kolom));
            }
        }
    }
};
