<?php

namespace App\Http\Controllers\Api\Concerns;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Small formatting helpers shared by the SPA API controllers, so that the
 * JSON matches the shapes the React pages were built against.
 */
trait FormatsLms
{
    protected const AVATAR_COLORS = [
        'bg-indigo-500', 'bg-emerald-500', 'bg-orange-500', 'bg-pink-500',
        'bg-sky-500', 'bg-violet-500', 'bg-amber-500', 'bg-teal-500',
    ];

    protected const CATEGORY_COLORS = [
        'bg-blue-50 text-blue-600', 'bg-purple-50 text-purple-600',
        'bg-emerald-50 text-emerald-600', 'bg-orange-50 text-orange-600',
    ];

    protected function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $ini = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $ini .= mb_strtoupper(mb_substr($p, 0, 1));
        }

        return $ini ?: '?';
    }

    protected function colorFor(int|string $seed): string
    {
        return self::AVATAR_COLORS[abs(crc32((string) $seed)) % count(self::AVATAR_COLORS)];
    }

    protected function categoryColor(int|string $seed): string
    {
        return self::CATEGORY_COLORS[abs(crc32((string) $seed)) % count(self::CATEGORY_COLORS)];
    }

    /** "12 Januari 2025" */
    protected function tgl($date, string $format = 'd F Y'): ?string
    {
        if (! $date) {
            return null;
        }

        return Carbon::parse($date)->locale('id')->translatedFormat($format);
    }

    protected function storageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    protected function humanSize(?int $bytes): string
    {
        $bytes = (int) $bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }

    /**
     * Turn a lesson link into the media descriptor the React players expect:
     * {source: drive|youtube|zoom|link, driveId?, youtubeId?, url, thumbnail?}
     */
    protected function media(?string $url): ?array
    {
        if (! $url) {
            return null;
        }
        $url = trim($url);

        if (preg_match('#drive\.google\.com/(?:file/d/|open\?id=|uc\?id=)([\w-]+)#', $url, $m)) {
            return [
                'source' => 'drive', 'driveId' => $m[1], 'url' => $url,
                'thumbnail' => "https://drive.google.com/thumbnail?id={$m[1]}&sz=w800",
            ];
        }
        if (preg_match('#(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{6,})#', $url, $m)) {
            return [
                'source' => 'youtube', 'youtubeId' => $m[1], 'url' => $url,
                'thumbnail' => "https://img.youtube.com/vi/{$m[1]}/hqdefault.jpg",
            ];
        }
        if (str_contains($url, 'zoom.us')) {
            return ['source' => 'zoom', 'url' => $url, 'thumbnail' => null];
        }

        return ['source' => 'link', 'url' => $url, 'thumbnail' => null];
    }

    /** Attendance status (DB) -> UI key used by the calendars. */
    protected function attendanceKey(?string $status): string
    {
        return match ($status) {
            'Hadir' => 'hadir',
            'Izin' => 'izin',
            'Sakit' => 'sakit',
            default => 'alfa',
        };
    }

    /** "08:00" from a time column. Meeting casts jam_* to Carbon, whose string starts with the year. */
    protected function jam($v): string
    {
        return $v ? Carbon::parse($v)->format('H:i') : '--:--';
    }

    protected function percent(int|float $part, int|float $total): int
    {
        return $total > 0 ? (int) round($part / $total * 100) : 0;
    }
}
