<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\LessonDeck;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\PhpExecutableFinder;

/**
 * Turns an uploaded PPT/PPTX into something a browser can show.
 *
 *  1. prepare(): on upload, reads title, text and notes of every slide from the PPTX (instant),
 *     so students can already read the deck while it is being converted.
 *  2. convert(): afterwards, renders the slides to images (PowerPoint, or LibreOffice + pdftoppm)
 *     or to a PDF (LibreOffice alone).
 *
 * status: processing | ready (images or PDF) | text (no engine, or it failed) | failed (nothing to show)
 */
class SlideDeckService
{
    public const MAX_SLIDES = 300;

    private const MAX_XML = 5 * 1024 * 1024;

    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /** The first uploaded PPT/PPTX of a lesson (links to Drive are embedded, not converted). */
    public static function sourceOf(Lesson $lesson): ?string
    {
        foreach (range(1, 5) as $i) {
            $f = $lesson->{"file_materi$i"};
            if (self::isDeck($f)) {
                return $f;
            }
        }

        return null;
    }

    public static function isDeck(?string $path): bool
    {
        return $path && ! preg_match('#^https?://#i', $path) && preg_match('/\.pptx?$/i', $path);
    }

    /** Creates the deck of a lesson and starts the conversion once the surrounding transaction is committed. */
    public function prepare(Lesson $lesson): ?LessonDeck
    {
        $path = self::sourceOf($lesson);
        if (! $path) {
            return null;
        }
        $slides = $this->readSlides(Storage::disk('public')->path($path));
        $engine = $this->engine();
        $deck = LessonDeck::updateOrCreate(['lesson_id' => $lesson->id], [
            'path' => $path,
            'status' => $engine ? 'processing' : ($slides ? 'text' : 'failed'),
            'slides' => $slides,
            'pdf_path' => null,
            'error' => $engine ? null : 'Tidak ada LibreOffice / PowerPoint di server.',
        ]);
        if ($engine) {
            DB::afterCommit(fn () => $this->start($lesson->id));
        }

        return $deck;
    }

    /** Outside the request: a conversion takes several seconds. */
    private function start(int $lessonId): void
    {
        if (config('slides.run') === 'queue') {
            Artisan::queue('slides:convert', ['lesson' => $lessonId]);

            return;
        }
        $php = (new PhpExecutableFinder)->find(false) ?: 'php';
        $cmd = '"'.$php.'" "'.base_path('artisan').'" slides:convert '.$lessonId;
        PHP_OS_FAMILY === 'Windows'
            ? pclose(popen('start "" /B '.$cmd.' >NUL 2>&1', 'r'))
            : exec("nohup $cmd >/dev/null 2>&1 &");
    }

    public function convert(LessonDeck $deck): LessonDeck
    {
        // One at a time: PowerPoint has a single instance, and LibreOffice is heavy
        return Cache::lock('slides-convert', config('slides.timeout') + 60)
            ->block(config('slides.timeout') + 60, fn () => $this->convertNow($deck));
    }

    private function convertNow(LessonDeck $deck): LessonDeck
    {
        $disk = Storage::disk('public');
        $dir = dirname($deck->path).'/slides-'.$deck->lesson_id;
        $slides = $deck->slides ?? [];
        try {
            $disk->makeDirectory($dir);
            $source = $disk->path($deck->path);
            $target = $disk->path($dir);
            $pdf = null;
            match ($this->engine()) {
                'libreoffice' => $pdf = $this->libreOffice($source, $target),
                'powerpoint' => $this->powerPoint($source, $target),
                default => throw new \RuntimeException('Tidak ada LibreOffice / PowerPoint di server.'),
            };

            $images = [];
            foreach (glob($target.'/slide-*.jpg') as $f) {
                if (preg_match('/slide-(\d+)\.jpg$/', $f, $m)) {
                    $images[(int) $m[1]] = $dir.'/'.basename($f);
                }
            }
            ksort($images);
            if (! $images && ! $pdf) {
                throw new \RuntimeException('Konversi tidak menghasilkan slide.');
            }
            $byIndex = collect($slides)->keyBy('index');
            $deck->update([
                'status' => 'ready',
                'slides' => $images
                    ? collect($images)->map(fn ($img, $n) => ['image' => $img] + ($byIndex[$n] ?? ['index' => $n, 'title' => "Slide $n", 'text' => [], 'notes' => null]))->values()->all()
                    : $slides,
                'pdf_path' => $pdf ? $dir.'/'.basename($pdf) : null,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            report($e);
            $deck->update(['status' => $slides ? 'text' : 'failed', 'error' => mb_strimwidth($e->getMessage(), 0, 1000, '…')]);
        }

        return $deck;
    }

    // ---------------------------------------------------------------- engines

    /** libreoffice | powerpoint | null */
    public function engine(): ?string
    {
        $want = config('slides.engine');
        if (in_array($want, ['auto', 'libreoffice'], true) && $this->soffice()) {
            return 'libreoffice';
        }
        if ($want === 'powerpoint' || ($want === 'auto' && app()->environment('local'))) {
            return PHP_OS_FAMILY === 'Windows' && $this->hasPowerPoint() ? 'powerpoint' : null;
        }

        return null;
    }

    private function hasPowerPoint(): bool
    {
        foreach (['ProgramFiles', 'ProgramFiles(x86)'] as $var) {
            if (($root = getenv($var)) && (glob($root.'/Microsoft Office/root/Office*/POWERPNT.EXE') || glob($root.'/Microsoft Office/Office*/POWERPNT.EXE'))) {
                return true;
            }
        }

        return false;
    }

    private function soffice(): ?string
    {
        return config('slides.soffice') ?: (new ExecutableFinder)->find('soffice', null, [
            '/usr/lib/libreoffice/program', '/opt/libreoffice/program', '/Applications/LibreOffice.app/Contents/MacOS',
            'C:\Program Files\LibreOffice\program', 'C:\Program Files (x86)\LibreOffice\program',
        ]);
    }

    private function powerPoint(string $source, string $target): void
    {
        $win = fn ($p) => str_replace('/', '\\', $p);
        Process::timeout(config('slides.timeout'))->run([
            'powershell', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass',
            '-File', $win(resource_path('scripts/pptx-to-images.ps1')), '-Source', $win($source), '-Target', $win($target),
        ])->throw();
    }

    private function libreOffice(string $source, string $target): string
    {
        // Its own profile, so it also runs next to an open LibreOffice and without a home folder
        $profile = 'file://'.(PHP_OS_FAMILY === 'Windows' ? '/' : '').str_replace(['\\', ' '], ['/', '%20'], storage_path('app/libreoffice'));
        Process::timeout(config('slides.timeout'))->run([
            $this->soffice(), "-env:UserInstallation=$profile", '--headless', '--convert-to', 'pdf', '--outdir', $target, $source,
        ])->throw();
        $pdf = $target.'/'.pathinfo($source, PATHINFO_FILENAME).'.pdf';
        if (! is_file($pdf)) {
            throw new \RuntimeException('LibreOffice tidak menghasilkan PDF.');
        }
        if ($pdftoppm = config('slides.pdftoppm') ?: (new ExecutableFinder)->find('pdftoppm')) {
            // Without images the viewer still has the PDF
            Process::timeout(config('slides.timeout'))->run([$pdftoppm, '-jpeg', '-scale-to-x', '1600', '-scale-to-y', '-1', $pdf, $target.'/slide']);
        }

        return $pdf;
    }

    // ---------------------------------------------------------------- PPTX text

    /** [{index, image: null, title, text[], notes}] in presentation order; [] when it cannot be read (.ppt). */
    public function readSlides(string $file): array
    {
        $zip = new \ZipArchive;
        if (! preg_match('/\.pptx$/i', $file) || $zip->open($file, \ZipArchive::RDONLY) !== true) {
            return [];
        }
        try {
            $pres = $this->xml($zip, 'ppt/presentation.xml');
            $rels = $this->rels($zip, 'ppt/_rels/presentation.xml.rels');
            $out = [];
            foreach ($pres?->xpath('//p:sldIdLst/p:sldId') ?: [] as $id) {
                if (count($out) >= self::MAX_SLIDES) {
                    break;
                }
                $n = count($out) + 1;
                $name = basename($rels[(string) $id->attributes(self::NS_REL)['id']]['target'] ?? '');
                [$title, $text] = $this->slideText($this->xml($zip, "ppt/slides/$name"));
                $title = $title ?: (array_shift($text) ?? "Slide $n");
                $notes = null;
                foreach ($this->rels($zip, "ppt/slides/_rels/$name.rels") as $r) {
                    if (str_ends_with($r['type'], '/notesSlide')) {
                        $notes = $this->notes($this->xml($zip, 'ppt/notesSlides/'.basename($r['target'])));
                    }
                }
                $out[] = ['index' => $n, 'image' => null, 'title' => $title, 'text' => $text, 'notes' => $notes];
            }

            return $out;
        } catch (\Throwable $e) {
            report($e);

            return [];
        } finally {
            $zip->close();
        }
    }

    private function xml(\ZipArchive $zip, string $name): ?\SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if (! $stat || $stat['size'] > self::MAX_XML) {
            return null;
        }
        $xml = simplexml_load_string($zip->getFromName($name), \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($xml === false) { // not "! $xml": an element with only prefixed children is falsy
            return null;
        }
        $xml->registerXPathNamespace('p', 'http://schemas.openxmlformats.org/presentationml/2006/main');
        $xml->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');

        return $xml;
    }

    /** rId => [target, type] */
    private function rels(\ZipArchive $zip, string $name): array
    {
        $out = [];
        // By local name: some tools write <ns0:Relationship>
        foreach ($this->xml($zip, $name)?->xpath('//*[local-name()="Relationship"]') ?: [] as $r) {
            $out[(string) $r['Id']] = ['target' => (string) $r['Target'], 'type' => (string) $r['Type']];
        }

        return $out;
    }

    /** One string per paragraph. */
    private function paragraphs(?\SimpleXMLElement $xml, string $path): array
    {
        $lines = [];
        foreach ($xml?->xpath($path) ?: [] as $p) {
            $p->registerXPathNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
            $line = trim(preg_replace('/\s+/u', ' ', implode('', array_map('strval', $p->xpath('.//a:t') ?: []))));
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    private function slideText(?\SimpleXMLElement $xml): array
    {
        $judul = 'p:nvSpPr/p:nvPr/p:ph[@type="title" or @type="ctrTitle"]';
        $title = implode(' ', $this->paragraphs($xml, "//p:sp[$judul]//a:p"));
        $text = $this->paragraphs($xml, "//a:p[not(ancestor::p:sp[$judul])]");

        return [mb_strimwidth($title, 0, 200, '…'), array_map(fn ($t) => mb_strimwidth($t, 0, 500, '…'), array_slice($text, 0, 40))];
    }

    private function notes(?\SimpleXMLElement $xml): ?string
    {
        $lines = $this->paragraphs($xml, '//p:sp[p:nvSpPr/p:nvPr/p:ph[@type="body"]]//a:p');

        return $lines ? mb_strimwidth(implode("\n", $lines), 0, 4000, '…') : null;
    }
}
