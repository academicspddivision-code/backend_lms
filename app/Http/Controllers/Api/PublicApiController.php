<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;

/** Public (guest) data for the SPA landing pages. */
class PublicApiController extends Controller
{
    /** GET /api/v1/faq  -> [{question, answer, category}] (active FAQs managed by admin/MRC) */
    public function faq(): JsonResponse
    {
        return response()->json(
            Faq::where('is_active', true)->orderBy('id')->get(['question', 'answer', 'category'])
        );
    }

    /** GET /api/v1/sertifikat/verify/{token}: only the unguessable token of the QR code, never a number */
    public function verifikasiSertifikat(string $token): JsonResponse
    {
        $c = Certificate::where('verify_token', $token)->first();
        if (! $c) {
            return response()->json(['message' => 'Sertifikat tidak ditemukan.'], 404);
        }

        return response()->json([
            'valid' => ! $c->revoked_at && $c->status === 'Diterbitkan',
            'status' => $c->revoked_at ? 'Dicabut' : $c->status,
            'nama' => $c->nama_penerima,
            'judul' => $c->judul,
            'level' => $c->isian['level'] ?? null,
            'predikat' => $c->isian['predikat'] ?? null,
            'tipe' => $c->course_id ? 'Kursus' : 'Kegiatan',
            'nomor' => $c->kode_sertifikat,
            'tanggal' => $c->tanggal_terbit?->toDateString(),
            'penandatangan' => $c->penandatangan,
            'jabatan' => $c->jabatan_penandatangan,
            'dicabut' => $c->revoked_at?->toDateString(),
            'diganti' => $c->revoked_at && Certificate::berlaku()->where('replaces_id', $c->id)->exists(),
            'lembaga' => config('lms.nama_lembaga'),
        ]);
    }
}
