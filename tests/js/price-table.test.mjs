import assert from 'node:assert/strict';
import test from 'node:test';
import { calculateTable, exportCsv, parseCsv } from '../../resources/js/price-table.js';

test('basic tax total matches PHP vectors', () => {
  const result = calculateTable({
    currency: 'USD', locale: 'en-US', tax_rate: 10,
    rows: [
      { item: 'Design', unit: 'hour', quantity: 2, unit_price: 75 },
      { item: 'Hosting', unit: 'month', quantity: 1, unit_price: 50 },
    ],
  });
  assert.equal(result.subtotal, 200);
  assert.equal(result.tax, 20);
  assert.equal(result.total, 220);
});

test('percent discount applies before tax', () => {
  const result = calculateTable({
    tax_rate: 10, discount_type: 'percent', discount_value: 10,
    rows: [{ item: 'A', quantity: 1, unit_price: 100 }],
  });
  assert.equal(result.discount, 10);
  assert.equal(result.tax, 9);
  assert.equal(result.total, 99);
});

test('tax inclusive extracts tax', () => {
  const result = calculateTable({
    tax_rate: 10, tax_inclusive: true,
    rows: [{ item: 'A', quantity: 1, unit_price: 110 }],
  });
  assert.equal(result.tax, 10);
  assert.equal(result.total, 110);
});

test('JPY defaults to zero decimals', () => {
  const result = calculateTable({
    currency: 'JPY', locale: 'ja-JP', tax_rate: 10,
    rows: [{ item: '作業', quantity: 3, unit_price: 3333 }],
  });
  assert.equal(result.decimals, 0);
  assert.equal(result.total, 10999);
});

test('CSV import handles BOM, quotes and aliases', () => {
  const parsed = parseCsv('\uFEFFitem,description,unit,quantity,unit_price,tax_rate\r\n"Design, phase 1","Say ""hello""",hour,2,75,\r\n');
  assert.equal(parsed.rows.length, 1);
  assert.equal(parsed.rows[0].item, 'Design, phase 1');
  assert.equal(parsed.rows[0].description, 'Say "hello"');
  assert.equal(parsed.rows[0].tax_rate, null);
  const semi = parseCsv('name;qty;price\nA;2;10\n');
  assert.equal(semi.rows[0].unit_price, 10);
});

test('CSV export escapes formulas and round-trips', () => {
  const exported = exportCsv({ rows: [{ item: '=SUM(A1:A2)', quantity: 2, unit_price: 10 }] });
  assert.match(exported, /'=SUM/);
  assert.equal(parseCsv(exported).rows[0].unit_price, 10);
});

test('invalid input is clamped', () => {
  const result = calculateTable({
    currency: 'xx', tax_rate: 999,
    rows: [{ item: 'A', quantity: -5, unit_price: 'abc' }],
  });
  assert.equal(result.currency, 'USD');
  assert.equal(result.rows[0].quantity, 0);
  assert.equal(result.rows[0].unit_price, 0);
});

test('blank row with quantity 1 is dropped', () => {
  const result = calculateTable({ rows: [{ item: '', description: '', unit: '', quantity: 1, unit_price: 0 }] });
  assert.equal(result.is_empty, true);
});

test('semicolon CSV uses decimal comma', () => {
  const parsed = parseCsv('item;quantity;unit_price\nA;1,5;10,50\n');
  assert.equal(parsed.rows[0].quantity, 1.5);
  assert.equal(parsed.rows[0].unit_price, 10.5);
});

test('half-cent rounding is half-up', () => {
  const result = calculateTable({ rows: [{ item: 'A', quantity: 1, unit_price: 2.135 }] });
  assert.equal(result.total, 2.14);
});

test('export starts with BOM for Excel', () => {
  assert.equal(exportCsv({ rows: [{ item: 'A', quantity: 1, unit_price: 1 }] }).charCodeAt(0), 0xFEFF);
});
