<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Jenjang;
use App\Models\Kategori;
use App\Models\Lesson;
use App\Models\LessonDeck;
use App\Models\Meeting;
use App\Models\User;
use App\Services\SlideDeckService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * One complete meeting for trying the student page: slide deck, reading, task and quiz.
 *
 *   php artisan db:seed --class=DemoPertemuanSeeder
 *
 * Login: siswa@spa-test.local / mentor@spa-test.local (password in SpaTestAccountsSeeder).
 * Safe to run again: it only touches the course with code DEMO-P1 and the two test accounts.
 *
 * Remove it (meeting, materials, tasks and answers go with it):
 *   php artisan tinker --execute="App\Models\Course::withTrashed()->where('kode_unik','DEMO-P1')->forceDelete();"
 */
class DemoPertemuanSeeder extends Seeder
{
    public const KODE = 'DEMO-P1';

    public function run(SlideDeckService $slides): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Refusing to create demo data in production.');

            return;
        }
        if (User::whereIn('email', ['siswa@spa-test.local', 'mentor@spa-test.local'])->count() < 2) {
            $this->call(SpaTestAccountsSeeder::class);
        }
        $siswa = User::where('email', 'siswa@spa-test.local')->firstOrFail();
        $mentor = User::where('email', 'mentor@spa-test.local')->firstOrFail();

        $course = Course::withTrashed()->firstOrNew(['kode_unik' => self::KODE]);
        $course->fill([
            'mentor_id' => $mentor->id,
            'nama_kelas' => 'Demo: Scratch Dasar',
            'deskripsi' => 'Kursus contoh untuk mencoba halaman Materi & Tugas.',
            'kategori_id' => Kategori::value('id') ?? Kategori::create(['nama_kategori' => 'Scratch'])->id,
            'jenjang_id' => $siswa->jenjang_id ?? Jenjang::value('id') ?? Jenjang::create(['nama_jenjang' => 'SD'])->id,
            'level' => 'Beginner',
            'status' => 'Aktif',
            'waktu_mulai' => $course->waktu_mulai ?? today(),
            'waktu_akhir' => today()->addMonths(3),
        ]);
        $course->deleted_at = null;
        $course->save();
        Enrollment::firstOrCreate(['user_id' => $siswa->id, 'course_id' => $course->id], ['mentor_id' => $mentor->id, 'status' => 'aktif', 'tanggal_daftar' => now()]);

        $meeting = Meeting::updateOrCreate(['course_id' => $course->id, 'pertemuan' => 1], [
            'judul' => 'Pengenalan Algoritma',
            'description' => 'Mengenal algoritma sebagai urutan langkah dan menggambarkannya dengan flowchart.',
            'tanggal_pelaksanaan' => today(),
        ]);

        $disk = Storage::disk('public');
        $dir = 'materials/demo-pertemuan-1';
        foreach (['pertemuan-1-algoritma.pptx', 'slide-1.jpg', 'slide-2.jpg', 'slide-3.jpg'] as $f) {
            $disk->put("$dir/$f", file_get_contents(database_path("seeders/demo/$f")));
        }
        $pptx = "$dir/pertemuan-1-algoritma.pptx";

        $lesson = Lesson::updateOrCreate(['course_id' => $course->id, 'judul' => 'Slide Deck: Pengenalan Algoritma & Flowchart'], [
            'pertemuan_id' => $meeting->id,
            'pertemuan_ke' => 1,
            'file_materi1' => $pptx,
            'attachment_url1' => 'https://id.wikipedia.org/wiki/Algoritma',
            'konten' => '<p><strong>Ringkasan</strong></p><ul><li>Algoritma adalah urutan langkah yang jelas untuk menyelesaikan masalah.</li>'
                .'<li>Urutan langkah menentukan hasil. Menukar dua langkah bisa membuat hasilnya salah.</li>'
                .'<li>Flowchart menggambarkan algoritma: oval untuk mulai/selesai, persegi untuk proses, belah ketupat untuk keputusan.</li></ul>',
        ]);
        LessonDeck::updateOrCreate(['lesson_id' => $lesson->id], [
            'path' => $pptx,
            'status' => 'ready',
            'error' => null,
            'slides' => array_map(fn ($s) => ['image' => "$dir/slide-{$s['index']}.jpg"] + $s, $slides->readSlides($disk->path($pptx))),
        ]);

        Assignment::updateOrCreate(['meeting_id' => $meeting->id, 'judul' => 'Latihan Urutan Langkah (Sequencing)'], [
            'tipe' => 'tugas', 'status' => 'terbit', 'published_at' => now(), 'deadline' => now()->addWeek()->setTime(23, 59),
            'deskripsi' => "Buat animasi pendek di Scratch: seekor kucing berjalan ke kanan, berhenti, lalu menyapa.\n1. Tulis dulu urutan langkahnya di kertas.\n2. Susun blok sesuai urutan itu.\n3. Kumpulkan file .sb3 atau link project Scratch.",
        ]);
        Assignment::updateOrCreate(['meeting_id' => $meeting->id, 'judul' => 'Kuis Singkat: Algoritma'], [
            'tipe' => 'kuis', 'status' => 'terbit', 'published_at' => now(), 'deadline' => now()->addWeek()->setTime(23, 59),
            'deskripsi' => 'Dua soal pilihan ganda. Kuis hanya bisa dikerjakan satu kali.',
            'soal' => [
                ['id' => 1, 'teks' => 'Apa yang dimaksud dengan algoritma?', 'jawaban' => 1, 'pembahasan' => 'Algoritma adalah urutan langkah yang jelas untuk menyelesaikan masalah.',
                    'opsi' => ['Nama sebuah komputer', 'Urutan langkah untuk menyelesaikan masalah', 'Gambar kucing di Scratch', 'Kabel penghubung komputer']],
                ['id' => 2, 'teks' => 'Pada flowchart, bentuk apa yang dipakai untuk keputusan (ya / tidak)?', 'jawaban' => 2, 'pembahasan' => 'Belah ketupat menandai percabangan ya / tidak.',
                    'opsi' => ['Oval', 'Persegi', 'Belah ketupat', 'Lingkaran']],
            ],
        ]);

        $this->command?->info("Demo siap: course {$course->id}. Login siswa@spa-test.local, buka /app/materi-tugas.");
    }
}
