# DripStoreBro — Build Plan & Prioritized Task List

## Phase 0: Setup (Day 1)

### 0.1 Repository & Environment
- [ ] Create GitHub repo: `dsb-theme` (or monorepo with plugins)
- [ ] Set up WordPress development environment
- [ ] Connect to dripstorebro.com via SSH or REST API deploy endpoint
- [ ] Verify WooCommerce REST API access (products, categories, variations)

### 0.2 Theme Scaffolding
- [ ] Create `dsb-theme/` with WP theme headers
- [ ] Set up Tailwind CSS build pipeline
- [ ] Install Geist fonts (Sans + Mono) locally
- [ ] Create `functions.php` with theme support, menus, image sizes
- [ ] Set up design tokens in CSS custom properties
- [ ] Create base layout: `header.php`, `footer.php`, `style.css`

### 0.3 Content Management
- [ ] Set up ACF Pro or custom content framework
- [ ] Register fields for: hero, collections, announcements, reviews
- [ ] Create admin options page

---

## Phase 1: Product Page (HIGHEST PRIORITY)

The product page is where conversions happen. Build it first.

### 1.1 Product Gallery
- [ ] Swipeable image carousel with thumbnails
- [ ] Left/right arrows
- [ ] Discount badge overlay
- [ ] Mobile: full-width swipe, desktop: thumbnails on side or below

### 1.2 Price Block
- [ ] Sale price (large) + strikethrough original + percentage
- [ ] "Incl. btw · Gratis verzending" text
- [ ] Geist Mono for prices

### 1.3 Trust Block — "Bestel met een gerust hart"
- [ ] Card with headline + subtitle
- [ ] 4 USP checkmarks
- [ ] Styled as a reassuring, calm block

### 1.4 Size Selector
- [ ] Button grid pulling sizes from WooCommerce variations
- [ ] Out-of-stock sizes greyed/strikethrough
- [ ] "valt 1 maat kleiner" note when applicable
- [ ] "Maattabel" link

### 1.5 Stock Urgency
- [ ] Dynamic messages based on real stock:
  - 1: "Laatste op voorraad — wees er snel bij!"
  - 2: "Nog 2 op voorraad — twijfel niet!"
  - 3-6: "Bijna uitverkocht"
  - 7+: "Op voorraad · klaar voor verzending"
- [ ] Green dot for available, pulsing red for urgency

### 1.6 Add to Cart
- [ ] Quantity selector (−/+)
- [ ] Full-width CTA button
- [ ] Loading state animation

### 1.7 Delivery Timeline
- [ ] Visual 3-step progress (Besteld → Verzonden → Bezorgd)
- [ ] Dynamic date calculation (skip weekends, 17:30 cutoff)
- [ ] Express option mention

### 1.8 Size Chart Modal
- [ ] 3 tabs: Sneakers / Tops / Broeken
- [ ] Interactive calculator per tab
- [ ] Full size tables
- [ ] Tips and advice text

### 1.9 Sticky Add-to-Cart Bar
- [ ] Fixed bottom bar
- [ ] Product info + size + price + CTA
- [ ] Show/hide based on scroll position (IntersectionObserver)

### 1.10 Upsell Section
- [ ] "Maak je outfit compleet" carousel
- [ ] Brand/category-aware product suggestions

---

## Phase 2: Collection / Category Page

### 2.1 Category Header
- [ ] Running text marquee with brand/collection name
- [ ] Dynamic based on current category

### 2.2 Title + Count
- [ ] Category name H1
- [ ] Product count
- [ ] Subtitle

### 2.3 Sort Controls
- [ ] Dropdown: Populair, Prijs laag-hoog, Prijs hoog-laag, Nieuwste
- [ ] AJAX sorting (no page reload)

### 2.4 Product Grid
- [ ] 2 col mobile / 3 tablet / 4 desktop
- [ ] Product card with image hover swap
- [ ] Discount badge, brand, name, price, CTA
- [ ] Infinite scroll or load more

### 2.5 Inline Trust Badges
- [ ] "Gratis verzending · 30 dagen retour · Veilig betalen"
- [ ] Inserted every 4-8 products

---

## Phase 3: Homepage

### 3.1 Marquee Announcement Bar
- [ ] Continuous scroll with trust messages
- [ ] Admin editable

### 3.2 Header Navigation
- [ ] Logo, hamburger (mobile), search, account, cart
- [ ] Clean, minimal design
- [ ] Cart count badge

### 3.3 Hero Section
- [ ] Full-width with product imagery
- [ ] Headline with italic emphasis
- [ ] CTA button
- [ ] Trust badges row below

### 3.4 Brand Logos Scroll
- [ ] Infinite horizontal scroll
- [ ] All brand logos
- [ ] Link to collection pages

### 3.5 Collection Grid
- [ ] Numbered cards (01, 02, 03...)
- [ ] Image + name + "Bekijken →"
- [ ] Admin editable

### 3.6 Bestsellers Carousel
- [ ] Product cards from bestseller category
- [ ] Reuses product card component

### 3.7 Reviews Section
- [ ] Photo review cards
- [ ] Star ratings
- [ ] Customer names
- [ ] Admin manageable

### 3.8 About Section
- [ ] "Over DripStoreBro" with photo
- [ ] Quality guarantee
- [ ] WhatsApp CTA

### 3.9 Footer
- [ ] 4 columns
- [ ] Payment icons
- [ ] Newsletter (optional)

---

## Phase 4: Cart & Checkout

### 4.1 Cart Drawer
- [ ] Slide-in from right
- [ ] Product list with quantity controls
- [ ] Recommended products
- [ ] Subtotal + CTA
- [ ] Trust badges

### 4.2 Checkout Styling
- [ ] Match theme design
- [ ] Keep WooCommerce default flow
- [ ] Style form fields and buttons

---

## Phase 5: Polish & Performance

### 5.1 Animations
- [ ] Scroll reveal animations (IntersectionObserver)
- [ ] Smooth page transitions
- [ ] Loading states
- [ ] Hover effects

### 5.2 Performance
- [ ] Optimize images (WebP, lazy load)
- [ ] Inline critical CSS
- [ ] Defer non-critical JS
- [ ] Target: 90+ PageSpeed mobile

### 5.3 SEO
- [ ] Semantic HTML
- [ ] Structured data (Product, BreadcrumbList)
- [ ] Meta descriptions per page
- [ ] AIOSEO compatibility

### 5.4 Accessibility
- [ ] Keyboard navigation
- [ ] Screen reader labels
- [ ] Focus styles
- [ ] Color contrast

---

## Phase 6: Deploy & Switch

### 6.1 Staging Test
- [ ] Full site review
- [ ] All pages tested
- [ ] Mobile + desktop
- [ ] Cart flow tested end-to-end

### 6.2 Go Live
- [ ] Activate dsb-theme
- [ ] Deactivate Elementor
- [ ] Clean database
- [ ] Clear caches
- [ ] Verify everything

---

## Technical Integration Notes

### WooCommerce REST API
- Products: `GET /wp-json/wc/v3/products`
- Categories: `GET /wp-json/wc/v3/products/categories`
- Variations: `GET /wp-json/wc/v3/products/{id}/variations`
- Cart: Use WooCommerce AJAX (`wc_add_to_cart`, `wc_ajax`)

### SSH / Deploy
- If SSH access: direct git pull deployment
- If REST deploy: custom endpoint like DOM project
- Need to set up deploy endpoint early

### Custom REST Endpoints to Build
- `POST /dsb/v1/update` — deploy theme + plugins
- `POST /dsb/v1/cache` — clear all caches
- `GET /dsb/v1/status` — health check

### Lessons from De Outfitman Build
1. **Content defaults in schema, not templates** — template fallbacks are never reached when a content framework resolves defaults from schema
2. **Test video autoplay** — always add `autoplay` + `playsinline` + `preload="metadata"` and a poster frame
3. **Build deploy endpoint early** — saves hours of SSH fumbling
4. **Variable product prices** — parent `regular_price`/`sale_price` are empty; must inspect variations
5. **Cache everything aggressively** — LiteSpeed/object cache flush after every deploy
6. **Stock messages from real stock** — never fake scarcity
7. **WhatsApp is king** — prominent, always accessible
