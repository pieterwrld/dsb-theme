# Lessons from De Outfitman Build

## What worked well — carry forward

### 1. Custom Content Framework (dom-content)
- Schema-driven admin: tab → group → field stored in one option
- `dom_c()` / `dom_c_bool()` / `dom_c_img()` / `dom_c_rows()` frontend helpers
- **Defaults come from the schema, not from template fallbacks** — this caught us once when template `__()` calls were never reached
- Build the same for DSB: `dsb-content` plugin with identical pattern

### 2. REST API Deploy Endpoint
- `POST /dom/v1/update` — deploys theme + all plugins in one call
- `POST /dom/v1/cache` — clears all caches (LiteSpeed + object cache)
- `POST /dom/v1/status` — health check
- Build this FIRST for DSB — saves enormous time

### 3. Black Friday / Campaign System
- `POST /dom/v1/black-friday` with actions: rapport, momentopname, aan, uit
- Per-product meta tracking what was changed
- Snapshot before changes for rollback
- **Build this as a general "campaign" system for DSB** — not BF-specific

### 4. Variable Product Handling
- Parent product `regular_price` / `sale_price` are EMPTY for variable products
- Must inspect individual variations for real prices and stock
- Parent `on_sale` is true if ANY variation is on sale
- Handle this correctly from day 1

### 5. Playwright for Live Verification
- Screenshots at deviceScaleFactor: 2 for high quality
- Check actual CSS computed styles
- Verify text content in rendered DOM
- Catch issues that grep alone misses

## What we'd do differently

### 1. Content defaults in schema from the start
The De Outfitman build had a moment where changing the default in `hero-video.php` didn't work because `dom_c()` reads defaults from `schema.php`, making the template's `__()` fallback dead code. **For DSB: define ALL defaults in the schema only, never in templates.**

### 2. Build the deploy pipeline on day 1
Several hours were lost to manual SSH commands before the deploy endpoint existed. **For DSB: first thing we build is the deploy endpoint.**

### 3. Mobile-first CSS from the start
Some components were built desktop-first and retrofitted. Mobile-first is faster and produces cleaner CSS. **For DSB: strict mobile-first, test at 390px width throughout.**

### 4. Test real product data early
The DOM build initially used placeholder data, then had to adjust when real products (variable products with 5+ variations) looked different. **For DSB: use real WooCommerce products from the start.**

### 5. Git workflow
Commit early, commit often, with clear messages. The DOM project had several large commits that would have been clearer as smaller ones. **For DSB: atomic commits per feature.**

## Technical patterns to reuse

### Marquee Animation (CSS-only)
```css
@keyframes marquee {
  0% { transform: translateX(0); }
  100% { transform: translateX(-50%); }
}
.marquee-track {
  display: flex;
  animation: marquee 30s linear infinite;
  width: max-content;
}
```
Duplicate the content so the loop is seamless.

### IntersectionObserver Scroll Reveal
```js
const observer = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.classList.add('revealed');
      observer.unobserve(e.target);
    }
  });
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
```

### Silver/Gold Shimmer
```css
@keyframes shim {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
}
.gold {
  background-image: linear-gradient(110deg, #B8860B, #D4AF37, #FBF0D0, #D4AF37, #C5A23C, #B8860B);
  background-size: 300% 300%;
  animation: shim 6s ease infinite;
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}
```

### Cart Drawer (AJAX)
- Use WooCommerce `wc_add_to_cart` AJAX action
- Update cart count in header without page reload
- Slide-in animation with CSS transform
- Overlay with click-outside-to-close

### Image Hover Swap (Product Cards)
```css
.product-card .img-hover {
  position: absolute;
  inset: 0;
  opacity: 0;
  transition: opacity 0.3s ease;
}
.product-card:hover .img-hover {
  opacity: 1;
}
```
Load second image with `loading="lazy"` to avoid performance hit.

## Admin / Content Patterns

### Options Page Schema
```php
'hero' => [
    'type'  => 'group',
    'label' => 'Hero-banner',
    'fields' => [
        'titel_1' => ['type' => 'text', 'label' => 'Kop regel 1', 'default' => 'De sneakers van'],
        'titel_2' => ['type' => 'text', 'label' => 'Kop regel 2 (cursief)', 'default' => 'het moment'],
        'subtitel' => ['type' => 'textarea', 'label' => 'Ondertitel'],
        'cta_tekst' => ['type' => 'text', 'label' => 'Knoptekst', 'default' => 'Ontdekken'],
        'cta_link' => ['type' => 'url', 'label' => 'Knopdoel'],
        'afbeelding' => ['type' => 'image', 'label' => 'Hero-afbeelding'],
    ],
],
```

### Repeater Fields for Editable Lists
```php
'collecties' => [
    'type'  => 'repeater',
    'label' => 'Collectie-kaarten',
    'fields' => [
        'naam'        => ['type' => 'text', 'label' => 'Naam'],
        'afbeelding'  => ['type' => 'image', 'label' => 'Foto'],
        'link'        => ['type' => 'url', 'label' => 'Link'],
    ],
],
```
