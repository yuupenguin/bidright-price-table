<div class="{{ $class }}-wrap" style="overflow-x:auto">
<table class="{{ $class }}">
  <caption>{{ $caption }}</caption>
  <thead>
    <tr>
      <th scope="col">Item</th>
      <th scope="col">Unit</th>
      <th scope="col" style="text-align:right">Quantity</th>
      <th scope="col" style="text-align:right">Unit price</th>
      <th scope="col" style="text-align:right">Amount</th>
    </tr>
  </thead>
  <tbody>
  @foreach ($table['rows'] as $row)
    <tr>
      <th scope="row">{{ $row['item'] }}@if ($row['description'])<br><small>{{ $row['description'] }}</small>@endif</th>
      <td>{{ $row['unit'] }}</td>
      <td style="text-align:right">{{ $row['quantity_formatted'] }}</td>
      <td style="text-align:right">{{ $row['unit_price_formatted'] }}</td>
      <td style="text-align:right">{{ $row['line_total_formatted'] }}</td>
    </tr>
  @endforeach
  </tbody>
  <tfoot>
    <tr><th scope="row" colspan="4" style="text-align:right">Subtotal</th><td style="text-align:right">{{ $table['subtotal_formatted'] }}</td></tr>
    @if ($showDiscount && $table['discount'] > 0)
    <tr><th scope="row" colspan="4" style="text-align:right">Discount</th><td style="text-align:right">−{{ $table['discount_formatted'] }}</td></tr>
    @endif
    @if ($showTax && $table['tax'] > 0)
    <tr><th scope="row" colspan="4" style="text-align:right">Tax{{ $table['tax_inclusive'] ? ' (included)' : '' }}</th><td style="text-align:right">{{ $table['tax_formatted'] }}</td></tr>
    @endif
    <tr><th scope="row" colspan="4" style="text-align:right">Total</th><td style="text-align:right"><strong>{{ $table['total_formatted'] }}</strong></td></tr>
  </tfoot>
</table>
</div>
