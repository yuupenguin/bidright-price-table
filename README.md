# BidRight Price Table

Editable price and estimate tables for Statamic 6. Editors build a table in the
Control Panel — item, description, unit, quantity, unit price and per-row tax —
and subtotal, discount, tax and total are calculated for them. Tables can be
imported and exported as CSV, and rendered on the front end as an accessible
HTML table.

Built for service businesses, freelancers and small shops that publish price
lists, menus and estimates on their Statamic site and currently hand-write
HTML tables or paste spreadsheet screenshots that go stale and cannot be read
by screen readers or search engines.

## Features

- **Price Table fieldtype** (`bidright_price_table`) for any blueprint
- Rows with item, description, unit, quantity, unit price and optional
  per-row tax rate; add, remove and reorder rows in the Control Panel
- Default tax rate, tax-inclusive pricing, and percent or fixed discount
- Live subtotal / discount / tax / total while editing
- Currency and locale aware formatting (JPY defaults to zero decimals)
- **CSV import** (comma, semicolon or tab; common header aliases; up to 500
  rows) and **CSV export** with line totals and spreadsheet-formula escaping
- Accessible front-end table tag with caption, column/row headers and a
  totals footer; values are escaped
- Augmented field data includes formatted amounts for custom templates

## Installation

```bash
composer require yuupenguin/bidright-price-table
```

Then add a field of type **BidRight Price Table** to a blueprint. Optional
field configuration: default currency (ISO 4217), default locale and default
tax rate.

## Usage

Render the table in Antlers:

```antlers
{{ bidright_price_table :field="price_table" caption="Estimate" }}
```

Or in Blade:

```blade
<s:bidright_price_table :field="$price_table" caption="Estimate" />
```

Optional parameters: `caption`, `class`, `show_tax`, `show_discount`.

Or use the augmented data in your own template:

```antlers
{{ price_table }}
  {{ rows }}
    {{ item }} — {{ quantity_formatted }} × {{ unit_price_formatted }} = {{ line_total_formatted }}
  {{ /rows }}
  Total: {{ total_formatted }}
{{ /price_table }}
```

## CSV format

```csv
item,description,unit,quantity,unit_price,tax_rate
Design,Phase 1,hour,2,75,
Hosting,,month,1,50,0
```

Leave `tax_rate` empty to use the table default. Exported CSV includes a
`line_total` column and can be re-imported.

## Support

Email yuu-penguin@muse.ai or open an issue in the GitHub repository.
Please include your Statamic version and steps to reproduce.

## License

Commercial license. See `LICENSE`. One license covers one production site;
local development use is free. Updates are delivered through the Statamic
Marketplace.
