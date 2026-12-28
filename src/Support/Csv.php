<?php

namespace Yuupenguin\BidRightPriceTable\Support;

final class Csv
{
    private const ALIASES = [
        'item' => ['item', 'name', 'title', 'description_item'],
        'description' => ['description', 'details', 'note', 'notes'],
        'unit' => ['unit', 'uom'],
        'quantity' => ['quantity', 'qty', 'amount'],
        'unit_price' => ['unit_price', 'unit price', 'price', 'rate'],
        'tax_rate' => ['tax_rate', 'tax rate', 'tax', 'vat', 'vat_rate'],
    ];

    /** @return array{rows: array, errors: array<int,string>} */
    public static function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $lines = preg_split('/\r\n|\r|\n/', trim($csv));
        if (! $lines || trim($lines[0]) === '') {
            return ['rows' => [], 'errors' => ['CSV is empty.']];
        }
        $delimiter = self::detectDelimiter($lines[0]);
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $header = fgetcsv($stream, 0, $delimiter, '"', '\\');
        if (! $header) {
            fclose($stream);
            return ['rows' => [], 'errors' => ['CSV header could not be read.']];
        }
        $map = [];
        foreach ($header as $index => $name) {
            $key = strtolower(trim((string) $name));
            foreach (self::ALIASES as $field => $aliases) {
                if (in_array($key, $aliases, true)) {
                    $map[$field] = $index;
                }
            }
        }
        if (! isset($map['item']) && ! isset($map['unit_price'])) {
            fclose($stream);
            return ['rows' => [], 'errors' => ['CSV must include an item or unit_price column.']];
        }

        $rows = [];
        $errors = [];
        $line = 1;
        while (($record = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $line++;
            if (count(array_filter($record, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $get = fn (string $field) => isset($map[$field]) ? trim((string) ($record[$map[$field]] ?? '')) : '';
            $quantityRaw = $get('quantity');
            $priceRaw = $get('unit_price');
            $taxRaw = $get('tax_rate');
            foreach (['quantity' => $quantityRaw, 'unit_price' => $priceRaw, 'tax_rate' => $taxRaw] as $field => $raw) {
                if ($raw !== '' && ! is_numeric(str_replace([',', ' '], '', $raw))) {
                    $errors[] = "Line {$line}: {$field} is not a number.";
                }
            }
            $rows[] = [
                'item' => $get('item'),
                'description' => $get('description'),
                'unit' => $get('unit'),
                'quantity' => $quantityRaw === '' ? 1 : (float) str_replace([',', ' '], '', $quantityRaw),
                'unit_price' => $priceRaw === '' ? 0 : (float) str_replace([',', ' '], '', $priceRaw),
                'tax_rate' => $taxRaw === '' ? null : (float) str_replace([',', ' '], '', $taxRaw),
            ];
            if (count($rows) >= 500) {
                $errors[] = 'Only the first 500 rows were imported.';
                break;
            }
        }
        fclose($stream);
        return ['rows' => $rows, 'errors' => $errors];
    }

    public static function export(array $table): string
    {
        $calculated = PriceTable::calculate($table);
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['item', 'description', 'unit', 'quantity', 'unit_price', 'tax_rate', 'line_total'], ',', '"', '\\');
        foreach ($calculated['rows'] as $row) {
            fputcsv($stream, [
                self::escapeFormula($row['item']),
                self::escapeFormula($row['description']),
                self::escapeFormula($row['unit']),
                $row['quantity'],
                $row['unit_price'],
                $row['tax_rate'] ?? '',
                $row['line_total'],
            ], ',', '"', '\\');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return $csv === false ? '' : $csv;
    }

    private static function detectDelimiter(string $header): string
    {
        $counts = [',' => substr_count($header, ','), ';' => substr_count($header, ';'), "\t" => substr_count($header, "\t")];
        arsort($counts);
        return (string) array_key_first($counts);
    }

    private static function escapeFormula(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
