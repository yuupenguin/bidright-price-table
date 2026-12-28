# QA Log — BidRight Price Table 1.0.0 (2026-12-28)

Environment: fresh Statamic **6.45.0** site (latest stable at check) created
locally, addon installed as a Composer path repository, assets built with
Vite and published with `vendor:publish --tag=bidright-price-table`.

## Rounds

1. **Advertised claims / normal path** — fieldtype registered and selectable
   (`please fieldtypes:list`, `fieldtypes:show bidright_price_table`); CP
   entry edit shows rows, settings, Add row, Import/Export CSV; front-end
   Antlers tag renders caption, headers, rows and totals. Demo vector:
   subtotal 830, 5% discount 41.50, tax 61.75, total **850.25**.
2. **Calculation boundaries** — PHP suite 32 checks / JS suite 7 tests:
   percent and fixed (capped) discount, tax-inclusive extraction, per-row
   tax rates, JPY zero decimals, empty table, invalid currency/quantity/
   price clamping. PHP and JS share the same vectors and agree.
3. **CSV abuse** — BOM, quoted commas/quotes, semicolon + header aliases,
   empty vs zero tax rate, bad header rejection, formula-injection escaping
   on export (`'=SUM...`), export→import round trip. Real CP file-input
   import of `examples/price-table.csv` imported 3 rows; quantity edit then
   Save & Publish persisted `quantity: 10.0` to the entry file.
4. **Security / escaping** — item containing `<script>alert(1)</script>`
   rendered as `&lt;script&gt;` in the real Statamic tag output; no secrets,
   local paths or personal data in the package (grep sweep); public identity
   is yuupenguin/BidRight only.
5. **Presentation** — real Control Panel and front-end screenshots captured
   from the demo site and inspected visually. Finding: CP table overflowed
   its column (Amount/actions off-screen). Fixed column widths/min-width,
   rebuilt, re-screenshotted: Amount and row actions visible.
6. **Consistency** — price $15 and 75%/$11.25 payout agree across ledger,
   submission pack and README; compatibility claim limited to Statamic 6
   (5 untested); composer.json/package.json parse; PHP syntax lint clean.

## Unverified

- Marketplace submission screens themselves (minimum price, screenshot
  dimensions, shop-name display) — need the owner account steps first.
- Stripe Connect onboarding for a Japanese sole proprietor under Statamic's
  platform, and whether any screen forces real-name publication.
- GitHub/Packagist name availability (`yuupenguin/bidright-price-table`).
- Currency formatting with the PHP `intl` extension (local PHP lacked it;
  the fallback `USD 850.25` format was verified, `$850.25` via Intl in JS).
- Blade component syntax `<s:bidright_price_table>` in a real Blade template
  (Antlers tag verified; Blade uses the same tag class).
- Review outcome and real sales/denominator — kill lines in the ledger.
