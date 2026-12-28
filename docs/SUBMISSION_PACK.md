# Statamic Marketplace Submission Pack — BidRight Price Table

Prepared 2026-12-28. Owner approved $15 one-time on 2026-12-28 20:41 JST.
Nothing has been registered, published or submitted yet. This pack is the
exact copy/values to enter once the owner-only steps below are done.

## Official requirements (primary-checked 2026-12-28)

- Submission guidelines: https://statamic.com/marketplace/submission-guidelines
  - "AI tools are welcome." Responsibility for code review, design, testing
    and maintenance stays with the creator.
  - One product in submission at a time (partners exempt).
  - Distinct capability required; cosmetic variants belong in one product.
  - Add-ons must integrate through supported extension points; routine editing
    must work without editing code.
  - Visible interfaces: coherent design, realistic content, small screens,
    keyboard navigation, labeled controls, visible focus, empty/error states.
  - **New add-ons must install and work on the latest stable Statamic**
    (6.45.0 at 2026-12-28 check). Test the tagged release in a fresh install.
  - Authorization/validation/escaping; no committed secrets or hidden tracking.
  - Documentation, working example, changelog and a functioning support
    channel are required. Community support is acceptable if stated.
  - Listing, screenshots, demo, pricing and compatibility claims must match
    the submitted release. Screenshots must be from the actual product.
  - No bypassing Statamic Core/Pro licensing restrictions.
  - **Real-problem rule:** "Your product must solve a real problem for
    someone. … One user is enough, and that user can be you." Explain who is
    using it and what problem it solves; the answer stays private to the
    review team. No existing sales or audience required.
- Creator page: https://statamic.com/creator/begin
  - Open and name your shop ("you can use your own name" — real name is not
    stated as required). Shop name plan: **BidRight**.
  - Connect GitHub and Stripe. Publish addons by linking GitHub and Packagist.
  - Stripe Connect handles payouts and tax; creators must be in a
    Stripe-supported country; no other payout method.
  - **75% commission, paid to Stripe immediately at purchase.** The other 25%
    covers transaction fees, taxes and marketplace support.
  - Set your own prices. Minimum price / currency unit: **not stated
    officially** — confirm on the submission screen; do not change the
    approved $15 without owner approval.
- Public GitHub repository is required for third-party Marketplace products
  (Statamic release notes), and the Composer package must exist on Packagist
  before publishing. Package name plan: `yuupenguin/bidright-price-table`
  (availability unverified until registration).
- License field value is not specified by Statamic; `proprietary` plus the
  bundled LICENSE is used. Marketplace license validation is built in.
- Screenshot/icon dimensions and counts: **not stated officially**. Use real
  Control Panel and front-end screenshots only; no mockups.
- Stripe Japan: sole proprietors may register regardless of 開業届 filing;
  registration is under the personal name, not a trade name (Stripe support).
  ゆうちょ銀行 may be unusable for Connect accounts under a non-Japanese
  platform — use another Japanese bank account. Final Connect eligibility is
  decided in Stripe onboarding (owner step).

## Listing copy

**Name:** BidRight Price Table

**Short description:** Editable price and estimate tables with quantity, unit
price, tax, discount, live totals and CSV import/export.

**Price:** $15 one-time (owner-approved). Expected payout $11.25 per sale at
the official 75% commission, before any Stripe-side adjustments.

**Description:**

> Publish price lists, menus and estimates that stay correct.
>
> BidRight Price Table adds a fieldtype for structured price tables. Editors
> add rows with item, description, unit, quantity, unit price and an optional
> per-row tax rate, and subtotal, discount, tax and total are calculated
> automatically — no hand-written HTML tables, no stale spreadsheet
> screenshots.
>
> - Default tax rate, tax-inclusive pricing, percent or fixed discount
> - Live totals in the Control Panel while editing
> - Currency and locale aware formatting (JPY defaults to zero decimals)
> - CSV import (comma, semicolon or tab, up to 500 rows) and CSV export
>   with line totals
> - Accessible front-end table tag for Antlers and Blade, with caption,
>   headers and a totals footer
> - Augmented data with formatted amounts for custom templates
>
> Requires Statamic 6. Support: yuu-penguin@muse.ai and GitHub issues.

**Keywords:** price table, estimate, quote, pricing, menu, csv, invoice

**Support channel:** yuu-penguin@muse.ai; GitHub issues on the public repo.

**Compatibility claim:** Statamic 6 (latest stable at submission). Do not
claim Statamic 5 support — it has not been tested.

## Private real-problem explanation (for the review team only)

> I build and maintain small-business pricing tools (BidRight) and publish
> price/estimate tables on my own sites. Keeping those tables correct meant
> hand-editing HTML or pasting spreadsheet images whenever a price, quantity
> or tax rate changed, and totals were recalculated by hand. I built this
> fieldtype to use on my own Statamic site first: editors change rows in the
> Control Panel, tax/discount/total update automatically, CSV moves price
> lists in and out of spreadsheets, and the front end renders a real,
> accessible table instead of an image. The demo content in the screenshots
> is the table I use for my own service pricing.

Note: only submit this wording after the addon has actually been installed
and used on our own Statamic demo site, so every sentence is true at
submission time.

## Owner-only steps (one screen at a time)

1. **Statamic account / shop opening + terms agreement** — account creation
   needs a password (Secure Vault capture, never chat) and agreement
   acceptance is the owner's. Shop name: BidRight.
2. **GitHub connection** — connecting/authorizing the GitHub account that
   will host the public repository `yuupenguin/bidright-price-table`.
   Creating the public repo and pushing code is ゆう's work once authorized;
   public code is a Marketplace requirement, so confirm before first push.
3. **Packagist account** — account creation/password and linking the GitHub
   repository. Package name is permanent once registered.
4. **Stripe Connect onboarding** — personal identity, tax and Japanese bank
   account (not ゆうちょ) entry is owner-only. Public shop display must stay
   BidRight/yuupenguin; if any screen forces real-name publication, stop.
5. **Final submission** — price $15 entry check and the final Submit click,
   unless the owner explicitly delegates that specific submission.

## Kill lines (owner-approved)

- Two review rejections: stop.
- Published +90 days with 0 sales and 0 inquiries: stop new development
  (maintenance only).
- Published +180 days with 0 sales: end.
- In exchange, new Apify Actor additions are stopped (existing 3 maintained
  until their judgment date).
