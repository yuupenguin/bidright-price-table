<?php
require __DIR__.'/../src/Support/PriceTable.php';
require __DIR__.'/../src/Support/Csv.php';

use Yuupenguin\BidRightPriceTable\Support\Csv;
use Yuupenguin\BidRightPriceTable\Support\PriceTable;

$failures = 0;
$count = 0;
function check(string $name, $actual, $expected): void {
    global $failures, $count;
    $count++;
    if ($actual !== $expected) {
        $failures++;
        fwrite(STDERR, "FAIL {$name}: expected ".var_export($expected, true).", got ".var_export($actual, true)."\n");
    } else {
        echo "ok {$name}\n";
    }
}
function near(string $name, float $actual, float $expected): void {
    check($name, round($actual, 2), round($expected, 2));
}

$basic = PriceTable::calculate([
    'currency' => 'USD', 'locale' => 'en-US', 'tax_rate' => 10,
    'rows' => [
        ['item' => 'Design', 'unit' => 'hour', 'quantity' => 2, 'unit_price' => 75],
        ['item' => 'Hosting', 'unit' => 'month', 'quantity' => 1, 'unit_price' => 50],
    ],
]);
near('basic subtotal', $basic['subtotal'], 200);
near('basic tax', $basic['tax'], 20);
near('basic total', $basic['total'], 220);
check('basic formatted', str_contains($basic['total_formatted'], '220'), true);

$discount = PriceTable::calculate([
    'tax_rate' => 10, 'discount_type' => 'percent', 'discount_value' => 10,
    'rows' => [['item' => 'A', 'quantity' => 1, 'unit_price' => 100]],
]);
near('percent discount', $discount['discount'], 10);
near('discount tax', $discount['tax'], 9);
near('discount total', $discount['total'], 99);

$fixed = PriceTable::calculate([
    'discount_type' => 'fixed', 'discount_value' => 999,
    'rows' => [['item' => 'A', 'quantity' => 1, 'unit_price' => 40]],
]);
near('fixed discount capped', $fixed['discount'], 40);
near('fixed total zero', $fixed['total'], 0);

$inclusive = PriceTable::calculate([
    'tax_rate' => 10, 'tax_inclusive' => true,
    'rows' => [['item' => 'A', 'quantity' => 1, 'unit_price' => 110]],
]);
near('inclusive tax extracted', $inclusive['tax'], 10);
near('inclusive total', $inclusive['total'], 110);

$mixed = PriceTable::calculate([
    'tax_rate' => 10,
    'rows' => [
        ['item' => 'Taxed', 'quantity' => 1, 'unit_price' => 100, 'tax_rate' => 20],
        ['item' => 'Exempt', 'quantity' => 1, 'unit_price' => 100, 'tax_rate' => 0],
    ],
]);
near('per-row tax', $mixed['tax'], 20);
near('per-row total', $mixed['total'], 220);

$jpy = PriceTable::calculate([
    'currency' => 'JPY', 'locale' => 'ja-JP', 'tax_rate' => 10,
    'rows' => [['item' => '作業', 'quantity' => 3, 'unit_price' => 3333]],
]);
check('jpy decimals', $jpy['decimals'], 0);
near('jpy total rounded', $jpy['total'], 10999);

$empty = PriceTable::calculate(null);
check('empty is_empty', $empty['is_empty'], true);
near('empty total', $empty['total'], 0);

$bad = PriceTable::calculate([
    'currency' => 'xx', 'tax_rate' => 999, 'discount_value' => 999,
    'rows' => [['item' => 'A', 'quantity' => -5, 'unit_price' => 'abc']],
]);
check('bad currency fallback', $bad['currency'], 'USD');
near('bad quantity clamped', $bad['rows'][0]['quantity'], 0);
near('bad price zero', $bad['rows'][0]['unit_price'], 0);

$parsed = Csv::parse("\xEF\xBB\xBFitem,description,unit,quantity,unit_price,tax_rate\r\n\"Design, phase 1\",\"Say \"\"hello\"\"\",hour,2,75,\r\nHosting,,month,1,50,0\r\n");
check('csv rows', count($parsed['rows']), 2);
check('csv quoted item', $parsed['rows'][0]['item'], 'Design, phase 1');
check('csv quoted description', $parsed['rows'][0]['description'], 'Say "hello"');
check('csv empty tax null', $parsed['rows'][0]['tax_rate'], null);
check('csv zero tax kept', $parsed['rows'][1]['tax_rate'], 0.0);

$semi = Csv::parse("name;qty;price\nA;2;10\n");
check('semicolon alias rows', count($semi['rows']), 1);
near('semicolon price', $semi['rows'][0]['unit_price'], 10);

$badCsv = Csv::parse("foo,bar\n1,2\n");
check('bad csv rejected', $badCsv['rows'], []);
check('bad csv error', count($badCsv['errors']) > 0, true);

$exported = Csv::export([
    'rows' => [['item' => '=SUM(A1:A2)', 'quantity' => 2, 'unit_price' => 10]],
]);
check('export formula escaped', str_contains($exported, "'=SUM"), true);
$roundTrip = Csv::parse($exported);
check('export round trip rows', count($roundTrip['rows']), 1);
near('export round trip price', $roundTrip['rows'][0]['unit_price'], 10);

$blank = PriceTable::calculate(['rows' => [['item' => '', 'quantity' => 1, 'unit_price' => 0]]]);
check('blank row dropped', $blank['is_empty'], true);
$euro = Csv::parse("item;quantity;unit_price\nA;1,5;10,50\n");
near('decimal comma quantity', $euro['rows'][0]['quantity'], 1.5);
near('decimal comma price', $euro['rows'][0]['unit_price'], 10.5);
check('export BOM', str_starts_with($exported, "\xEF\xBB\xBF"), true);

echo "\n{$count} checks, {$failures} failures\n";
exit($failures ? 1 : 0);
