<?php

namespace Yuupenguin\BidRightPriceTable\Support;

final class PriceTable
{
    public static function normalize($value, array $config = []): array
    {
        $value = is_array($value) ? $value : [];
        $currency = strtoupper(trim((string) ($value['currency'] ?? $config['currency'] ?? 'USD')));
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            $currency = 'USD';
        }
        $decimals = $value['decimals'] ?? $config['decimals'] ?? ($currency === 'JPY' ? 0 : 2);
        $decimals = max(0, min(4, (int) $decimals));
        $discountType = ($value['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';

        $rows = [];
        foreach ((array) ($value['rows'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $item = self::text($row['item'] ?? '', 200);
            $description = self::text($row['description'] ?? '', 500);
            $unit = self::text($row['unit'] ?? '', 50);
            $quantity = self::number($row['quantity'] ?? 1, 0, 1000000);
            $unitPrice = self::number($row['unit_price'] ?? 0, 0, 1000000000);
            $taxRate = array_key_exists('tax_rate', $row) && $row['tax_rate'] !== null && $row['tax_rate'] !== ''
                ? self::number($row['tax_rate'], 0, 100)
                : null;
            if ($item === '' && $description === '' && $unit === '' && $unitPrice == 0) {
                continue;
            }
            $rows[] = [
                'item' => $item,
                'description' => $description,
                'unit' => $unit,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tax_rate' => $taxRate,
            ];
            if (count($rows) >= 500) {
                break;
            }
        }

        return [
            'currency' => $currency,
            'locale' => self::text($value['locale'] ?? $config['locale'] ?? 'en-US', 20) ?: 'en-US',
            'decimals' => $decimals,
            'tax_rate' => self::number($value['tax_rate'] ?? $config['tax_rate'] ?? 0, 0, 100),
            'tax_inclusive' => (bool) ($value['tax_inclusive'] ?? false),
            'discount_type' => $discountType,
            'discount_value' => self::number(
                $value['discount_value'] ?? 0,
                0,
                $discountType === 'percent' ? 100 : 1000000000
            ),
            'rows' => $rows,
        ];
    }

    public static function calculate($value, array $config = []): array
    {
        $table = self::normalize($value, $config);
        $decimals = $table['decimals'];
        $rows = [];
        $subtotal = 0.0;

        foreach ($table['rows'] as $row) {
            $lineTotal = self::round($row['quantity'] * $row['unit_price'], $decimals);
            $row['line_total'] = $lineTotal;
            $row['effective_tax_rate'] = $row['tax_rate'] ?? $table['tax_rate'];
            $rows[] = $row;
            $subtotal += $lineTotal;
        }
        $subtotal = self::round($subtotal, $decimals);

        $discount = $table['discount_type'] === 'percent'
            ? self::round($subtotal * $table['discount_value'] / 100, $decimals)
            : self::round(min($subtotal, $table['discount_value']), $decimals);
        $discount = min($subtotal, $discount);
        $afterDiscount = self::round($subtotal - $discount, $decimals);

        $tax = 0.0;
        foreach ($rows as $row) {
            $share = $subtotal > 0 ? $row['line_total'] / $subtotal : 0;
            $taxable = $row['line_total'] - ($discount * $share);
            $rate = $row['effective_tax_rate'] / 100;
            $tax += $table['tax_inclusive']
                ? $taxable - ($taxable / (1 + $rate))
                : $taxable * $rate;
        }
        $tax = self::round($tax, $decimals);
        $total = $table['tax_inclusive']
            ? $afterDiscount
            : self::round($afterDiscount + $tax, $decimals);

        foreach ($rows as &$row) {
            $row['quantity_formatted'] = self::formatNumber($row['quantity'], $table['locale'], 4);
            $row['unit_price_formatted'] = self::formatMoney($row['unit_price'], $table);
            $row['line_total_formatted'] = self::formatMoney($row['line_total'], $table);
        }
        unset($row);

        return array_merge($table, [
            'rows' => $rows,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => $total,
            'subtotal_formatted' => self::formatMoney($subtotal, $table),
            'discount_formatted' => self::formatMoney($discount, $table),
            'tax_formatted' => self::formatMoney($tax, $table),
            'total_formatted' => self::formatMoney($total, $table),
            'is_empty' => count($rows) === 0,
        ]);
    }

    public static function formatMoney(float $amount, array $table): string
    {
        $decimals = (int) ($table['decimals'] ?? 2);
        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter($table['locale'] ?? 'en-US', \NumberFormatter::CURRENCY);
            $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
            $formatted = $formatter->formatCurrency($amount, $table['currency'] ?? 'USD');
            if ($formatted !== false) {
                return $formatted;
            }
        }
        return ($table['currency'] ?? 'USD').' '.number_format($amount, $decimals, '.', ',');
    }

    public static function formatNumber(float $number, string $locale = 'en-US', int $maxDecimals = 4): string
    {
        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
            $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 0);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $maxDecimals);
            $formatted = $formatter->format($number);
            if ($formatted !== false) {
                return $formatted;
            }
        }
        return rtrim(rtrim(number_format($number, $maxDecimals, '.', ','), '0'), '.');
    }

    private static function text($value, int $max): string
    {
        $text = trim(is_scalar($value) ? (string) $value : '');
        return function_exists('mb_substr') ? mb_substr($text, 0, $max) : substr($text, 0, $max);
    }

    private static function number($value, float $min, float $max): float
    {
        if (is_string($value)) {
            $value = str_replace([',', ' '], '', trim($value));
        }
        $number = is_numeric($value) ? (float) $value : 0.0;
        if (! is_finite($number)) {
            $number = 0.0;
        }
        return max($min, min($max, $number));
    }

    private static function round(float $number, int $decimals): float
    {
        return round($number, $decimals, PHP_ROUND_HALF_UP);
    }
}
