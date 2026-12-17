# DSB Store Manager — contract between the plugin and the storefront

The storefront (Next.js, `src/`) and this plugin read the same defaults:
`config/defaults.json`. The plugin stores the owner's edits per top-level key
("area") in `wp_options` as `dsb_sm_<area>` and serves the merged result.
The storefront fetches it and falls back to the very same file when the plugin
is not installed. Never type a commercial fact (cutoff, days, prices, phone
number) into a component or a PHP view: read it from settings.

## Shared value shapes

**Image** — every image field, everywhere:

```json
{ "id": 123, "url": "https://…/img.jpg", "width": 2400, "height": 1350,
  "alt": "…", "focal_x": 50, "focal_y": 40, "srcset": "… 768w, … 1600w" }
```

`id` is a Media Library attachment ID. `id: 0` means "no attachment": the
storefront then uses `url` as-is (a path such as `/media/hero/x.webp` is a file
in the storefront's `public/`), or treats an empty `url` as "use the automatic
fallback" (usually a product photo). `focal_x`/`focal_y` are percentages
(0–100) and become `object-position`. `srcset` is only present when resolved
from an attachment.

**Link**:

```json
{ "type": "category" | "brand" | "collection" | "page" | "url" | "brands" | "none",
  "value": "slug, page ID or URL", "url": "resolved absolute URL (page/url only)" }
```

Storefront routes: `category` → `/collectie/<slug>` (WooCommerce
`product_cat`), `collection` → `/collectie/<slug>` (a collection defined in the
plugin; wins over a category with the same slug), `brand` → `/merk/<slug>`
(WooCommerce `product_brand`), `brands` → the brands menu, `page`/`url` → `url`.
A `url` must be `https://…`, `http://…` or a root-relative `/…` path; anything
else is rejected on save.

**Templates**: commercial sentences may contain placeholders, filled by both
sides with the same rules: `{cutoff}` "17:30", `{delivery_min}` 1,
`{delivery_max}` 2, `{delivery_range}` "1–2" (or "1" when equal),
`{return_days}` 14, `{customers}` "6.500+", `{email}`, `{payment_methods}`
"iDEAL en Wero", `{lead_time}` "7–10 werkdagen" (pre-order only). Markdown-style
links `[label](page:returns)` / `[label](https://…)` are allowed in FAQ answers;
`page:<key>` resolves against `pages`.

## Public REST API (read-only, no auth)

Namespace `dsb/v1`. Every route is `GET`, has `permission_callback =>
'__return_true'`, and returns only public data. There are no public write
routes. Never return cost prices, margins, minimum prices, customer data,
secrets, the revalidation URL/secret, or the log.

- `GET /wp-json/dsb/v1/storefront` — the full public settings object: the shape
  of `defaults.json` with every image resolved (`url`, `width`, `height`,
  `srcset`, `alt`) and every link of type `page`/`url` carrying `url`. Plus
  `"updated_at": <unix>` and `"plugin_version"`. Cached in a transient that is
  flushed on every save. `Cache-Control: public, max-age=60`.
- `GET /wp-json/dsb/v1/reviews?type=store|product|all&product=<id>&limit=<n>` —
  published reviews with publication consent only:
  `{ id, type, name, rating|null, text, date (Y-m-d)|null, verified (bool),
  photo: Image|null, product: { id, name, slug }|null }`.

## Store API extension (WooCommerce Store API, namespace `dsb`)

Registered with `woocommerce_store_api_register_endpoint_data` on the product
schema, so it appears on `/wc/store/v1/products` and `/products/<id>` as
`extensions.dsb`:

```json
{
  "preorders": true,
  "lead_time": { "min": 7, "max": 10 } | null,
  "status": "in_stock" | "preorder" | "sold_out",
  "price": 9995 | null,
  "variations": [
    { "id": 15257, "size": "39", "status": "in_stock" | "preorder" | "sold_out",
      "stock": 1 | null, "lead_time": { "min": 7, "max": 10 } | null,
      "blocked": "sale" | "no_lead_time" | "disabled" | null }
  ],
  "reference_price": 24995 | null,
  "campaign": { "id": 3, "name": "…", "ends_at": "2026-12-31T23:59:00+01:00" } | null
}
```

- `variations` lists **every** published variation, sold-out ones included, so
  the storefront can show exactly the sizes that exist. Attribute terms without
  a variation are not sizes.
- `stock` is only given when stock is managed and at or below 5; otherwise null.
- `price` (minor units) is the lowest display price among a product's orderable
  (in-stock or pre-order) sizes, or null. When **every** size is sold out,
  WooCommerce leaves the variable parent's own price at 0; the storefront falls
  back to this "vanaf" price so a pre-order product is still priced and buyable
  instead of collapsing to "Prijs op aanvraag"/"Vraag beschikbaarheid".
- `reference_price` (minor units) is the lowest price of the last 30 days
  before the current reduction (EU price indication rule). The storefront shows
  it as the struck-through price when present.
- Without the plugin the storefront assumes: in-stock variations are orderable,
  nothing is a pre-order.

Additive fields (added with the commerce module; nothing above changed):

- `extensions.dsb.status` on every product: `"in_stock" | "preorder" |
  "sold_out"`. For a variable product it is the best status of its sizes
  (any size in stock → `in_stock`, else any pre-order size → `preorder`);
  a simple product has its own status and `variations: []`.
- Cart items (`/wc/store/v1/cart`, each `items[].extensions.dsb`):
  `{ "preorder": bool, "lead_time": { "min": 7, "max": 10 } | null,
  "label": "Pre-order · verwachte levertijd 7–10 werkdagen" | null }`
  (`label` is `copy.preorder_cart` filled in).
- The cart (`extensions.dsb` on the cart response):
  `{ "has_preorder": bool, "mixed": bool, "notice": string | null }` —
  `mixed` is true when stock lines and pre-order lines are together;
  `notice` is the `copy.mixed_cart_*` sentence for
  `commerce.preorder_mixed_cart` (together | separate | unset).
- A pre-order line never lowers stock. The order line carries the visible meta
  "Pre-order: Ja" and "Verwachte levertijd: …" plus hidden `_dsb_preorder`,
  `_dsb_preorder_min`, `_dsb_preorder_max`; the order carries
  `_dsb_has_preorder`, `_dsb_mixed` and `_dsb_preorder_policy`.
- Refusals from the Store API use the codes `dsb_preorder_unavailable` (a
  sold-out size that may not be pre-ordered: HTTP 400 at add-item; on a
  pre-order line already in the cart that stopped qualifying — a sale started,
  the switch went off — it is the line's entry in the cart's `errors` and the
  checkout's 409), `dsb_preorder_sold_out` (a stock line whose size sold out
  meanwhile) and `dsb_preorder_quantity` (more than the per-size maximum at
  add-item), each with a Dutch message. The per-size maximum is also the
  line's `quantity_limits.maximum`, so a quantity stepper stops there; an
  update-item above it gets WooCommerce's own `invalid_quantity`.

## Pre-order eligibility (one function, enforced server-side)

A variation may be bought as a pre-order only when **all** hold:

1. the product has "Pre-orders toestaan voor dit product" on (the desktop
   checkbox, or the "pre-order" custom field set from the WooCommerce app);
2. the variation has "Pre-order toestaan voor deze maat" on;
3. the variation is out of stock;
4. the variation is published and purchasable;
5. a lead time is set (variation → product → shop default).

A sale does **not** block pre-order: a sold-out size that is on sale (native
sale price or active campaign) is still offered, and the pre-order is placed at
the sale price. This is store policy, centralised in
`DSB_SM_Preorders::allow_preorder_on_sale()` (returns `true`); flip it to
restore the old "paused during sale" behaviour, and the `"blocked": "sale"`
state starts occurring again.

Checked at add-to-cart (classic and Store API), cart updates, checkout and
order creation. WooCommerce's own backorder setting can never open a sold-out
variation on its own while this plugin is active.

## Revalidation webhook (plugin → storefront)

On every change that the storefront shows (settings, reviews, campaigns
starting or ending, pre-order flags) the plugin sends, non-blocking:

```
POST <storefront_url>/api/revalidate
x-dsb-secret: <secret>
{"tags": ["dsb-config"] | ["dsb-reviews"] | ["products"]}
```

URL and secret live in the option `dsb_sm_revalidate` (admin-only, not
autoloaded, never in a REST response). The storefront compares the header with
the server-side environment variable `DSB_REVALIDATE_SECRET` and answers 503
when that is not configured.

## Deploy API (Updates page; key required)

Every route answers only with the header `X-DSB-Deploy-Token: <key>`. The key
is made under DSB Store Manager → Updates; only its SHA-256 is stored
(`dsb_sm_deploy_key`). No key: 403. Wrong key: 401, and after 20 failures from
one address in 15 minutes: 429. Responses are `Cache-Control: no-store`.

| Route | Body | Answer |
|---|---|---|
| `GET /dsb/v1/deploy` | | versions, live commit per target, kept releases, last action |
| `POST /dsb/v1/deploy` | `{"sha": "<40 hex>", "targets": ["plugin","theme"], "branch"?: "…", "force"?: false}` | 200 `{ok: true, checks…}`; 502 `{ok: false, rolled_back: true}` when the checks failed; 409 not the branch head or busy; 422 the files did not pass (nothing changed) |
| `POST /dsb/v1/deploy/rollback` | `{"targets": ["theme"], "release"?: "theme-YYYYmmddHHMMSS-xxxxxxxx"}` | the newest (or named) kept release back, then checked |
| `POST /dsb/v1/deploy/theme` | `{"theme": "dsb-theme"}`, or the theme that was active before it (`switch.previous_theme` in the status) | switches the active theme, purges the caches and checks home, brands, a product, the cart and the storefront API; 502 `{ok: false, rolled_back: true}` when a check failed and the previous theme is on again; 403 any other theme |

Only the head of an allowed branch (`dsb_sm_deploy_branches`) of
`pieterwrld/dsb-theme` can be deployed. Releases live in
`wp-content/dsb-deploy/releases/` (closed to the web); each live folder holds
`.dsb-release.json` with the commit it came from.

## Plugin layout

```
dsb-store-manager.php        bootstrap, loads core then every includes/modules/*.php
config/defaults.json         shared defaults (also read by the storefront)
includes/core/               settings, log, installer, admin shell, UI kit, helpers
includes/modules/            one file per module; each registers itself on load
assets/admin.css, admin.js   the admin UI kit (no build step, no jQuery needed)
tests/                       local WordPress + WooCommerce sandbox and checks
uninstall.php                keeps all data unless the owner opted in
```

Modules register through the core API (call these at file load):

- `DSB_SM_Admin::register_page( $slug, $callable )` — page renderer for one of
  the fixed menu slugs: `dsb-sm` (Dashboard), `dsb-sm-homepage`,
  `dsb-sm-navigation`, `dsb-sm-collections`, `dsb-sm-preorders`,
  `dsb-sm-sales`, `dsb-sm-reviews`, `dsb-sm-media`, `dsb-sm-settings`,
  `dsb-sm-updates`.
- `DSB_SM_Admin::register_saver( $form, $callable )` — sanitises a posted
  settings form; returns `[ area => value, … ]` or a `WP_Error`.
- `DSB_SM_Installer::register_schema( $key, $version, $callable )` — returns
  `CREATE TABLE` SQL for dbDelta; `($prefix, $charset_collate)`.
- `DSB_SM_Log::add( $type, $message, $context = [], $object_id = 0 )`.
- Actions: `dsb_sm_loaded`, `dsb_sm_settings_saved( $area, $new, $old )`,
  `dsb_sm_storefront_changed( array $tags )`.

Capabilities: every admin page and mutation requires `manage_woocommerce`.
Price changes that go below a protected floor additionally require
`manage_options` and an explicit confirmation.
