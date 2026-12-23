<?php

namespace App\Http\Resources;

use App\Models\Meeting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One meeting + its session detail. The id is the meeting id everywhere.
 * `catatanMentor` is an internal note: only for admin and mentor ($internal = true).
 *
 * @mixin Meeting
 */
class CourseSessionResource extends JsonResource
{
    public static $wrap = null;

    public function __construct($resource, private bool $internal = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $s = $this->session;
        $tgl = $this->tanggal_pelaksanaan ? Carbon::parse($this->tanggal_pelaksanaan)->locale('id') : null;
        $mulai = $this->jam_mulai ? Carbon::parse($this->jam_mulai) : null;
        $selesai = $this->jam_selesai ? Carbon::parse($this->jam_selesai) : null;

        return [
            'id' => $this->id,
            'courseId' => $this->course_id,
            'nomor' => (int) $this->pertemuan,
            'judul' => $this->judul,
            'deskripsi' => $this->description,
            'tanggal' => $tgl?->toDateString(),
            'tanggalLabel' => $tgl?->translatedFormat('l, d M Y'),
            'jamMulai' => $mulai?->format('H:i'),
            'jamSelesai' => $selesai?->format('H:i'),
            // Typed duration wins; otherwise it follows the schedule
            'durasiMenit' => $s?->durasi_menit,
            'durasi' => $s?->durasi_menit ?? ($mulai && $selesai ? (int) abs($mulai->diffInMinutes($selesai)) : null),
            'tujuan' => $s?->tujuan,
            'materi' => $s?->materi,
            'kegiatan' => $s?->kegiatan_khusus,
            'lampiran' => $s?->lampiran ?? [],
        ] + ($this->internal ? ['catatanMentor' => $s?->catatan_mentor] : []);
    }
}
