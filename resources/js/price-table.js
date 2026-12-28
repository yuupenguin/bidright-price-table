const clamp = (value, min, max) => {
  const number = Number(String(value ?? '').replace(/[,\s]/g, ''));
  return Number.isFinite(number) ? Math.min(max, Math.max(min, number)) : 0;
};
const round = (value, decimals) => {
  const factor = 10 ** decimals;
  const scaled = value * factor;
  return (Math.sign(scaled) * Math.round(Math.abs(scaled) + 1e-9)) / factor;
};
export function parseNumber(raw, delimiter = ',') {
  let text = String(raw ?? '').trim().replace(/[%\s]/g, '').replace(/^[$¥€£]/, '');
  if (!text) return NaN;
  if (delimiter !== ',') {
    if (text.includes(',') && text.includes('.')) {
      text = text.lastIndexOf(',') > text.lastIndexOf('.')
        ? text.replaceAll('.', '').replace(',', '.')
        : text.replaceAll(',', '');
    } else if (text.includes(',')) {
      text = text.replace(',', '.');
    }
  } else {
    text = text.replaceAll(',', '');
  }
  return /^-?\d+(\.\d+)?$/.test(text) ? Number(text) : NaN;
}

export function normalizeTable(value = {}, config = {}) {
  const currency = /^[A-Z]{3}$/.test(String(value.currency || config.currency || 'USD').toUpperCase())
    ? String(value.currency || config.currency || 'USD').toUpperCase() : 'USD';
  const decimals = Math.min(4, Math.max(0, Math.trunc(Number(value.decimals ?? config.decimals ?? (currency === 'JPY' ? 0 : 2)) || 0)));
  const discountType = value.discount_type === 'fixed' ? 'fixed' : 'percent';
  const rows = (Array.isArray(value.rows) ? value.rows : []).slice(0, 500).map((row) => ({
    item: String(row?.item ?? '').trim().slice(0, 200),
    description: String(row?.description ?? '').trim().slice(0, 500),
    unit: String(row?.unit ?? '').trim().slice(0, 50),
    quantity: clamp(row?.quantity ?? 1, 0, 1000000),
    unit_price: clamp(row?.unit_price ?? 0, 0, 1000000000),
    tax_rate: row?.tax_rate === null || row?.tax_rate === undefined || row?.tax_rate === ''
      ? null : clamp(row.tax_rate, 0, 100),
  })).filter((row) => row.item || row.description || row.unit || row.unit_price);
  return {
    currency,
    locale: String(value.locale || config.locale || 'en-US').slice(0, 20),
    decimals,
    tax_rate: clamp(value.tax_rate ?? config.tax_rate ?? 0, 0, 100),
    tax_inclusive: Boolean(value.tax_inclusive),
    discount_type: discountType,
    discount_value: clamp(value.discount_value ?? 0, 0, discountType === 'percent' ? 100 : 1000000000),
    rows,
  };
}

export function calculateTable(value = {}, config = {}) {
  const table = normalizeTable(value, config);
  const rows = table.rows.map((row) => ({
    ...row,
    line_total: round(row.quantity * row.unit_price, table.decimals),
    effective_tax_rate: row.tax_rate ?? table.tax_rate,
  }));
  const subtotal = round(rows.reduce((sum, row) => sum + row.line_total, 0), table.decimals);
  let discount = table.discount_type === 'percent'
    ? round(subtotal * table.discount_value / 100, table.decimals)
    : round(Math.min(subtotal, table.discount_value), table.decimals);
  discount = Math.min(subtotal, discount);
  const afterDiscount = round(subtotal - discount, table.decimals);
  let tax = 0;
  for (const row of rows) {
    const taxable = row.line_total - discount * (subtotal > 0 ? row.line_total / subtotal : 0);
    const rate = row.effective_tax_rate / 100;
    tax += table.tax_inclusive ? taxable - taxable / (1 + rate) : taxable * rate;
  }
  tax = round(tax, table.decimals);
  const total = table.tax_inclusive ? afterDiscount : round(afterDiscount + tax, table.decimals);
  return { ...table, rows, subtotal, discount, tax, total, is_empty: rows.length === 0 };
}

export function formatMoney(amount, table) {
  try {
    return new Intl.NumberFormat(table.locale || 'en-US', {
      style: 'currency', currency: table.currency || 'USD',
      minimumFractionDigits: table.decimals ?? 2, maximumFractionDigits: table.decimals ?? 2,
    }).format(amount);
  } catch {
    return `${table.currency || 'USD'} ${Number(amount).toFixed(table.decimals ?? 2)}`;
  }
}

const aliases = {
  item: ['item', 'name', 'title', 'description_item', '品目', '項目'], description: ['description', 'details', 'note', 'notes', '説明', '備考'],
  unit: ['unit', 'uom', '単位'], quantity: ['quantity', 'qty', '数量'],
  unit_price: ['unit_price', 'unit price', 'price', 'rate', '単価', '価格'],
  tax_rate: ['tax_rate', 'tax rate', 'tax', 'vat', 'vat_rate', '税率'],
};

export function parseCsv(text) {
  let clean = String(text || '').replace(/^\uFEFF/, '').trim();
  if (/^sep=./i.test(clean)) clean = clean.split(/\r\n|\r|\n/).slice(1).join('\n');
  if (!clean) return { rows: [], errors: ['CSV is empty.'] };
  const firstLine = clean.split(/\r\n|\r|\n/)[0];
  const delimiter = [',', ';', '\t'].sort((a, b) => firstLine.split(b).length - firstLine.split(a).length)[0];
  const records = [];
  let record = [], field = '', quoted = false;
  for (let i = 0; i < clean.length; i++) {
    const char = clean[i];
    if (quoted) {
      if (char === '"' && clean[i + 1] === '"') { field += '"'; i++; }
      else if (char === '"') quoted = false;
      else field += char;
    } else if (char === '"') quoted = true;
    else if (char === delimiter) { record.push(field); field = ''; }
    else if (char === '\n' || char === '\r') {
      if (char === '\r' && clean[i + 1] === '\n') i++;
      record.push(field); records.push(record); record = []; field = '';
    } else field += char;
  }
  record.push(field); records.push(record);
  const header = records.shift().map((name) => name.trim().toLowerCase());
  const map = {};
  header.forEach((name, index) => {
    for (const [fieldName, names] of Object.entries(aliases)) if (names.includes(name)) map[fieldName] = index;
  });
  if (map.item === undefined && map.unit_price === undefined) {
    return { rows: [], errors: ['CSV must include an item or unit_price column.'] };
  }
  const errors = [];
  const rows = [];
  records.forEach((values, index) => {
    if (values.every((value) => !String(value).trim())) return;
    if (rows.length >= 500) {
      if (!errors.includes('Only the first 500 rows were imported.')) errors.push('Only the first 500 rows were imported.');
      return;
    }
    const get = (fieldName) => map[fieldName] === undefined ? '' : String(values[map[fieldName]] ?? '').trim();
    for (const fieldName of ['quantity', 'unit_price', 'tax_rate']) {
      const raw = get(fieldName);
      if (raw && !Number.isFinite(parseNumber(raw, delimiter))) errors.push(`Line ${index + 2}: ${fieldName} is not a number.`);
    }
    rows.push({
      item: get('item'), description: get('description'), unit: get('unit'),
      quantity: get('quantity') === '' ? 1 : clamp(parseNumber(get('quantity'), delimiter), 0, 1000000),
      unit_price: clamp(parseNumber(get('unit_price'), delimiter), 0, 1000000000),
      tax_rate: get('tax_rate') === '' ? null : clamp(parseNumber(get('tax_rate'), delimiter), 0, 100),
    });
  });
  return { rows, errors };
}

const csvCell = (value) => {
  let text = String(value ?? '');
  if (/^[=+\-@\t\r]/.test(text)) text = `'${text}`;
  return /[",\r\n]/.test(text) ? `"${text.replaceAll('"', '""')}"` : text;
};

export function exportCsv(value) {
  const table = calculateTable(value);
  const lines = [['item', 'description', 'unit', 'quantity', 'unit_price', 'tax_rate', 'line_total'].join(',')];
  for (const row of table.rows) {
    lines.push([row.item, row.description, row.unit, row.quantity, row.unit_price, row.tax_rate ?? '', row.line_total].map(csvCell).join(','));
  }
  return `\uFEFF${lines.join('\r\n')}\r\n`;
}
