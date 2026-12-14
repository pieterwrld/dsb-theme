# WooCommerce Store API — what this catalogue actually returns

Base: `https://dripstorebro.com/wp-json/wc/store/v1`

Public, no auth, CORS-open. `dripstorebro.com` is an allowed host from the
session proxy, so you can `curl` it directly to check a shape before coding
against it. **Do that.** Most of the wrong code on this site came from assuming
a field rather than looking.

All helpers live in `src/lib/woocommerce.ts`.

---

## The trap that matters most: sizes

A variable product has two different lists and they are **not** the same.

```
attributes[].terms   →  every size the attribute DEFINES   (36 … 46, eleven)
variations[]         →  the sizes that actually EXIST      (often two to six)
```

`Hermès Bouncing Burgundy White` defines eleven sizes and sells six: 38, 42,
43, 44, 45, 46. Reading `terms` and marking them all available — which an
earlier version did — tells the customer the shop has stock it does not have.

The products list hides variations unless you ask by parent:

```
GET /products?type=variation&parent={id}&per_page=100
```

One request, every size, each with its own `is_in_stock`,
`low_stock_remaining` and `stock_availability.text` (already Dutch:
"Slechts 1 resterend op voorraad"). `?include=` does **not** work for
variations; `?parent=` alone returns `[]`.

`buildSizeOptions(product, variations)` does the join: it unions the attribute
terms with the live variation values, marks each in or out of stock, sorts
numerically with a letter-size fallback (XXS…4XL), and returns
`{ name, available, stock, variationId }`.

## The second trap: a slug can be a variation

`/products?slug=hermes-bouncing-sneakers-black-black-leather` returns an object
with `type: "variation"`, `parent: 10703`, `variation: "Maat: 40"`, one image
and **zero attributes**. Rendering it gives a product page with no gallery and
no size ladder, which then falls back to a hardcoded list of fake sizes.

`fetchProduct` resolves this: anything with `type === "variation"` is swapped
for its parent before it reaches a component. Keep that behaviour.

## Prices

Integer minor units plus `currency_minor_unit`, not decimals.
`prices.price = "19995"` with `minor_unit: 2` is €199,95. `getFormattedPrice`
returns `{ current, original, discount }` already formatted `nl-NL`, with
`original` and `discount` null when the product is not on sale.

Render every price with `.num` — see `DESIGN.md` §3.

## Names and brands

Names arrive HTML-encoded (`Herm&egrave;s`) and some carry WordPress sort
prefixes (`13. Hermès Bag Men Black`).

- `decodeEntities(s)` — entities to characters
- `cleanName(s)` — decode plus strip a leading `12. `
- `getBrand(product)` — the brand label
- `getShortName(product, brand)` — name with the brand prefix removed, so a
  card does not say the brand twice

`getBrand` is not a one-liner, and the complexity is earned. The catalogue has
53 categories mixing brands, departments and model lines. Three layers:

1. `PRIMARY_BRAND_SLUGS` wins first, so a Margiela filed under
   `hermes-bouncing` still reads Margiela.
2. `BRAND_DISPLAY_NAMES` maps model-line slugs to their house — `tactic` is
   Louis Vuitton, `chrono` is Dior, every `*-walk` is Loro Piana. These were
   found by auditing all 234 products; both were mislabelled Prada before.
3. Otherwise the first non-department category, stripped of its sort prefix and
   matched against `KNOWN_BRANDS`.

`NON_BRAND` holds the department slugs (`men-shoes`, `tassen`, `sale`, …).
Adding a category to WordPress may mean adding it here. Re-run the audit after
any catalogue change: a label that is not echoed in the product's own name is
usually wrong.

## Categories have no images

`GET /products/categories?per_page=100` returns 53 categories, **0 with an
image** (verified). Any category thumbnail has to borrow the first image of a
product inside it — that is what `fetchNavThumbs` does, cached an hour, since
nav imagery changes far slower than stock.

## Caching

`next: { revalidate: 300 }` for products, `600` for categories, `3600` for nav
thumbnails. The product page is `force-dynamic` so stock is never stale behind
a cached page.

## Catalogue facts

234 products. `loro-piana` 62, `hermes` 44, `nike-travis-scott` 19, `dior` 18,
`louis-vuitton` 16, `tactic` 15, `prada` 14, `bestsellers` 14, `chanel` 13,
`sale` 12, `trainers` 10 (all Chanel), `asics` 8, `brunello-cucinelli` 8,
`dior-b30` 8, `chrono` 2 (both Dior).

Every product sampled reports `review_count: 0` and `average_rating: "0"`.
There are no reviews in WooCommerce. Do not render stars from this.

## Quick checks

```bash
# one product, with its real variation ids
curl -s "https://dripstorebro.com/wp-json/wc/store/v1/products?slug=SLUG" | python3 -m json.tool | head -60

# the sizes that genuinely exist, with stock
curl -s "https://dripstorebro.com/wp-json/wc/store/v1/products?type=variation&parent=ID&per_page=50" \
  | python3 -c "import json,sys; [print(v['variation'], v['is_in_stock'], v['low_stock_remaining']) for v in json.load(sys.stdin)]"
```

## Porting to WordPress

None of this changes. In the theme the same data comes from
`$product->get_available_variations()` and `$variation->get_stock_quantity()`,
and the same two traps apply: the attribute terms are not the stock, and a
variation is not a product.


## Sizes: never read them from `attributes[].terms`

The size attribute on this store is a **local** attribute, not a taxonomy
(`taxonomy: null`). Three consequences, each of which has already cost a day:

1. `attributes[].terms` lists **every size the attribute defines** — all twelve,
   35 to 46 — for every variable product, whether or not a single one exists.
   Dior B27 Beige Suede advertises twelve sizes and has **zero** variations.
   A filter built on terms matches every product against every size.
2. `/products/collection-data?calculate_attribute_counts=…` returns
   `{"price_range":null,"attribute_counts":[],…}`. The facet endpoint cannot
   see a local attribute, so it is useless here.
3. `?include=` and a bare `?parent=` both return `[]`. Only
   `?type=variation&parent={id}` returns a product's variations.

**Read the whole catalogue at once instead.** `?type=variation&per_page=100`
with no parent returns every variation on the store — 725 over 8 pages — and
each one carries its own `parent` id. `fetchSizeIndex()` pages through them in
parallel and returns `{ parentId: ["40", "42", …] }` of in-stock sizes only.

Asking per product is the obvious implementation and it is a trap: 162 products
took **17.4 s** against this WordPress, and the time-boxed version silently
returned a *partial* index — Loro Piana size 40 came back as 13 products when
the truth is 24. The bulk read takes ~4 s cold, is shared by every collection
page through the fetch cache, and is complete.

## A variable product with no variations reports `price: "0"`

…while still claiming `is_in_stock: true`. Roughly one product in fourteen.
Use `isPriceless(product)` and show "Prijs op aanvraag" with a WhatsApp ask;
never render the zero, never offer an add-to-cart that cannot work, and sort
those products to the **bottom** of a price sort rather than the top.
