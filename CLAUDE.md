# DripStoreBro — Custom WordPress Redesign

## Read these first

The design system below is the original brief. Where it and the shipped code
disagree, **the shipped code wins** — the palette moved from gold to bordeaux
and the `--radius-*` tokens were removed.

The same goes for the commercial terms. The brief below still says 30 days,
4–7 working days and an express tier at €9,99; none of that is the shop's
policy. **`dsb-plugins/dsb-store-manager/config/defaults.json` is the single
source of truth** for the cutoff, the delivery window, the return window, the
contact details, the policy-page URLs and every sentence that states them. The
DSB Store Manager plugin serves the owner's edits of that same file at
`/wp-json/dsb/v1/storefront`; `src/lib/store-config.ts` loads it (defaults
when the plugin is absent) and `src/lib/commerce.ts` holds the date engine
behind the delivery timeline. Read from the config rather than typing a time
or a number of days into a component.

| Where | What |
|---|---|
| **`dsb-plugins/dsb-store-manager/config/defaults.json`** | Every commercial fact and storefront sentence, in one place. The plugin and the Next app read the same file. |
| **`src/lib/store-config.ts` / `src/lib/config.ts`** | The loader (server) and the helpers (`fill`, `linkHref`, `whatsappUrl` …). Client components use `useStoreConfig()`. |
| **`src/lib/commerce.ts`** | `getDeliveryPlan()` and `getPreorderPlan()`: Amsterdam time, the cutoff, shipping and delivery days, Dutch public holidays. |
| **`dsb-plugins/dsb-store-manager/CONTRACT.md`** | The REST contract between the plugin and the storefront, including the `extensions.dsb` pre-order data. |
| **`DESIGN.md`** | The live design contract: tokens, type scale, motion thesis, the bordeaux rule, the pre-ship checklist. Derived from `src/app/globals.css`. |
| **`.claude/skills/dsb-sections/`** | How to build a section on this system — the catalogue of what exists, the conversion patterns and Dutch copy, and the WooCommerce Store API's traps. Loads itself when relevant. |
| **`.claude/skills/impeccable/`** | The general frontend-design playbooks. |

Three rules that override anything below: bordeaux owns one region and one
role (sale, urgency, primary action) and nothing else; no number reaches the
page that the API did not supply; and no claim reaches the page that cannot be
checked — no invented reviews or ratings, no payment brands the checkout does
not offer, no materials or authenticity the product data does not state.

**The current terms:** free shipping · ordered before 17:30 on a working day
ships the same day · expected delivery 1–2 working days · no express tier ·
14 days to change your mind (exchange offered, statutory refund never excluded)
· pre-orders only where the owner allows them per product and per size,
including sizes that are on sale (the pre-order is placed at the sale price)
· service by WhatsApp.

## Project Overview

DripStoreBro is a Dutch luxury sneaker and designer accessories e-commerce store. The site sells high-end sneakers and bags from brands like Dior, Louis Vuitton, Hermès, Prada, Nike (Travis Scott), Amiri, Loro Piana, Chanel, Asics, and Brunello Cucinelli. The target audience is style-conscious Dutch men and women (18-35) who want designer items at competitive prices.

The current site runs WordPress/WooCommerce with Elementor — Elementor is being fully replaced by a custom-built theme. The redesign is heavily inspired by https://rewearofficial.nl — a competitor with an exceptionally clean, conversion-focused Shopify store. We are rebuilding that level of quality on WordPress/WooCommerce.

- **Live URL:** https://dripstorebro.com
- **Language:** Dutch (nl_NL)
- **Backend:** WordPress 6.7+ / WooCommerce 10.3+
- **Current products:** 234
- **Contact:** WhatsApp +31685609553 / info@dripstorebro.com

## Tech Stack

| Layer | Technology |
|---|---|
| CMS | WordPress + WooCommerce (stays) |
| Theme | `dsb-theme` — fully custom, zero page-builder dependency |
| Content fields | ACF Pro (Advanced Custom Fields) or custom options framework |
| Styling | Tailwind CSS (compiled, not CDN) + custom CSS where needed |
| Typography | Geist (Sans + Mono) via local @font-face |
| JavaScript | Vanilla JS (ES2020+), no jQuery, no React |
| Animations | CSS transitions/animations + IntersectionObserver for scroll reveals |
| Icons | Inline SVG only |
| Build | Tailwind CLI for CSS compilation |
| SEO | AIOSEO (kept) + semantic HTML + structured data |
| Analytics | Site Kit by Google (kept) |

### What we remove

- Elementor and all Elementor data from the database
- Current theme (Flavor / starter theme)
- jQuery frontend dependency (WooCommerce admin may still use it)

## Design System

### Design Direction

Premium luxury sneaker boutique. Clean white base with dark accents and subtle gold touches. The look is high-end fashion editorial — spacious, confident, with product photography as the star. Think Net-a-Porter meets Stadium Goods.

**Key inspiration:** https://rewearofficial.nl — study their product page, collection page, and homepage closely. We replicate their conversion patterns but with our own visual identity.

### Color Tokens

```
--bg:          #FFFFFF    /* clean white background */
--bg-off:      #FAFAFA    /* off-white for alternating sections */
--fg:          #0A0A0A    /* near-black text */
--fg-muted:    #6B7280    /* secondary/muted text */
--accent:      #B8860B    /* dark gold — primary accent */
--accent-light:#D4AF37    /* lighter gold for hover/gradient */
--accent-bg:   #FBF7EF    /* very subtle gold tint for backgrounds */
--surface:     #F5F5F5    /* cards, raised elements */
--surface-2:   #EBEBEB    /* secondary surface */
--border:      #E5E5E5    /* subtle borders */
--urgency:     #DC2626    /* stock warnings, sale badges */
--success:     #16A34A    /* delivery, confirmations */
--info:        #2563EB    /* links, informational */
--overlay:     rgba(0,0,0,0.5)  /* modals, drawers */
```

### Gold Accent (signature element)

The brand accent is a subtle animated gold gradient used on CTAs, highlights, and key UI:
```css
.gold-accent {
  background: linear-gradient(135deg, #B8860B, #D4AF37, #B8860B, #C5A23C);
  background-size: 300% 300%;
  animation: goldShimmer 6s ease infinite;
}
@keyframes goldShimmer {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}
```
Text on gold: use `#0A0A0A` for contrast.

### Typography

- **Display / Headings:** Geist Sans, weight 600-800, tracking tight (-0.02em)
- **Body:** Geist Sans, weight 400-500
- **Mono / Data:** Geist Mono (prices, stock counts, order numbers)
- **Scale:** 12 / 13 / 14 / 16 / 20 / 24 / 32 / 40 / 48 / 64 px
- **Uppercase labels:** letter-spacing: 0.06em
- **Italics:** Use for emphasis in headings, like Rewear's "het moment" and "op voorraad."

### Spacing

Base unit: 4px. Use multiples: 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80, 96.

### Border Radius

- `--radius-sm`: 6px (buttons, inputs, small cards)
- `--radius-md`: 10px (product cards, dropdowns)
- `--radius-lg`: 16px (hero sections, modals)
- `--radius-full`: 9999px (pills, badges, avatars)

## Product Categories

### Brands (primary navigation)
Dior, Louis Vuitton, Hermès, Prada, Nike (Travis Scott), Amiri, Loro Piana, Chanel, Asics, Brunello Cucinelli

### Product Types
- Sneakers (main — ~180 products)
- Tassen / Bags (Hermès bags — ~25 products)
- Sandalen / Slides (~10 products)
- Kleding / Clothing (Loro Piana — ~20 products)

### Special Collections
- Bestsellers
- Sale
- Nieuwste collectie (New arrivals)

### Price Ranges
- Sneakers: €79.95 – €199.95
- Bags: €499.95 – €599.95
- Sandals: €89.95 – €169.95
- Clothing: €149.95 – €299.95

## Site Structure

### Pages

| Page | Template | Notes |
|---|---|---|
| Homepage | `front-page.php` | Hero, brand grid, collections, reviews, about |
| Shop / Archive | `archive-product.php` | Filter + product grid |
| Brand/Category | `taxonomy-product_cat.php` | Per-brand pages with banner |
| Product | `single-product.php` | Conversion-optimized (see specs below) |
| Cart | Slide-in drawer | Not a separate page |
| Checkout | WooCommerce default (styled) | |
| My Account | WooCommerce default (styled) | |
| Over Ons | Custom template | About page |
| Contact | Custom template | WhatsApp-focused |

## Page Specifications

### Homepage Sections (top to bottom)

1. **Marquee Announcement Bar**
   - Continuous scrolling ticker
   - Messages: "Gratis verzending op alle orders", "Voor 17:30 besteld, vandaag verzonden", "30 dagen retour", "Veilig betalen met iDEAL", "24/7 WhatsApp support"
   - Editable via admin panel

2. **Site Header**
   - Hamburger menu (mobile) / horizontal nav (desktop)
   - Logo "DRIPSTOREBRO" or brand wordmark
   - Search icon, account icon, cart icon with count
   - Clean, minimal — like Rewear

3. **Hero Section** (CRITICAL — study Rewear closely)
   - Full-width with floating product imagery or lifestyle photo
   - Headline with italic emphasis: e.g., "De sneakers van *het moment*"
   - Subtitle: "Dior, Hermès, Louis Vuitton… de modellen waar iedereen het over heeft."
   - CTA button: "Ontdekken →"
   - Trust badges below: Topmerken, Gratis verzending, 30 dagen retour, Veilig betalen
   - ACF-editable: image, headline, subtitle, CTA text/link

4. **Brand Logos Marquee**
   - Infinite scrolling brand logo strip (like Rewear's "Onze merken op voorraad")
   - Each logo links to the brand's collection page
   - Smooth, continuous animation

5. **Collection Grid — "Vind jouw stijl."**
   - Numbered cards (01, 02, 03...) with collection image
   - Each card: image + number + collection name + "Bekijken →"
   - Hover: subtle scale + overlay
   - Collections: Dior B27, Dior B30, Hermès Bags, Nike Travis Scott, LV Trainer, Asics Kayano, Loro Piana, Prada, Amiri, etc.

6. **Featured Products / Bestsellers**
   - Horizontal carousel of product cards
   - Each card: image, brand, name, price (sale if applicable)
   - "Shop Bestsellers →" link

7. **Reviews / Social Proof**
   - Customer review cards with photos
   - Star ratings + customer name
   - WhatsApp-style proof or photo reviews
   - Managed via admin or custom plugin

8. **About / Trust Section**
   - "Over DripStoreBro" block
   - Quality guarantee text
   - Photo of products / packaging
   - WhatsApp contact CTA

9. **Footer**
   - 4 columns: Shop, Klantenservice, Over Ons, Volg Ons
   - Newsletter signup
   - Payment method icons (iDEAL, Visa, MC, etc.)
   - Copyright + legal links

### Collection / Category Page (study Rewear closely)

- **Category marquee header** — repeating category name in large text, like Rewear's "ASICS NIMBUS" running text
- **Category title + product count** — "Asics Kayano — 12 modellen"
- **Subtitle** — "Iconische modellen. Jouw kleur. Jouw stijl."
- **Sort dropdown** — Uitgelicht, Best verkopend, Prijs laag-hoog, Prijs hoog-laag, Nieuwste
- **Product grid** — 2 cols mobile, 3 tablet, 4 desktop
- **Product card features:**
  - Image with hover swap to second image
  - Discount badge (✦ -50%) if on sale
  - Brand name bold
  - Product name
  - Price: sale price + strikethrough original
  - "Gratis verzending" text
  - "Profiteer nu →" or CTA text
- **Inline trust badges** every 4-8 products: "Gratis verzending · 30 dagen retour · Veilig betalen"
- **Brand logos marquee** at bottom

### Product Page (CRITICAL — exact order, top to bottom)

**Study https://rewearofficial.nl/products/3sixteen-x-saucony-guide-7-v7-3-graphite carefully. We replicate this conversion flow.**

1. **Photo Gallery**
   - Large main image with arrows (← →)
   - Thumbnail strip below
   - Discount badge overlay (-50%)
   - Swipeable on mobile, full-width
   - Support for 5-8 images per product

2. **Product Title**
   - Full product name as H1
   - Brand name can be part of it

3. **Price Block**
   - Sale price large and bold: "€59,99"
   - Original price with strikethrough: "~~€119,99~~"
   - Discount percentage: **-50%**
   - "Incl. btw · Gratis verzending"

4. **Trust Block — "Bestel met een gerust hart"**
   - Checklist of USPs:
     - ✓ Veilig betalen met iDEAL
     - ✓ Gratis verzending (4-7 werkdagen)
     - ✓ Express: binnen 1-2 werkdagen
     - ✓ 30 dagen retour
   - This is a KEY conversion element from Rewear

5. **Size Selector**
   - "Maat:" label + "Maattabel" link
   - Button grid of all sizes (36, 36.5, 37, 37.5... 46)
   - Out-of-stock sizes: greyed out with strikethrough
   - Selected size: filled/dark background

6. **Stock Status**
   - "Op voorraad · klaar voor verzending" (green dot)
   - Or urgency messages based on real stock:
     - 1 in stock: "Laatste op voorraad — wees er snel bij!" (pulsing red)
     - 2 in stock: "Nog 2 op voorraad — twijfel niet!"
     - 3-6: "Bijna uitverkocht"
     - 7+: just "Op voorraad"

7. **Quantity + Add to Cart**
   - Quantity selector: − 1 +
   - "In winkelwagen ➜" button — full width, prominent

8. **Delivery Timeline** (KEY feature from Rewear)
   - Visual progress steps:
     1. ✓ **Besteld** — Vandaag
     2. → **Verzonden** — [calculated date]
     3. ○ **Bezorgd** — [calculated date range]
   - "Gratis standaardbezorging in 4-7 werkdagen. Haast? Kies bij het afrekenen Express (€9,99) en heb je bestelling binnen 1-2 werkdagen."
   - Dynamic dates (skip weekends, 17:30 cutoff)

9. **Payment Methods**
   - Small icons: iDEAL, Wero, Visa, Mastercard, etc.

10. **Maat & Pasvorm**
    - "Valt normaal. Twijfel je tussen twee maten? Neem de grotere maat."
    - Link: "Open de maattabel →"

11. **Size Chart Modal** (KEY feature from Rewear)
    - Tabs: Sneakers / Tops / Broeken
    - **Interactive calculator:** enter foot length in cm → get recommended size
    - Full size table: EU maat ↔ Voetlengte (cm)
    - Tips: "Brede voet? Neem een halve maat groter."
    - For tops: enter length + weight → get size
    - For pants: enter waist → get size

12. **Sticky Add-to-Cart Bar**
    - Fixed bar at bottom with product image, name, size, price, and "In winkelwagen ➜"
    - Appears on scroll past the main CTA

13. **Smart Upsell — "Maak je outfit compleet"**
    - Horizontal carousel of complementary products
    - Category-aware: sneakers → show matching clothing/bags

14. **Same Brand Products**
    - Carousel of products from same brand
    - "Meer van Dior →"

15. **Brand Logos Marquee**
    - Same as homepage footer marquee

### Cart Drawer

- Slide-in from right, overlay background
- Cart items: product image, name, size, price, quantity +/- controls
- "Aanbevolen voor jou" product carousel
- Subtotal + "Afrekenen" CTA button
- Trust badges: Veilig betalen, Gratis verzending, 30 dagen retour
- Free shipping message (already free on all orders)

## Custom Plugins

All plugins live in `/dsb-plugins/` alongside the theme.

| Plugin | Slug | Purpose |
|---|---|---|
| Stock Urgency | `dsb-stock-urgency` | Dynamic urgency messages based on real WooCommerce stock levels |
| Delivery Estimate | `dsb-delivery-estimate` | Dynamic "Besteld vandaag, verzonden [date], bezorgd [date range]" with timeline visualization |
| Smart Upsell | `dsb-smart-upsell` | Cross-sell on product page and cart based on brand + category |
| Reviews | `dsb-reviews` | Photo reviews, star ratings, admin upload |
| Announcement Bar | `dsb-announcement-bar` | Marquee ticker with multiple messages |
| Content Manager | `dsb-content` | Central admin panel for homepage sections, hero, and all editable content |
| Size Chart | `dsb-size-chart` | Interactive size chart with calculator (foot length → size), tabbed for sneakers/tops/pants |

## Conversion Patterns to Replicate from Rewear

### Product Page (highest priority)
1. **"Bestel met een gerust hart"** trust block — immediately visible, reduces anxiety
2. **Delivery timeline visualization** — shows exact dates, not just "4-7 days"
3. **Interactive size chart** — reduces returns, builds confidence
4. **Sticky add-to-cart** — always accessible as user scrolls
5. **Image hover swap on cards** — shows product from second angle
6. **Stock urgency** — real scarcity from actual inventory

### Collection Page
1. **Running text header** — brand name repeating in large marquee text
2. **Numbered collection cards** — editorial feel, not just a grid
3. **Inline trust badges** between products — reinforces confidence
4. **"Profiteer nu →"** CTA on each card — action-oriented

### Homepage
1. **Floating product hero** — product imagery as the star, not lifestyle
2. **Brand logos in continuous scroll** — builds authority
3. **Numbered collection discovery** — gamified browsing

## Code Style

- **CSS:** Tailwind utility classes for layout and spacing. Custom CSS (BEM naming) only for complex components.
- **HTML:** Semantic elements. Proper heading hierarchy.
- **PHP:** WordPress coding standards. Template parts in `template-parts/`. WooCommerce overrides in `woocommerce/`.
- **JS:** Vanilla ES2020+. IntersectionObserver for scroll animations. No heavy frameworks.
- **Accessibility:** aria-labels, focus-visible states, reduced-motion respected, AA contrast minimum.
- **Mobile-first:** All CSS starts at mobile, scales up with `@media (min-width: ...)`.

## Performance Targets

| Metric | Target |
|---|---|
| PageSpeed (mobile) | 90+ |
| LCP | < 1.5s |
| CLS | < 0.05 |
| FID/INP | < 100ms |
| Total CSS | < 50 KB |
| Total JS | < 80 KB |

### Performance rules

- All images: WebP format, lazy loading (except hero/above-fold)
- Fonts: local @font-face with `font-display: swap`, preload critical weights
- No render-blocking resources
- Critical CSS inlined in `<head>`
- Defer all non-critical JS

## Theme File Structure

```
dsb-theme/
├── style.css                    # Theme header (required by WP)
├── functions.php                # Theme setup, enqueues, hooks
├── header.php                   # <head>, announcement bar, site header
├── footer.php                   # Site footer
├── front-page.php               # Homepage
├── archive-product.php          # Shop / product archive
├── taxonomy-product_cat.php     # Brand/category pages
├── single-product.php           # Product detail page
├── page.php                     # Generic page template
├── 404.php                      # Not found page
├── searchform.php               # Search form
├── template-parts/
│   ├── marquee-bar.php          # Announcement marquee
│   ├── hero-section.php         # Homepage hero
│   ├── brand-logos.php          # Brand logo scrolling strip
│   ├── collection-grid.php      # Numbered collection cards
│   ├── product-card.php         # Single product card in grid
│   ├── reviews-grid.php         # Reviews display
│   ├── about-section.php        # About/trust section
│   ├── product-gallery.php      # Swipeable product images
│   ├── stock-urgency.php        # Dynamic stock message
│   ├── size-selector.php        # Size button grid
│   ├── size-chart-modal.php     # Interactive size chart
│   ├── delivery-timeline.php    # Visual delivery estimate
│   ├── trust-block.php          # "Bestel met een gerust hart"
│   ├── sticky-cart-bar.php      # Sticky add-to-cart
│   ├── smart-upsell.php         # Upsell carousel
│   └── cart-drawer.php          # Slide-in cart
├── woocommerce/
│   ├── archive-product.php      # Product loop override
│   ├── content-product.php      # Single product in loop
│   ├── single-product/
│   │   ├── title.php
│   │   ├── price.php
│   │   ├── add-to-cart/
│   │   └── meta.php
│   ├── cart/
│   └── checkout/
├── assets/
│   ├── css/
│   │   ├── tailwind.config.js
│   │   ├── input.css
│   │   └── style.css            # Compiled output
│   ├── js/
│   │   ├── main.js              # Core: drawer, marquee, scroll animations
│   │   ├── cart.js              # Cart drawer AJAX
│   │   ├── gallery.js           # Product image carousel
│   │   ├── size-chart.js        # Size calculator logic
│   │   └── filters.js           # Shop page filters
│   └── fonts/
│       ├── GeistVF.woff2
│       └── GeistMonoVF.woff2
├── inc/
│   ├── woocommerce.php          # WooCommerce hooks, filters
│   ├── acf-fields.php           # ACF field registration
│   ├── rest-api.php             # Custom REST endpoints
│   ├── theme-setup.php          # Menus, widget areas, image sizes
│   └── enqueue.php              # Script/style enqueuing
└── screenshot.png
```

## Deploy Notes

The site currently runs on WordPress with Elementor. After building:

1. Install and activate `dsb-theme`
2. Install and activate all custom plugins
3. Configure ACF fields and populate content
4. Test thoroughly
5. Switch theme: `wp theme activate dsb-theme`
6. Deactivate Elementor
7. Clean up Elementor data from database

## WooCommerce Integration Notes

- Product images are already in the media library — reuse them
- Product data (prices, stock, variations) stays in WooCommerce
- Size variations use WooCommerce's native variable product system
- Cart uses WooCommerce AJAX endpoints for add/remove/update
- Checkout stays default WooCommerce (styled to match)
- Payment methods: Mollie (iDEAL, credit cards, etc.)

## Important Business Context

- All products are variable products with size variations
- Some products show "valt 1 maat kleiner" (runs 1 size smaller) — this needs to be shown prominently
- "Laatste maat" and "Bijna uitverkocht" badges already exist — base on real stock
- Free shipping on ALL orders (USP — no minimum)
- For 17:30 besteld, vandaag verzonden (cutoff time)
- WhatsApp is the primary customer service channel
- The site must feel premium, trustworthy, and exclusive
