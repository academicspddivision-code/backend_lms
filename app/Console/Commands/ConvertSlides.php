<?php

namespace App\Console\Commands;

use App\Models\Lesson;
use App\Models\LessonDeck;
use App\Services\SlideDeckService;
use Illuminate\Console\Command;

class ConvertSlides extends Command
{
    protected $signature = 'slides:convert {lesson? : id of one lesson} {--all : every uploaded PPT/PPTX that has no slides yet}';

    protected $description = 'Convert uploaded PPT/PPTX materials to slides for the student page';

    public function handle(SlideDeckService $service): int
    {
        if (! $this->argument('lesson') && ! $this->option('all')) {
            $this->error('Beri id materi, atau --all.');

            return self::INVALID;
        }
        $lessons = $this->argument('lesson')
            ? Lesson::whereKey($this->argument('lesson'))->get()
            : Lesson::where(function ($q) {
                foreach (range(1, 5) as $i) {
                    $q->orWhere(fn ($w) => $w->where("file_materi$i", 'like', '%.ppt%')->where("file_materi$i", 'not like', 'http%'));
                }
            })->whereDoesntHave('deck', fn ($q) => $q->where('status', 'ready'))->get();

        foreach ($lessons as $lesson) {
            if (! $path = SlideDeckService::sourceOf($lesson)) {
                continue;
            }
            $deck = LessonDeck::firstOrNew(['lesson_id' => $lesson->id]);
            if ($deck->path !== $path || ! $deck->slides) {
                $deck->fill(['path' => $path, 'status' => 'processing', 'slides' => $service->readSlides(\Storage::disk('public')->path($path))])->save();
            }
            $service->convert($deck);
            $this->info("Materi {$lesson->id}: {$deck->status}, ".count($deck->slides ?? []).' slide'.($deck->error ? " ({$deck->error})" : ''));
        }

        return self::SUCCESS;
    }
}
