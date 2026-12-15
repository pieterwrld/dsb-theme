# Porting the storefront to the WordPress theme

The Next.js storefront in `src/` is the approved design. `wp-theme/dsb-theme/`
is the same storefront as a classic WordPress theme: PHP templates, the same
compiled CSS, plain JavaScript, the real WooCommerce cart. **Port, don't
redesign**: same markup, same Tailwind classes, same copy, same behaviour,
so the one stylesheet fits both and the pages look identical.

Read the repository's `CLAUDE.md` first (the bordeaux rule, no invented
numbers or claims, commercial facts only from the config).

## Running it

| What | URL | Notes |
|---|---|---|
| Next demo (the reference) | http://127.0.0.1:3100 | `/collectie/<slug>`, `/merk/<slug>`, `/merken`, `/product/<slug>` |
| WP theme, **live catalogue** | http://127.0.0.1:8083 | `DSB_REMOTE_STORE`: products from dripstorebro.com, config = defaults.json. Use this to compare with the demo. Categories at `/product-category/<slug>/`, collections at `/collectie/<slug>/`, brands `/merk/<slug>/`, `/merken/`, products `/product/<slug>/`. |
| WP theme, **native mode** | http://127.0.0.1:8082 | Local WooCommerce products (few, simple) + DSB Store Manager active. Use this for anything that writes: cart, checkout, account. Admin: admin / admin at /wp-admin. |

wp-cli: `php /tmp/claude-0/s/344374811198/scratchpad/wp/wp-cli.phar --allow-root --path=/tmp/claude-0/s/344374811198/scratchpad/wp/sites/commerce` (8083) — `…/sites/content` (8082).
PHP errors: `/tmp/claude-0/s/344374811198/scratchpad/wp/serve-commerce.log` and `serve-content.log`.

The first hit of a page on 8083 can take 10–20 s (the live API, cold cache); after that it is cached.

Rebuild CSS after adding classes: `node wp-theme/build.mjs --css-only` (Tailwind scans the theme's PHP and JS; safe to run while others do too). Lint: `php -l <file>`. Hard-reload pages after a rebuild (the stylesheet URL carries its mtime).

Screenshots: Playwright is preinstalled (`require('playwright')`, `chromium.launch()`). Scroll through the page before capturing (reveal animations fire on scroll) or screenshot after adding `is-visible` to every `.reveal, .reveal-quiet, .reveal-clip, .reveal-wipe`. Compare at least 390×844 and 1440×900 against the demo. deviceScaleFactor 1 for your own checks.

## Where things go (ownership)

Shared files — **do not edit** (ask the lead in your report if something is missing; meanwhile write a prefixed helper in your own area file):
`functions.php`, `header.php`, `footer.php`, `inc/config.php`, `inc/store.php`, `inc/components.php`, `inc/routes.php`, `inc/setup.php`, `assets/js/core.js`, `src/app/globals.css`, `wp-theme/build.mjs`.

| Area | PHP | Views / parts | JS | CSS |
|---|---|---|---|---|
| nav (header, announcement bar, footer) | `inc/area-nav.php` (`dsb_nav_*`) | `parts/announcement-bar.php`, `parts/header.php`, `parts/footer.php`, `parts/nav/*` | `assets/js/header.js` | `wp-theme/src/header.css` |
| home | `inc/area-home.php` (`dsb_home_*`, plus the shared sections below) | `views/home.php`, `parts/home/*`, `parts/sections/*` | `assets/js/home.js`, `assets/js/sections.js` (shared sections; loads on home and product pages) | `wp-theme/src/home.css` |
| collection | `inc/area-collection.php` (`dsb_col_*`) | `views/collection.php`, `views/brands.php`, `parts/collection/*` | `assets/js/collection.js` | `wp-theme/src/collection.css` |
| product | `inc/area-product.php` (`dsb_pdp_*`) | `views/product.php`, `parts/product/*` | `assets/js/product.js` | `wp-theme/src/product.css` |
| cart | `inc/area-cart.php` (`dsb_cart_*`) | `parts/cart-drawer.php`, `parts/whatsapp-widget.php`; WooCommerce's own templates (no overrides), shown by `page.php` | `assets/js/cart.js`, `assets/js/whatsapp.js` | `wp-theme/src/cart.css`, `wp-theme/src/checkout.css` |

`inc/area-*.php` load automatically. `assets/js/<area>.js` is enqueued (deferred) only where the area renders — see `dsb_page_areas()` in `inc/setup.php`: core, header, cart, whatsapp everywhere; home on the front page; sections on the front page, product pages and the native about/contact pages (`inc/area-pages.php`); collection on collection/brand/brands pages; product on product pages.

### Shared sections (built by the home area, used by product and collection)

These signatures are fixed — the product page calls them:

```php
dsb_product_rail( array $a ): void
  // ProductRail + FilteredRail. $a: products (Store API arrays), eyebrow, title_html,
  // intro, link (['label','href']), tone ('light'|'off'), filter_by_brand (bool), max_brands (int, 8).
dsb_photo_reviews( array $reviews, array $a = [] ): void   // PhotoReviews; $a as its props
dsb_home_reviews(): array                                    // getHomeReviews()
dsb_product_reviews( array $product ): array                 // getProductReviews()
dsb_faq( array $a = [] ): void                               // Faq; $a as its props
```

## The PHP API you build on

Config (`inc/config.php`) — the store configuration is `defaults.json`'s shape:
- `dsb_cfg()`, `dsb_c('commerce.cutoff')` (dotted path, default), `dsb_copy('ship_today')` (filled sentence), `dsb_fill($tpl, $extra)`, `dsb_delivery_range()`, `dsb_join_nl()`, `dsb_format_lead_time($lead)`, `dsb_default_lead_time()`.
- Links: `dsb_link_href($link, $gender)` (= `linkHref`), `dsb_category_url($slug)`, `dsb_brand_url($slug)`, `dsb_collection_url($slug)`, `dsb_brands_url()`, `dsb_product_url($product)`. Never hardcode `/collectie/…` or `/product/…`.
- Images from the config: `dsb_has_image($img)`, `dsb_asset_url($img['url'])` (maps `/media/…` and `/brand/…` to the theme), `dsb_asset_srcset($img['srcset'])`, `dsb_object_position($img)`.
- `dsb_resolve_page_ref()`, `dsb_gender_categories()`, `dsb_product_in_gender($slugs, $g)`, `dsb_current_gender()` (?g=), `dsb_whatsapp_url($msg)`, `dsb_is_external($href)`, `dsb_external_attrs($href)`.

Catalogue (`inc/store.php`) — Store API arrays, exactly the shapes of `src/lib/woocommerce.ts`:
- `dsb_products($params)` (per_page, page, category, brand, include[], orderby, order, on_sale, slug, type, parent), `dsb_all_products(['category'|'brand'|'on_sale'])`, `dsb_product($id_or_slug)` (always the parent), `dsb_product_by_id()`, `dsb_variations($product)`, `dsb_categories()`, `dsb_category_by_slug()`, `dsb_brand_terms()`, `dsb_size_index()`.
- `dsb_decode()`, `dsb_clean_name()`, `dsb_brand_label($p)` (= getBrand), `dsb_brand_ref($p)`, `dsb_short_name($p, $brand)`, `dsb_format_minor($minor, $unit)`, `dsb_is_priceless($p)`, `dsb_price($p)` → current/original/discount, `dsb_rating($p)`.
- Sizes: `dsb_size_rank()`, `dsb_norm_size()`, `dsb_variation_size()`, `dsb_size_attribute()`, `dsb_ext($p)` (= dsbExtension), `dsb_size_options($p, $variations, $ladder)` (= buildSizeOptions; keys name, status, available, stock, variation_id, lead_time), `dsb_orderable_sizes($p, $index)`.

Components (`inc/components.php`) — print the same markup as the React component:
- `dsb_product_card($p, ['priority','class','sizes'=>['in_stock'=>[],'preorder'=>[]],'highlight','sold_out'])`, `dsb_product_card_html()`, `dsb_size_strip_html()`
- `dsb_carousel($items_html[], ['cols'=>['base','sm','lg'],'dark','class'])` (behaviour in core.js; call `DSBUtil.initCarousels(scope)` after inserting one with JS)
- `dsb_section_head(['eyebrow','title_html','intro','link','dark','align','class'])`, `dsb_em_title_html($text)`, `dsb_rich_text_html($text, $extra, $link_class)`
- `dsb_stars_html(['rating','count','size','show_count','label','tone'])`, `dsb_photo_html(['src','srcset','alt','sizes','class','priority','style'])`
- `dsb_icon_html('arrow-right'|'arrow-left'|'chevron-down'|'chevron-right'|'chevron-left'|'close'|'plus'|'minus'|'check', $size, $stroke, $class)`, `dsb_usp_icon_html($name, $size, $class)`, `dsb_logo_html($tone, $class, $title)`
- `dsb_payment_marks($methods, $class)`, `dsb_carrier_mark($carrier, $class, $height)`
- `dsb_marquee($inner_html, ['duration','gap','reverse','plain','class'])`, `dsb_brand_list()`, `dsb_brand_strip($class)`, `dsb_accent_band($items, $duration)`
- `dsb_cx(...$classes)`, `dsb_style(['--var' => value])` (escaped), `dsb_num_nl()`

Views: `dsb_view($name, $args)` renders `views/<name>.php` with `$args`. A view prints the whole page: `get_header(); … get_footer();`. Set the title first with `dsb_set_title('…')` on routed views. `dsb_not_found()` sends a real 404.

## Conventions

- **Classes must appear literally** in PHP/JS so Tailwind finds them: never build a class from pieces (`'md:' . $x`). Pick whole strings with a ternary.
- **Escape at output**: `esc_html`, `esc_attr`, `esc_url`; trusted HTML only from our own `*_html()` functions.
- Text comes from the config (`dsb_copy`, `dsb_c('copy.…')`, homepage/hero/faq blocks) exactly as the React component reads it. No new claims, no numbers the API did not supply.
- JavaScript: one IIFE per file, ES2020, no libraries, no build step. Read `window.DSB` (`cfg` = public config, `urls`, `storeApi`, `home`, `assets`) and use `window.DSBUtil` (`esc`, `money`, `fill`, `reducedMotion`, `initCarousels`). Respect `prefers-reduced-motion`. Data a script needs from PHP goes in a `<script type="application/json" data-…>` block next to the markup it drives.
- Accessibility as in the React code: labels, focus states, `aria-expanded`, Escape closes overlays, focus returns to the opener.
- Next.js-only things have plain equivalents: `next/link` → `<a>`, `next/image` → `dsb_photo_html` / `<img>` with srcset+sizes, client state → data attributes + JS.

### The cart contract (cart.js provides it; header and product page use it)

```js
window.DSBCart = {
  add({ id, quantity = 1, variation = [] , meta = {} }) → Promise<cart>, // id = variation id (or product id); opens the drawer
  open(), close(), get() → cart|null, refresh() → Promise<cart>
};
document.addEventListener("dsb:cart", (e) => e.detail /* the Store API cart object */);
```
Markup hooks: any element with `data-cart-open` opens the drawer on click; any `[data-cart-count]` shows the item count (cart.js keeps it updated and toggles `hidden` when 0). Scripts load deferred in any order: call `DSBCart` only on user action, or after `document.addEventListener("dsb:cart-ready", …)`.

## Done means

- Your pages render on 8083 with no PHP warnings, no console errors, no horizontal overflow at 320–1920 px.
- Side-by-side with the demo at 390 and 1440 they look the same (fonts, spacing, colours, motion, states).
- Interactions behave like the demo's (open/close, filters, carousels, size picks …).
- Report: files you created, anything you could not port 1:1 and why, any helper you needed in a shared file.
