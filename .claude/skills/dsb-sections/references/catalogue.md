# Section catalogue

What exists, what each one is for, and what is still missing. Reuse before you
invent — a new component that duplicates one of these is how a site stops
looking like one site.

---

## Chrome

| Component | What it is |
|---|---|
| `AnnouncementBar` | Ink marquee of five trust messages. Fast, `plain` (no mask), always on. |
| `Header` | Sticky. Transparent over a dark hero, ink once scrolled. Hamburger drawer on mobile with **category thumbnails** (borrowed from a product image — categories carry none). Nav data lives in `src/lib/nav.ts`, not in the component, because `Header` is `"use client"`. |
| `Footer` | Four columns, newsletter, payment chips, giant `DRIPSTOREBRO` watermark at `12.8vw`. |
| `Logo` | The traced wordmark, vector. Light and dark variants. |

## Repeating pieces

| Component | Props worth knowing |
|---|---|
| `SectionHead` | `eyebrow`, `title` (JSX, use `.tone-em`), `intro`, `link`, `dark`, `align`. Carries `.reveal-quiet` itself. |
| `Carousel` | Scroll-snap rail, arrows, bordeaux progress bar. Children are cards. |
| `ProductRail` | `SectionHead` + `Carousel`, plus `filterByBrand` for the chip filter. The default way to show products. |
| `FilteredRail` | Brand chips with live counts over a rail. Used by the bestsellers section. |
| `ProductCard` | Image swap on hover (`:has()`-guarded), sale badge, brand, short name, price, "Gratis verzending". |
| `Marquee` | `duration`, `gap`, `plain`. Pauses on hover, off under reduced motion. |
| `BrandStrip` | The brand marquee. No heading — it reads as texture, not a section. |
| `AccentBand` | The bordeaux band. **The** region the accent owns. |
| `ScrollReveal` | One global IntersectionObserver for `.reveal` / `.reveal-clip`, plus a MutationObserver and a scroll sweep so late-mounted nodes still fire. Mounted once in the layout. |

## Homepage

The order and on/off state come from DSB Store Manager → Homepage
(`homepage.sections` in `defaults.json`); `src/app/page.tsx` maps each id to a
component. Default: `hero` → `bestsellers` → `lifestyle` → `brands` → `new` →
`categories` → `reviews` → `sale` → `faq` → `final_cta` (off by default:
`spotlight`, `comparison`, `steps`).

- **`HeroCampaign`** — everything sits ON the photograph. Phone: the portrait
  photo at its own proportions, copy from 42% of its height (under the
  shop's sign), tiles/buttons/promises over the darkened foot. Tablet and
  desktop: the photo fills the hero, copy left and the 3×2 tiles right in a
  band along the foot. The landscape photo from 1024px and on a tablet held
  sideways; the portrait one on a tablet held upright. The headline is sized
  from its column (`cqi`) so each sentence stays on one line. Line two is a
  bordeaux shimmer — never pink: keep every gradient stop a saturated wine
  red. Tiles are shoe brands only, smoked glass on a dark photo, and their
  label sizes to the tile (container queries), never to the screen.
- **`CollectionGrid`** — numbered dark tiles, asymmetric on desktop, **2×2 on
  mobile** by request.
- **`PhotoReviews`** — "Gedragen door onze klanten". Plugin reviews when there
  are any; until then the shop's own published reviews (name, headline, text,
  five stars — verbatim, `src/content/store-reviews.ts`) interleaved with the
  real customer photos. Words and photos stay separate tiles: a review never
  borrows a photo it did not come with.
- **`Comparison`** — "Waarom DripStoreBro en niet de rest?" table. The
  strongest trust block on the page.
- **`Steps`** — "Zo werkt het", three steps on a connecting line.
- **`Faq`** — numbered accordion, objection-handling.
- **`FinalCta`** — dark close with a bordeaux glow.

## Product page

Server (`page.tsx`) composes: breadcrumb → `ProductPageClient` →
`ProductRail` (same brand) → `AccentBand` → `ProductRail` (cross-department) →
`PhotoReviews` → `Faq` → `BrandStrip`.

`ProductPageClient` is the only client part — gallery, price, size, stock,
action. Inside it:

| Component | Note |
|---|---|
| `ProductGallery` | Scroll-snap swipe on mobile with a filmstrip progress rule; vertical thumbnail rail and a single stage on desktop. Fixed aspect so the buy column never jumps. |
| `TrustBlock` | "Bestel met een gerust hart", 2×2 hairline grid. Sits under the price because that is where doubt arrives. Deliberately **not** bordeaux, so the button below stays the loudest thing. |
| `SizeSelector` | Real availability. Struck-through means genuinely sold out. Shows the remaining-size count when it is three or fewer. |
| `StockUrgency` | Reads the selected variation's own `low_stock_remaining`. Pulsing bordeaux dot at one pair left. |
| `DeliveryTimeline` | Three nodes with real dates, computed on the server by `getDeliveryPlan()` in `src/lib/commerce.ts`: Amsterdam time, the configured cutoff (17:30), shipping and delivery days, Dutch public holidays; a pre-order size shows its own lead time instead. Takes `delivery` and `inStock` as props — never calls `new Date()` itself, so the labels cannot drift against the visitor's clock. |
| `SizeChartModal` | Tabs sneakers / tops / trousers, each with a calculator — foot length, length+weight, waist — and the matching row highlighted. Escape closes, body scroll locks. |
| `ProductAccordion` | Maat & pasvorm / Verzending & retour / Over dit model. Hairlines only. |
| `StickyCartBar` | Watches `#add-to-cart-section` with an IntersectionObserver rather than a pixel offset, so it is correct on every viewport. |

## Collection page

`src/app/collectie/[slug]/page.tsx` — repeating brand-name marquee header,
count label, product grid. **Still on the older styling.** When you touch it:
sort dropdown, inline trust badges every 8 products, and `SectionHead` for the
header.

## Not built yet

Ranked by what each would be worth.

1. **Cart drawer** — slide-in from the right, line items with size, quantity
   steppers, "Aanbevolen voor jou" rail, subtotal, `btn-dark` to checkout,
   trust badges. Spec'd in `CLAUDE.md`, not written.
2. **Collection filters** — size, brand, price, in-stock-only. The catalogue is
   234 products across 53 categories; browsing it without filters is the
   biggest friction left.
3. **Search** — the header icon is inert. Store API supports `?search=`.
4. **Recently viewed** — localStorage, a rail at the foot of the product page.
5. **Back-in-stock capture** — on a sold-out size, ask for an email. Most
   variations hold one pair, so this fires often.
6. **Over Ons / Contact pages** — the footer links to them; they do not exist.

When you add one, add it here.
