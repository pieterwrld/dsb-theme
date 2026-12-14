---
name: dsb-sections
description: Build or restyle a section, page or component of the DripStoreBro storefront (dsb-theme) — homepage, collection page, product page, cart drawer, or the WordPress port of any of them. Use when adding a new section, reworking an existing one, wiring WooCommerce product data, or writing Dutch storefront copy. Covers the design contract, the conversion patterns, and the Store API's traps.
---

# Building sections for DripStoreBro

A Dutch luxury sneaker storefront. Currently a Next.js demo; the end product is
a custom WordPress theme. The visual target is RE:WEAR (rewearofficial.nl) and
ryanfashionshop.com — editorial, confident, product-led.

Read `DESIGN.md` at the repo root first. It is the contract, and it is derived
from shipped code. This skill is how to apply it.

## The order of work

1. **Check the data before designing.** Half the bad sections on this site came
   from inventing numbers the API already had, or from assuming a field exists.
   `references/woocommerce.md` has the endpoints and the traps.
2. **Pick the pattern.** `references/catalogue.md` lists every section that
   exists, what it is for, and which are still missing. Reuse before inventing.
3. **Write the copy in Dutch, out loud.** `references/conversion.md` has the
   voice and the lines that work. Dutch shoppers read `€ 199,95`, `4–7
   werkdagen`, `maat 42`.
4. **Compose from `globals.css`.** `.shell`, `.display-*`, `.btn`, `.num`,
   `.reveal-quiet`. New CSS only when nothing fits, and then into `globals.css`
   with a comment saying why.
5. **Render it and look at it.** 1440×900 and 390×844, in Chromium, before you
   say it works.

## Non-negotiables

**Never put a number on the page that the API did not give you.** No invented
stock counts, no fabricated star ratings, no "23 mensen bekijken dit nu". This
shop's real scarcity is genuine — most variations hold one or two pairs — so
the truth already converts. Every product currently reports `review_count: 0`;
render a rating only when that is non-zero.

**Bordeaux means sale, urgency, or press-me.** Nothing else. See `DESIGN.md` §1.

**One focal motion sequence per page.** The hero has it. Everything else fades
quietly. A generic fade-and-rise on every section is not a design.

**Mobile is the design, not the fallback.** Most of this traffic is a phone in
one hand. The thumb reaches the bottom third: that is where the action goes.

## Composing a section

```tsx
<section className="py-20 md:py-28 bg-[var(--color-bg-off)]">
  <div className="shell">
    <SectionHead
      eyebrow="Meer van Hermès"
      title={<>Dezelfde <span className="tone-em">signatuur</span></>}
      intro="Andere modellen die nu op voorraad liggen."
      link={{ label: "Bekijk de collectie", href: "/collectie/hermes" }}
    />
    <div className="mt-12">
      <Carousel>{products.map(p => <ProductCard key={p.id} product={p} />)}</Carousel>
    </div>
  </div>
</section>
```

`SectionHead` already carries `.reveal-quiet`, the eyebrow rule and the dark
variant. `ProductRail` wraps the whole pattern including an optional brand
filter — use it unless the section needs a different body.

Alternate `bg-white` and `bg-[var(--color-bg-off)]` down the page, and put
`AccentBand` where the page needs a breath of bordeaux.

## Server or client

Keep sections server components. Reach for `"use client"` only for the part
that reacts to a click, and keep it as small as possible — on the product page
that is the buy column alone, with the rails rendered on the server.

A `"use client"` module's exports become client references when a server
component imports them, so shared constants and data helpers belong in
`src/lib/`, never in a component file. `fetchNavThumbs` broke exactly this way
once: the drawer silently rendered no thumbnails.

## References

- `references/catalogue.md` — every section, what it does, what is missing
- `references/conversion.md` — the conversion patterns and the Dutch copy
- `references/woocommerce.md` — the Store API: endpoints, shapes, traps
