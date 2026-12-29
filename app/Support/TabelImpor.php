<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** Reads a small CSV/XLSX/XLS (or pasted text) into rows keyed by a normalised header. */
class TabelImpor
{
    public const MAKS_BARIS = 1000;

    /** @return array<int, array<int, string>> */
    public static function file(UploadedFile $f): array
    {
        $ext = strtolower($f->getClientOriginalExtension());
        if (in_array($ext, ['csv', 'txt'], true)) {
            return self::teks((string) file_get_contents($f->getRealPath()));
        }
        try {
            $reader = IOFactory::createReader($ext === 'xls' ? 'Xls' : 'Xlsx');
            $reader->setReadDataOnly(true);
            $info = $reader->listWorksheetInfo($f->getRealPath())[0] ?? null;
            if (! $info || $info['totalRows'] > self::MAKS_BARIS + 1 || $info['totalColumns'] > 60) {
                self::gagal('Isi sheet pertama maksimal '.self::MAKS_BARIS.' baris dan 60 kolom.');
            }
            $reader->setLoadSheetsOnly($info['worksheetName']);
            $rows = $reader->load($f->getRealPath())->getActiveSheet()->toArray(null, false, false, false);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            self::gagal('File tidak bisa dibaca. Simpan ulang sebagai .xlsx atau .csv.');
        }

        return self::bersih($rows);
    }

    /** CSV with ";", "," or tab, with or without BOM; also text pasted from a spreadsheet. */
    public static function teks(string $s): array
    {
        if (str_starts_with($s, "\xFF\xFE")) {
            $s = mb_convert_encoding(substr($s, 2), 'UTF-8', 'UTF-16LE');
        }
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s);
        if (! mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
        }
        $awal = strtok($s, "\r\n") ?: '';
        $pemisah = collect([';', "\t", ','])->sortByDesc(fn ($d) => substr_count($awal, $d))->first();
        $h = fopen('php://temp', 'r+');
        fwrite($h, $s);
        rewind($h);
        $rows = [];
        while (($r = fgetcsv($h, null, $pemisah, '"', '')) !== false) {
            $rows[] = $r;
            if (count($rows) > self::MAKS_BARIS + 1) {
                self::gagal('Maksimal '.self::MAKS_BARIS.' baris sekali impor.');
            }
        }

        return self::bersih($rows);
    }

    private static function bersih(array $rows): array
    {
        // The leading apostrophe is what our own CSV export puts before =, +, - and @
        $sel = fn ($v) => preg_replace("/^'(?=[=+\-@])/", '', trim((string) (is_float($v) && floor($v) === $v ? (int) $v : $v)));

        return array_values(array_filter(array_map(fn ($r) => array_map($sel, $r), $rows), fn ($r) => implode('', $r) !== ''));
    }

    public static function kunci(string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($s));
    }

    /**
     * Rows keyed by field name. $alias: ['nama' => ['nama', 'namasiswa'], ...] (normalised headers).
     *
     * @return array<int, array<string, string>> index = line number in the file
     */
    public static function bernama(array $rows, array $alias): array
    {
        $kolom = [];
        foreach ($rows[0] ?? [] as $i => $h) {
            foreach ($alias as $nama => $daftar) {
                if (in_array(self::kunci($h), $daftar, true) && ! in_array($nama, $kolom, true)) {
                    $kolom[$i] = $nama;
                }
            }
        }
        $out = [];
        foreach (array_slice($rows, 1) as $n => $r) {
            $out[$n + 2] = [];
            foreach ($kolom as $i => $nama) {
                $out[$n + 2][$nama] = $r[$i] ?? '';
            }
        }

        return $out;
    }

    public static function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['file' => [$pesan]]);
    }
}
