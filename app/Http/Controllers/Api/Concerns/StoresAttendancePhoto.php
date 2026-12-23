<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait StoresAttendancePhoto
{
    /**
     * Saves a base64 (data URL) camera capture to storage/app/public/attendance_photos,
     * like MentorAttendanceController@store. Returns the path, or false if it is not an image.
     */
    private function storeAttendancePhoto(int $userId, string $dataUrl): string|false
    {
        $raw = preg_replace('#^data:image/\w+;base64,#', '', $dataUrl);
        $bin = base64_decode(str_replace(' ', '+', $raw), true);
        if ($bin === false || strlen($bin) > 5 * 1024 * 1024 || @getimagesizefromstring($bin) === false) {
            return false;
        }
        $path = 'attendance_photos/'.$userId.'_'.time().'_'.Str::random(8).'.jpg';
        Storage::disk('public')->put($path, $bin);

        return $path;
    }
}
