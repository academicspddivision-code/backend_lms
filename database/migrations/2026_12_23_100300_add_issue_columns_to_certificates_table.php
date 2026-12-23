<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Certificates issued by the system: printed metadata, verification token, revoke/re-issue trail and
 * a counter for unique numbers. Existing certificates stay as they are (sumber = manual).
 */
return new class extends Migration
{
    private const KOLOM = ['verify_token', 'nama_penerima', 'judul', 'penandatangan', 'jabatan_penandatangan', 'sumber',
        'issued_by', 'revoked_at', 'revoked_by', 'revoke_reason', 'replaces_id'];

    public function up(): void
    {
        if (! Schema::hasTable('certificate_counters')) {
            Schema::create('certificate_counters', function (Blueprint $table) {
                $table->string('period', 10)->primary();
                $table->unsignedInteger('last_number')->default(0);
            });
        }
        if (! Schema::hasTable('certificates')) {
            return;
        }
        if (! Schema::hasColumn('certificates', 'verify_token')) {
            Schema::table('certificates', function (Blueprint $table) {
                $table->string('verify_token', 64)->nullable();
                $table->string('nama_penerima')->nullable();
                $table->string('judul')->nullable();
                $table->string('penandatangan', 150)->nullable();
                $table->string('jabatan_penandatangan', 150)->nullable();
                $table->string('sumber', 10)->default('manual');
                $table->unsignedBigInteger('issued_by')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('revoked_by')->nullable();
                $table->string('revoke_reason', 500)->nullable();
                $table->unsignedBigInteger('replaces_id')->nullable();
            });
            Schema::table('certificates', fn (Blueprint $table) => $table->unique('verify_token', 'uq_certificates_verify_token'));
        }
        // Old data may hold the same number twice: then the application check has to be enough
        $ganda = DB::table('certificates')->select('kode_sertifikat')->groupBy('kode_sertifikat')->havingRaw('COUNT(*) > 1')->exists();
        if (! $ganda && ! collect(Schema::getIndexes('certificates'))->contains(fn ($i) => $i['unique'] && $i['columns'] === ['kode_sertifikat'])) {
            Schema::table('certificates', fn (Blueprint $table) => $table->unique('kode_sertifikat', 'uq_certificates_kode'));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('certificates') && Schema::hasColumn('certificates', 'verify_token')) {
            Schema::table('certificates', function (Blueprint $table) {
                $table->dropUnique('uq_certificates_verify_token');
            });
            if (collect(Schema::getIndexes('certificates'))->contains(fn ($i) => $i['name'] === 'uq_certificates_kode')) {
                Schema::table('certificates', fn (Blueprint $table) => $table->dropUnique('uq_certificates_kode'));
            }
            Schema::table('certificates', fn (Blueprint $table) => $table->dropColumn(self::KOLOM));
        }
        Schema::dropIfExists('certificate_counters');
    }
};
