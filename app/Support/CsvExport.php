<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streamed CSV that opens cleanly in Excel: UTF-8 BOM, ";" separator (Indonesian locale), safe cells. */
class CsvExport
{
    /**
     * @param  iterable<array>  $rows  read while streaming, so pass a generator / lazy collection for big exports
     */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'cell'], $row), ';', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /** Text that a spreadsheet would run as a formula gets a leading apostrophe. Real numbers stay numbers. */
    public static function cell(mixed $v): mixed
    {
        return is_string($v) && preg_match('/^\s*[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}
