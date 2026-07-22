<?php

namespace App\Services\AdminImportExport;

use Symfony\Component\HttpFoundation\StreamedResponse;

final class Csv
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            // UTF-8 BOM for Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{headers: list<string>, rows: list<array<string, string>>}
     */
    public static function parse(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException('Could not read uploaded file.');
        }

        $first = fgets($handle);
        if ($first === false) {
            fclose($handle);

            return ['headers' => [], 'rows' => []];
        }

        $first = self::stripBom($first);
        rewind($handle);
        if (str_starts_with($first, "\xEF\xBB\xBF")) {
            fseek($handle, 3);
        }

        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);

            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map(fn ($h) => trim((string) $h), $headers);
        $rows = [];
        $line = 1;
        while (($data = fgetcsv($handle)) !== false) {
            $line++;
            if ($data === [null] || $data === []) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $i => $header) {
                if ($header === '') {
                    continue;
                }
                $assoc[$header] = isset($data[$i]) ? trim((string) $data[$i]) : '';
            }
            if (self::rowIsEmpty($assoc)) {
                continue;
            }
            $assoc['_csv_line'] = (string) $line;
            $rows[] = $assoc;
        }

        fclose($handle);

        return ['headers' => $headers, 'rows' => $rows];
    }

    private static function stripBom(string $line): string
    {
        if (str_starts_with($line, "\xEF\xBB\xBF")) {
            return substr($line, 3);
        }

        return $line;
    }

    /**
     * @param  array<string, string>  $row
     */
    private static function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== '') {
                return false;
            }
        }

        return true;
    }

    public static function boolValue(string $value): bool
    {
        $v = strtolower(trim($value));

        return in_array($v, ['1', 'true', 'yes', 'on'], true);
    }
}
