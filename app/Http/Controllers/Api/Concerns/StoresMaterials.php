<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Lesson;
use App\Models\Meeting;
use App\Services\SlideDeckService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Learning materials of a class are rows of `lessons`: one file, one link or one text each. */
trait StoresMaterials
{
    /** Validation rules; $p is '' for one material or 'materials.*.' for a list. */
    protected function materialRules(string $p = ''): array
    {
        return [
            $p.'judul' => ['required', 'string', 'max:255'],
            $p.'tipe' => ['required', 'in:file,link,teks'],
            $p.'catatan' => ['nullable', 'string', 'max:5000'],
            $p.'file' => ["required_if:{$p}tipe,file", 'nullable', 'file', 'max:51200', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,mp4,webm',
                function ($attribute, $file, $fail) {
                    if ($file instanceof UploadedFile && $file->getSize() > 10 * 1024 * 1024 && ! in_array($file->extension(), ['mp4', 'webm'], true)) {
                        $fail('Ukuran file maksimal 10 MB (video 50 MB).');
                    }
                }],
            $p.'url' => ["required_if:{$p}tipe,link", 'nullable', 'url:http,https', 'max:255'],
            $p.'teks' => ["required_if:{$p}tipe,teks", 'nullable', 'string', 'max:20000'],
        ];
    }

    protected function materialMessages(string $p = ''): array
    {
        return [
            $p.'judul.required' => 'Judul materi wajib diisi.',
            $p.'file.required_if' => 'Pilih file materi.',
            $p.'file.max' => 'Ukuran file maksimal 10 MB (video 50 MB).',
            $p.'file.mimes' => 'File harus PDF, Word, PowerPoint, Excel, ZIP, atau video MP4/WebM.',
            $p.'file.uploaded' => 'File gagal diunggah. Periksa ukurannya (maks. 10 MB, video 50 MB).',
            $p.'url.required_if' => 'Isi link materi.',
            $p.'url.url' => 'Link harus diawali http:// atau https://.',
            $p.'teks.required_if' => 'Isi teks materi.',
        ];
    }

    /** @param  array  $storedPaths  collects stored files, so the caller can delete them when it rolls back */
    protected function createMaterial(int $courseId, array $m, ?Meeting $meeting, array &$storedPaths): Lesson
    {
        // `konten` is printed as HTML by the student pages, so user text is always stored escaped
        $html = fn (?string $s) => $s === null || $s === '' ? null : nl2br(e($s), false);
        $attrs = [
            'course_id' => $courseId,
            'judul' => $m['judul'],
            'pertemuan_id' => $meeting?->id,
            'pertemuan_ke' => $meeting?->pertemuan,
            'konten' => $html($m['tipe'] === 'teks' ? trim($m['teks'].(empty($m['catatan']) ? '' : "\n\n".$m['catatan'])) : ($m['catatan'] ?? null)),
        ];

        if ($m['tipe'] === 'file') {
            $attrs['file_materi1'] = $storedPaths[] = $this->storeNamed($m['file'], 'materials');
        } elseif ($m['tipe'] === 'link') {
            // Playable links go to the video slot, anything else is an attachment
            $video = preg_match('#(youtu\.be|youtube\.com|drive\.google\.com|zoom\.us)#i', $m['url']);
            $attrs[$video ? 'video_url1' : 'attachment_url1'] = $m['url'];
        }

        $lesson = Lesson::create($attrs);
        app(SlideDeckService::class)->prepare($lesson);

        return $lesson;
    }

    /** Random folder + readable file name: students see "modul-1.pdf" instead of a hash. */
    protected function storeNamed(UploadedFile $file, string $dir): string
    {
        $name = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file', 80, '');

        // extension() comes from the file content, not from the name the client sent
        return $file->storeAs($dir.'/'.Str::random(20), $name.'.'.$file->extension(), 'public');
    }
}
