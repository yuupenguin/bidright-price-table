<script setup>
import { computed, reactive, ref } from 'vue';
import { Fieldtype } from '@statamic/cms';
import { calculateTable, exportCsv, formatMoney, normalizeTable, parseCsv } from '../../price-table.js';

const emit = defineEmits(Fieldtype.emits);
const props = defineProps(Fieldtype.props);
const { expose, update, isReadOnly } = Fieldtype.use(emit, props);
defineExpose(expose);

const message = ref('');
// Draft keeps raw keystrokes (trailing spaces, partial numbers) intact;
// only the normalized value is emitted to Statamic.
const draft = reactive((() => {
  const normalized = normalizeTable(props.value || {}, props.config || {});
  if (!normalized.rows.length) normalized.rows.push(blankRow());
  return normalized;
})());
const table = computed(() => draft);
const totals = computed(() => calculateTable(table.value));

function blankRow() {
  return { item: '', description: '', unit: '', quantity: 1, unit_price: 0, tax_rate: null };
}
function commit(next) {
  Object.assign(draft, next);
  if (!draft.rows.length) draft.rows.push(blankRow());
  update(normalizeTable(draft, props.config || {}));
}
function setField(field, value) {
  const next = { ...table.value, [field]: value };
  if (field === 'currency') next.decimals = String(value).toUpperCase() === 'JPY' ? 0 : 2;
  commit(next);
}
function setRow(index, field, value) {
  const rows = table.value.rows.map((row, i) => i === index ? { ...row, [field]: value } : row);
  commit({ ...table.value, rows });
}
function addRow() {
  commit({ ...table.value, rows: [...table.value.rows, blankRow()] });
}
function removeRow(index) {
  const rows = table.value.rows.filter((_, i) => i !== index);
  commit({ ...table.value, rows: rows.length ? rows : [blankRow()] });
}
function moveRow(index, direction) {
  const target = index + direction;
  if (target < 0 || target >= table.value.rows.length) return;
  const rows = [...table.value.rows];
  [rows[index], rows[target]] = [rows[target], rows[index]];
  commit({ ...table.value, rows });
}
async function importCsv(event) {
  const file = event.target.files?.[0];
  event.target.value = '';
  if (!file) return;
  if (file.size > 2 * 1024 * 1024) {
    message.value = 'CSV file is too large (2 MB limit).';
    return;
  }
  const hasRows = table.value.rows.some((row) => row.item || row.unit_price);
  if (hasRows && !window.confirm('Replace the current rows with the CSV contents?')) return;
  const result = parseCsv(await file.text());
  if (!result.rows.length) {
    message.value = result.errors.join(' ') || 'No rows were imported.';
    return;
  }
  commit({ ...table.value, rows: result.rows });
  message.value = `Imported ${result.rows.length} rows.${result.errors.length ? ' ' + result.errors.join(' ') : ''}`;
}
function downloadCsv() {
  const url = URL.createObjectURL(new Blob([exportCsv(table.value)], { type: 'text/csv;charset=utf-8' }));
  const link = document.createElement('a');
  link.href = url;
  link.download = 'price-table.csv';
  link.click();
  URL.revokeObjectURL(url);
}
const money = (amount) => formatMoney(amount, totals.value);
</script>

<template>
  <div class="bidright-price-table-field">
    <fieldset :disabled="isReadOnly" class="bpt-fieldset">
    <div class="bpt-settings">
      <label>Currency
        <input :value="table.currency" maxlength="3" autocomplete="off" @input="setField('currency', $event.target.value.toUpperCase())">
      </label>
      <label>Locale
        <input :value="table.locale" autocomplete="off" @input="setField('locale', $event.target.value)">
      </label>
      <label>Tax rate (%)
        <input :value="table.tax_rate" type="number" min="0" max="100" step="any" @input="setField('tax_rate', $event.target.value)">
      </label>
      <label>Discount
        <span class="bpt-inline">
          <input :value="table.discount_value" type="number" min="0" step="any" aria-label="Discount value" @input="setField('discount_value', $event.target.value)">
          <select :value="table.discount_type" aria-label="Discount type" @change="setField('discount_type', $event.target.value)">
            <option value="percent">%</option>
            <option value="fixed">Fixed</option>
          </select>
        </span>
      </label>
      <label>Decimals
        <input :value="table.decimals" type="number" min="0" max="4" step="1" @input="setField('decimals', $event.target.value)">
      </label>
      <label class="bpt-check">
        <input :checked="table.tax_inclusive" type="checkbox" @change="setField('tax_inclusive', $event.target.checked)">
        Prices include tax
      </label>
    </div>

    <div class="bpt-scroll">
      <table>
        <caption class="bpt-sr">Price table rows</caption>
        <thead><tr>
          <th scope="col">Item</th><th scope="col">Description</th><th scope="col">Unit</th>
          <th scope="col">Quantity</th><th scope="col">Unit price</th><th scope="col">Tax %</th>
          <th scope="col">Amount</th><th scope="col"><span class="bpt-sr">Row actions</span></th>
        </tr></thead>
        <tbody>
          <tr v-for="(row, index) in table.rows" :key="index">
            <td><input :value="row.item" :aria-label="`Item ${index + 1}`" @input="setRow(index, 'item', $event.target.value)"></td>
            <td><input :value="row.description" :aria-label="`Description ${index + 1}`" @input="setRow(index, 'description', $event.target.value)"></td>
            <td><input :value="row.unit" :aria-label="`Unit ${index + 1}`" @input="setRow(index, 'unit', $event.target.value)"></td>
            <td><input :value="row.quantity" type="number" min="0" step="any" :aria-label="`Quantity ${index + 1}`" @input="setRow(index, 'quantity', $event.target.value)"></td>
            <td><input :value="row.unit_price" type="number" min="0" step="any" :aria-label="`Unit price ${index + 1}`" @input="setRow(index, 'unit_price', $event.target.value)"></td>
            <td><input :value="row.tax_rate ?? ''" type="number" min="0" max="100" step="any" placeholder="Default" :aria-label="`Tax rate ${index + 1}`" @input="setRow(index, 'tax_rate', $event.target.value === '' ? null : $event.target.value)"></td>
            <td class="bpt-amount">{{ money(totals.rows[index]?.line_total || 0) }}</td>
            <td class="bpt-actions">
              <button type="button" :disabled="index === 0" :aria-label="`Move row ${index + 1} up`" @click="moveRow(index, -1)">↑</button>
              <button type="button" :disabled="index === table.rows.length - 1" :aria-label="`Move row ${index + 1} down`" @click="moveRow(index, 1)">↓</button>
              <button type="button" :aria-label="`Remove row ${index + 1}`" @click="removeRow(index)">×</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="bpt-footer">
      <div class="bpt-tools">
        <button type="button" @click="addRow">Add row</button>
        <label class="bpt-file">Import CSV<input type="file" accept=".csv,.tsv,text/csv,text/tab-separated-values" @change="importCsv"></label>
        <button type="button" @click="downloadCsv">Export CSV</button>
      </div>
      <dl class="bpt-totals" aria-live="polite">
        <div><dt>Subtotal</dt><dd>{{ money(totals.subtotal) }}</dd></div>
        <div v-if="totals.discount > 0"><dt>Discount</dt><dd>−{{ money(totals.discount) }}</dd></div>
        <div v-if="totals.tax > 0"><dt>Tax{{ totals.tax_inclusive ? ' (included)' : '' }}</dt><dd>{{ money(totals.tax) }}</dd></div>
        <div class="bpt-total"><dt>Total</dt><dd>{{ money(totals.total) }}</dd></div>
      </dl>
    </div>
    <p v-if="message" class="bpt-message" role="status">{{ message }}</p>
    </fieldset>
  </div>
</template>
