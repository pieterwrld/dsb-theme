# Competitor Analysis: RE:WEAR (rewearofficial.nl)

## Why This Competitor Matters

RE:WEAR is a Dutch sneaker store on Shopify with an exceptionally clean, conversion-focused design. DripStoreBro sells similar products (Dior, Hermès, LV, Asics, Nike) to a similar audience. RE:WEAR's UX patterns directly translate to higher conversion rates. We replicate the best elements on WordPress/WooCommerce.

**URLs studied:**
- Homepage: https://rewearofficial.nl
- Collection: https://rewearofficial.nl/collections/asics-nimbus
- Product: https://rewearofficial.nl/products/3sixteen-x-saucony-guide-7-v7-3-graphite?variant=55543604478290

---

## Homepage Breakdown

### 1. Announcement Bar / Marquee
- Continuous scrolling with 5 trust messages
- Messages: "Gratis verzending in 4–7 werkdagen", "Express: binnen 1–2 werkdagen", "Verkeerde maat? Makkelijk ruilen", "30 dagen retour", "Veilig betalen met iDEAL"
- Simple, clean — no emojis, no flashy colors
- **Replicate:** Same pattern, adapt messages for DSB

### 2. Hero Section
- Full-width with floating sneaker product shots on colored background
- Headline: "De sneakers van *het moment*" (italic emphasis on "het moment")
- Subtitle: "New Balance, Asics, Hermès… de modellen waar iedereen het over heeft. Beperkte voorraad, gratis verzending."
- CTA: "Ontdekken →"
- Below hero: 4 trust badges in a row (Topmerken, Gratis verzending, 30 dagen retour, Veilig betalen)
- **Replicate:** This hero pattern. Use floating product images of DSB's hero products (Dior B30, Hermès bag, etc.)

### 3. Brand Logos Scroll
- Infinite horizontal scroll of brand logos
- Two rows scrolling in opposite directions
- Logos: New Balance, Asics, Hermès (repeating)
- Each logo links to collection page
- **Replicate:** With DSB's brands: Dior, LV, Hermès, Prada, Nike, Amiri, Loro Piana, Chanel, Asics

### 4. Collection Grid — "Vind jouw stijl."
- Numbered cards (01, 02, 03… up to 10+)
- Each card: tall image + number overlay + collection name + "Bekijken →"
- Horizontal scrollable on mobile
- Collections: NB 9060, Asics Nimbus, NB 1906, NB 740, NB 1000, Asics Kayano, Asics 1130, etc.
- **Replicate:** Numbered cards for DSB collections: Dior B27, Dior B30, Hermès Bags, Nike Travis Scott, LV Trainer, LV Skate, Asics Kayano, Loro Piana, Prada, Amiri

### 5. Featured Products
- Product cards with hover image swap
- Discount badge and price
- "Gratis verzending" on each card
- **Replicate:** Bestsellers carousel with the same card style

### 6. Footer
- Minimal: brand name, navigation links, social icons
- Payment method icons
- **Replicate:** Clean 4-column footer

---

## Collection Page Breakdown

### Category Header
- Running text marquee: "ASICS NIMBUS" repeated across full width
- Multiple rows, alternating scroll directions
- Creates a bold, editorial entry point
- **Replicate:** Same pattern — "DIOR B30" or "HERMÈS BAGS" in running marquee text

### Title Block
- "Asics Nimbus" as H1
- "17 modellen" (product count)
- Subtitle: "Iconische modellen. Jouw kleur. Jouw stijl."
- Sub-subtitle: "Vind je paar."
- **Replicate:** Dynamic title + count + subtitle

### Sort Controls
- Dropdown: Uitgelicht, Meest relevant, Best verkopende, Alphabetical A-Z/Z-A, Price low-high/high-low, Date old-new/new-old
- **Replicate:** Simplified: Populair, Prijs laag-hoog, Prijs hoog-laag, Nieuwste

### Product Grid
- 2 columns mobile, 3 desktop
- Product card:
  - Main image with hover → second image (smooth fade)
  - Discount star badge: "✦ -50%"
  - **Brand name bold** above product name
  - Sale price bold + strikethrough original + percentage
  - "Gratis verzending" in smaller text
  - "Profiteer nu →" CTA link
- **Inline trust badges** after every 4 products: "Gratis verzending · 30 dagen retour · Veilig betalen"
- **Replicate:** ALL of this. The image hover swap, the inline trust badges, the CTA text.

---

## Product Page Breakdown (HIGHEST PRIORITY)

### Image Gallery
- 7 product images in tall format
- Main image with ← → arrows
- Thumbnail strip below with scrollable dots
- Discount badge in corner: "-50%"
- **Replicate:** Same layout. Use WooCommerce gallery images.

### Price + Title
- Product name as large H1
- Price: "€ 59,99" (sale) + strikethrough "€ 119,99" + "-50 %"
- "Incl. btw · Gratis verzending" below
- **Replicate:** Exact same layout

### Trust Block — "Bestel met een gerust hart" ⭐
This is THE key conversion element:
- Headline: "Bestel met een gerust hart"
- Subtitle: "Je bestelling wordt zorgvuldig ingepakt en snel verzonden."
- Checklist:
  - ✓ Veilig betalen met iDEAL
  - ✓ Gratis verzending (4–7 werkdagen)
  - ✓ Express: binnen 1–2 werkdagen
  - ✓ 30 dagen retour
- **Replicate:** This exact pattern. It's placed between price and size selector.

### Size Selector
- "Maat:" label with "Maattabel" link to open modal
- Full button grid: 36, 36.5, 37, 37.5... up to 46
- Unavailable sizes shown but not clickable
- Selected size: dark fill
- **Replicate:** Same pattern

### Stock + Add to Cart
- "Op voorraad · klaar voor verzending" in green
- Quantity: − 1 +
- "In winkelwagen ➜" full-width button
- **Replicate:** Same, plus our stock urgency messages

### Delivery Timeline ⭐
Visual step-by-step:
```
1. ✓ Besteld     — Vandaag
2. → Verzonden   — 14 dec
3. ○ Bezorgd     — 17 dec – 22 dec
```
- Shows actual calculated dates
- Below: "Gratis standaardbezorging in 4–7 werkdagen. Haast? Kies bij het afrekenen Express (€ 9,99) en heb je bestelling binnen 1–2 werkdagen."
- **Replicate:** This is incredibly effective. Build dynamic date calculation.

### Payment Icons
- Small row: iDEAL, Wero logos
- **Replicate:** Show all accepted payment methods

### Size Advice
- "Maat & pasvorm" section
- "Valt normaal. Twijfel je tussen twee maten? Neem de grotere maat, of gebruik de calculator in de maattabel."
- Link: "Open de maattabel →"
- **Replicate:** Same, plus product-specific sizing notes

### Interactive Size Chart Modal ⭐
- **3 tabs:** Sneakers / Tops / Broeken
- **Sneakers tab:**
  - Input: voetlengte (cm) + optionally your usual size
  - Calculator: enter cm → get recommended EU size
  - Full table: EU maat ↔ Voetlengte (cm)
  - Rows from 35 to 48 with "niet in dit model" for unavailable sizes
  - Tips: "Brede voet of dikke sokken: neem een halve maat groter"
- **Tops tab:**
  - Input: lengte (cm) + gewicht (kg)
  - Fit preference: Strak / Normaal / Oversized
  - Table: Maat ↔ Borstomtrek ↔ Lengte ↔ Gewicht
  - XS through XXL
- **Broeken tab:**
  - Input: taille (cm) + heupomtrek (cm)
  - Table: Maat ↔ Jeans (W) ↔ Taille ↔ Heupomtrek
  - XS (W28) through XXL (W38)
- Final: "Maten kunnen per model iets verschillen. Twijfel je? Stuur ons een bericht."
- **Replicate:** This entire modal. It massively reduces returns and builds buyer confidence.

### Sticky Add-to-Cart
- Fixed bar at bottom of viewport
- Shows: product thumbnail, name, selected size, price, "In winkelwagen ➜"
- Appears when user scrolls past main CTA button
- **Replicate:** Same

---

## What RE:WEAR Does Better Than Current DSB

| Element | Current DSB | RE:WEAR | Priority |
|---|---|---|---|
| Trust block on product | None | "Bestel met een gerust hart" | P0 |
| Delivery timeline | None | Visual 3-step with real dates | P0 |
| Size chart | None | Interactive calculator + tables | P0 |
| Sticky add-to-cart | None | Fixed bar on scroll | P1 |
| Image hover swap | None | Smooth second image on hover | P1 |
| Collection header | Plain text | Running marquee text | P1 |
| Inline trust badges | None | Between products in grid | P2 |
| Numbered collection cards | Basic grid | Editorial numbered cards | P2 |
| Brand logos scroll | Static images | Infinite scroll strip | P2 |

---

## What DSB Should Keep / Add Beyond RE:WEAR

1. **WhatsApp integration** — RE:WEAR doesn't have this. DSB should keep prominent WhatsApp CTA
2. **Product sizing notes** — "valt 1 maat kleiner" per product is valuable
3. **Stock urgency messages** — More aggressive than RE:WEAR's simple "Op voorraad"
4. **Customer photo reviews** — RE:WEAR doesn't show reviews prominently
5. **Bundle deals** — potential for "Complete outfit" bundles
6. **Express shipping option** — RE:WEAR mentions it, DSB should offer it prominently
