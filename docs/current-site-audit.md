# DripStoreBro — Current Site Audit

## Technical Stack (current)
- **WordPress:** 6.7.12
- **WooCommerce:** 10.3.8
- **Theme:** Elementor-based (Flavor or custom starter)
- **Page Builder:** Elementor 4.1.3 (to be removed)
- **SEO:** AIOSEO 5.0.2
- **Analytics:** Site Kit by Google 1.188.0
- **Email:** Sender.net 2.12.6
- **Language:** nl_NL

## Current Homepage Issues

### Announcement Bar
- "VOOR 17:30 BESTELD, VANDAAG VERZONDEN" + "GRATIS VERZENDKOSTEN OP ALLE ORDERS" with rocket emoji
- Also has "Spring Fashion Sale: Time to refresh your wardrobe. Shop Now" — this is an Elementor template text that shouldn't be there
- **Fix:** Custom marquee with proper Dutch messages, no leftover template text

### Brand Grid
- Shows 8 brand tiles with images: Prada, Chanel, Nike, Loro Piana, Hermès, Dior, LV, Amiri
- Images are doubled (shown twice) — likely Elementor hover effect
- **Fix:** Clean single image per brand, hover effect

### Collections Section
- "De nieuwste collecties" with 3 cards: Bestsellers, Loro Piana, SALE
- Basic layout, not very engaging
- **Fix:** Rewear-style numbered collection grid with 10+ collections

### Reviews Section
- "WAT ONZE KLANTEN VAN DRIPSTOREBRO VINDEN"
- 4 text reviews with product photos
- Reviews: Erhan D., Milo W., Maria L., Mees K.
- Has star ratings and customer names
- **Fix:** More visual, photo-first review cards

### About Section
- 3 blocks: "Over DripStoreBro", "Onze kwaliteit", "Neem Contact op"
- Good content, but basic Elementor layout
- Photos of products and packaging
- WhatsApp link: +31685609553
- **Fix:** Cleaner layout, same content

### Footer
- Very minimal — just shopping cart widget
- Missing: proper navigation, payment icons, contact info
- **Fix:** Full 4-column footer

## Current Category Page Issues

### Filter
- Has filter button but unclear what it filters
- Sort: dropdown with standard WooCommerce options
- Shows "234 Products Found" for all products
- **Fix:** Clean sort dropdown, proper count per category

### Product Cards
- Double images (Elementor hover swap)
- Brand name linked to /merk/ taxonomy
- Sale badge with percentage
- "Toevoegen aan winkelwagen" or "Opties selecteren" buttons
- Stock labels: "Laatste maat", "Bijna uitverkocht"
- **Fix:** Rewear-style cards with clean hover, CTA text

## Current Product Page Issues
(Need to scrape a specific product page — but based on category page data)

- Variable products with size selection
- "valt 1 maat kleiner" sizing notes on some products
- Sale prices prominently shown
- Multiple product images (5-8 per product)
- **Fix:** Full Rewear-style product page with trust block, timeline, size chart

## What to Keep
1. **Product data** — all 234 products, images, prices, variations stay in WooCommerce
2. **AIOSEO** — keep for SEO continuity
3. **Site Kit** — keep for analytics
4. **Sender.net** — keep for email marketing
5. **Brand taxonomy** (/merk/) — useful for brand pages
6. **Customer reviews content** — reuse in new review section
7. **About/quality text** — reuse in new about section

## What to Remove
1. **Elementor** — all data, metadata, CSS, JS
2. **Current theme**
3. **"Spring Fashion Sale" banner** — template leftover
4. **Double image loading** — Elementor artifact
5. **Cart widget in footer** — replace with proper footer

## WooCommerce Configuration to Verify
- Payment: Mollie (iDEAL, credit cards)
- Shipping: free shipping on all orders
- Currency: EUR
- Tax: included in price (BTW)
- Stock management: enabled per variation
- Product types: simple + variable
- Attributes: Maat (size) as global attribute
