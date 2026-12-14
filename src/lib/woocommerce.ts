const API_BASE = "https://dripstorebro.com/wp-json/wc/store/v1";

export interface ProductImage {
  id: number;
  src: string;
  thumbnail: string;
  /** WordPress's own size variants, e.g. "…-600x588.jpeg 600w, …". Every
      image but a stray handful carries one; see Photo for why it matters. */
  srcset?: string;
  name: string;
  alt: string;
}

export interface ProductPrice {
  price: string;
  regular_price: string;
  sale_price: string;
  currency_code: string;
  currency_symbol: string;
  currency_minor_unit: number;
}

export interface ProductAttribute {
  id: number;
  name: string;
  taxonomy: string;
  has_variations: boolean;
  terms: { id: number; name: string; slug: string; default: boolean }[];
}

export interface ProductVariation {
  id: number;
  attributes: { name: string; value: string }[];
  price: string;
  regular_price: string;
  sale_price: string;
}

export interface Product {
  id: number;
  name: string;
  slug: string;
  type: string;
  /** Set on a variation: the id of the variable product it belongs to. */
  parent?: number;
  /** Set on a variation: e.g. "Maat: 42". */
  variation?: string;
  stock_availability?: { text: string; class: string };
  permalink: string;
  on_sale: boolean;
  prices: ProductPrice;
  price_html: string;
  images: ProductImage[];
  categories: { id: number; name: string; slug: string }[];
  attributes: ProductAttribute[];
  variations: ProductVariation[];
  short_description: string;
  description: string;
  average_rating: string;
  review_count: number;
  is_in_stock: boolean;
  low_stock_remaining: number | null;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  description: string;
  parent: number;
  count: number;
  image?: { src: string; thumbnail: string; name: string; alt: string };
}

function formatPrice(priceStr: string, minorUnit: number): string {
  const num = parseInt(priceStr, 10) / Math.pow(10, minorUnit);
  return num.toLocaleString("nl-NL", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

/**
 * True when WooCommerce reports no sellable price.
 *
 * About one product in fourteen is a variable product with zero published
 * variations: WooCommerce then reports price "0" while still claiming
 * `is_in_stock: true`. Rendering that as "€ 0,00" is worse than rendering
 * nothing — it reads as a free pair of Diors — so the storefront asks instead.
 */
export function isPriceless(product: Product): boolean {
  return (parseInt(product.prices.price, 10) || 0) <= 0;
}

export function getFormattedPrice(product: Product): {
  current: string;
  original: string | null;
  discount: number | null;
} {
  const unit = product.prices.currency_minor_unit;
  const current = formatPrice(product.prices.price, unit);
  const regular = parseInt(product.prices.regular_price, 10);
  const sale = parseInt(product.prices.sale_price, 10);

  if (product.on_sale && regular > sale) {
    const original = formatPrice(product.prices.regular_price, unit);
    const discount = Math.round(((regular - sale) / regular) * 100);
    return { current, original, discount };
  }

  return { current, original: null, discount: null };
}

export async function fetchProducts(params?: {
  per_page?: number;
  page?: number;
  category?: string;
  orderby?: string;
  order?: string;
  on_sale?: boolean;
}): Promise<Product[]> {
  const searchParams = new URLSearchParams();
  if (params?.per_page) searchParams.set("per_page", String(params.per_page));
  if (params?.page) searchParams.set("page", String(params.page));
  if (params?.category) searchParams.set("category", params.category);
  if (params?.orderby) searchParams.set("orderby", params.orderby);
  if (params?.order) searchParams.set("order", params.order);

  const url = `${API_BASE}/products?${searchParams.toString()}`;
  const res = await fetch(url, { next: { revalidate: 300 } });
  if (!res.ok) throw new Error(`WooCommerce API error: ${res.status}`);
  return res.json();
}

export async function fetchProduct(idOrSlug: string): Promise<Product | null> {
  if (/^\d+$/.test(idOrSlug)) {
    const res = await fetch(`${API_BASE}/products/${idOrSlug}`, {
      next: { revalidate: 300 },
    });
    if (!res.ok) return null;
    return resolveToParent(await res.json());
  }

  const res = await fetch(
    `${API_BASE}/products?slug=${encodeURIComponent(idOrSlug)}&per_page=1`,
    { next: { revalidate: 300 } }
  );
  if (!res.ok) return null;
  const list: Product[] = await res.json();
  return list[0] ? resolveToParent(list[0]) : null;
}

/**
 * Some slugs in this catalogue resolve to a single VARIATION rather than its
 * variable parent — the parent then carries the gallery, the size ladder and
 * the sibling sizes, and the variation carries none of them. Always show the
 * parent, so the page never offers one size as if it were the whole product.
 */
async function resolveToParent(product: Product): Promise<Product> {
  if (product.type !== "variation" || !product.parent) return product;
  const parent = await fetchProductById(product.parent);
  return parent ?? product;
}

export async function fetchProductById(id: number): Promise<Product | null> {
  const res = await fetch(`${API_BASE}/products/${id}`, {
    next: { revalidate: 300 },
  });
  if (!res.ok) return null;
  return res.json();
}

export interface SizeOption {
  /** "42", "42.5", "M" … as WooCommerce spells it. */
  name: string;
  /** A purchasable variation exists AND it is in stock. */
  available: boolean;
  /** Units left when WooCommerce reports a low-stock count, else null. */
  stock: number | null;
  variationId: number | null;
}

/**
 * A variable product's `attributes[].terms` lists every size the attribute
 * DEFINES (36–46), not the sizes that exist. The purchasable sizes live in the
 * variations, which the products list hides unless asked for by parent. One
 * request returns them all, each with its own real stock.
 */
export async function fetchVariations(product: Product): Promise<Product[]> {
  if (product.type !== "variable" || product.variations.length === 0) return [];
  const res = await fetch(
    `${API_BASE}/products?type=variation&parent=${product.id}&per_page=100`,
    { next: { revalidate: 300 } }
  );
  if (!res.ok) return [];
  const list = await res.json();
  return Array.isArray(list) ? list : [];
}

/** "Maat: 42" -> "42". WooCommerce spells the attribute into the variation. */
export function variationSize(variation: Product): string {
  const raw = variation.variation ?? "";
  const afterColon = raw.split(":").slice(1).join(":").trim();
  return afterColon || raw.trim();
}

const LETTER_ORDER = ["XXS", "XS", "S", "M", "L", "XL", "XXL", "XXXL", "3XL", "4XL"];

export function sizeRank(name: string): number {
  const numeric = parseFloat(name.replace(",", "."));
  if (!Number.isNaN(numeric)) return numeric;
  const i = LETTER_ORDER.indexOf(name.trim().toUpperCase());
  return i === -1 ? 1000 : 500 + i;
}

/** The size attribute, whatever it is called on this product. */
export function getSizeAttribute(product: Product): ProductAttribute | null {
  const named = product.attributes.find((a) =>
    ["maat", "size", "pa_maat", "maten"].includes(a.name.toLowerCase())
  );
  return named ?? product.attributes.find((a) => a.has_variations) ?? null;
}

/**
 * The size ladder with REAL availability: every term the product offers, each
 * marked in or out of stock by whether a live variation backs it. Sizes the
 * attribute never defined but a variation does are added, so nothing
 * purchasable is hidden.
 */
export function buildSizeOptions(
  product: Product,
  variations: Product[]
): SizeOption[] {
  const attr = getSizeAttribute(product);

  const live = new Map<string, Product>();
  for (const v of variations) {
    const value = variationSize(v);
    if (value) live.set(value, v);
  }

  const names = new Set<string>([
    ...(attr?.terms.map((t) => decodeEntities(t.name)) ?? []),
    ...live.keys(),
  ]);

  const options = [...names].map((name) => {
    const v = live.get(name);
    return {
      name,
      available: Boolean(v?.is_in_stock),
      stock: v?.low_stock_remaining ?? null,
      variationId: v?.id ?? null,
    };
  });

  options.sort((a, b) => sizeRank(a.name) - sizeRank(b.name));
  return options;
}

export async function fetchCategories(): Promise<Category[]> {
  const res = await fetch(`${API_BASE}/products/categories?per_page=100`, {
    next: { revalidate: 600 },
  });
  if (!res.ok) throw new Error(`WooCommerce API error: ${res.status}`);
  return res.json();
}

export async function fetchCategoryBySlug(
  slug: string
): Promise<Category | null> {
  const categories = await fetchCategories();
  return categories.find((c) => c.slug === slug) || null;
}

export const BRAND_SLUGS = [
  "dior",
  "louis-vuitton",
  "hermes",
  "prada",
  "nike-travis-scott",
  "loro-piana",
  "chanel",
  "asics",
  "brunello-cucinelli",
  "rick-owens",
] as const;

const ENTITIES: Record<string, string> = {
  amp: "&",
  lt: "<",
  gt: ">",
  quot: '"',
  apos: "'",
  nbsp: " ",
  hellip: "…",
  ndash: "–",
  mdash: "—",
  rsquo: "’",
  lsquo: "‘",
  rdquo: "”",
  ldquo: "“",
};

/** WooCommerce returns names HTML-encoded; render them as real characters. */
export function decodeEntities(input: string): string {
  return input
    .replace(/&#(\d+);/g, (_, d) => String.fromCodePoint(Number(d)))
    .replace(/&#x([0-9a-f]+);/gi, (_, h) => String.fromCodePoint(parseInt(h, 16)))
    .replace(/&([a-z]+);/gi, (m, n) => ENTITIES[n.toLowerCase()] ?? m);
}

/** Category slugs that describe a department, not a brand. */
const NON_BRAND = new Set([
  "alle-producten",
  "uncategorized",
  "men-shoes",
  "women-shoes",
  "men-slippers-sandals",
  "women-slippers-sandals",
  "slippers-sandalen-2",
  "accessoires",
  "nieuw",
  "sale",
  "bestsellers",
  "kids",
  "tassen",
  "dames-tassen",
  "jassen",
  "mutsen",
  "cap",
  "trainers",
  "loafers",
  "boots",
]);

/**
 * Slugs that name the house itself. They outrank a model-line slug, so a
 * Margiela filed under "hermes-bouncing" still reads as Margiela.
 */
const PRIMARY_BRAND_SLUGS = new Set([
  "dior",
  "louis-vuitton",
  "hermes",
  "prada",
  "nike-travis-scott",
  "loro-piana",
  "chanel",
  "asics",
  "brunello-cucinelli",
  "rick-owens",
  "maison-margiela",
  "salomon",
]);

/** Brand labels used to tidy a free-text category name. No entry may prefix another. */
const KNOWN_BRANDS = [
  "Brunello Cucinelli",
  "Maison Margiela",
  "Louis Vuitton",
  "Travis Scott",
  "Loro Piana",
  "Rick Owens",
  "On Running",
  "On x Loewe",
  "Salomon",
  "Hermès",
  "Chanel",
  "Prada",
  "Asics",
  "Sacai",
  "Dior",
  "Nike",
];

/** Best-effort brand label for a product, from its categories then its name. */
export function getBrand(product: Product): string {
  const cats = product.categories ?? [];

  const primary = cats.find((c) => PRIMARY_BRAND_SLUGS.has(c.slug));
  if (primary) {
    return BRAND_DISPLAY_NAMES[primary.slug] ?? decodeEntities(primary.name);
  }

  const mapped = cats.find(
    (c) => !NON_BRAND.has(c.slug) && BRAND_DISPLAY_NAMES[c.slug]
  );
  if (mapped) return BRAND_DISPLAY_NAMES[mapped.slug];

  // WordPress category names carry sort prefixes ("13. Hermès") and sub-line
  // suffixes ("Chanel Bag"), neither of which belongs on a product card.
  const other = cats.find((c) => !NON_BRAND.has(c.slug));
  const label = decodeEntities(other?.name ?? product.name)
    .replace(/^\d+\.\s*/, "")
    .trim();

  const known = KNOWN_BRANDS.find((b) =>
    label.toLowerCase().startsWith(b.toLowerCase())
  );
  if (known) return known;

  return other ? label : label.split(" ").slice(0, 2).join(" ");
}

/**
 * A product's display name. WordPress titles in this catalogue carry sort
 * prefixes ("13. Hermès Bag Men Black") that are an admin artefact, not part
 * of the product.
 */
export function cleanName(raw: string): string {
  return decodeEntities(raw)
    .replace(/^\d+\.\s*/, "")
    .trim();
}

/** Product name with a leading brand label removed, so cards don't repeat it. */
export function getShortName(product: Product, brand: string): string {
  const n = cleanName(product.name);
  const b = brand.trim();
  if (b && n.toLowerCase().startsWith(b.toLowerCase())) {
    const rest = n.slice(b.length).replace(/^[\s\-–—]+/, "");
    if (rest.length > 2) return rest;
  }
  return n;
}

export const BRAND_DISPLAY_NAMES: Record<string, string> = {
  dior: "Dior",
  "louis-vuitton": "Louis Vuitton",
  hermes: "Hermès",
  prada: "Prada",
  "nike-travis-scott": "Travis Scott",
  "loro-piana": "Loro Piana",
  chanel: "Chanel",
  asics: "Asics",
  "brunello-cucinelli": "Brunello Cucinelli",
  "rick-owens": "Rick Owens",
  "travis-scott": "Travis Scott",
  "travis-scott-kids": "Travis Scott",
  "jordan-1": "Nike",
  "dior-b30": "Dior",
  "dior-b27": "Dior",
  "dior-b25": "Dior",
  b27: "Dior",
  "hermes-bouncing": "Hermès",
  salomon: "Salomon",
  "maison-margiela": "Maison Margiela",
  "on-x-loewe": "On x Loewe",
  "on-cloud": "On Running",
  "sacai-vaporwaffle": "Sacai",
  "open-walk": "Loro Piana",
  "summer-walk": "Loro Piana",
  "weekend-walk": "Loro Piana",
  "weekend-walk-evo": "Loro Piana",
  "modular-walk": "Loro Piana",
  "charms-walk": "Loro Piana",
  "lift-slip-on-sneakers": "Dior",
  "layer-sneakers": "Dior",
  tactic: "Louis Vuitton",
  chrono: "Dior",
};

/**
 * One representative image per category slug, for the mobile nav thumbnails.
 * WooCommerce's own category records carry no image (verified: 0 of 53), so
 * the thumbnail has to come from a product inside the category. Cached for an
 * hour — nav imagery changes far more slowly than stock does.
 */
export async function fetchNavThumbs(
  slugs: string[]
): Promise<Record<string, string>> {
  const unique = [...new Set(slugs)];

  const entries = await Promise.all(
    unique.map(async (slug) => {
      try {
        const res = await fetch(
          `${API_BASE}/products?per_page=1&category=${encodeURIComponent(slug)}`,
          { next: { revalidate: 3600 } }
        );
        if (!res.ok) return [slug, null] as const;
        const list: Product[] = await res.json();
        const im = list?.[0]?.images?.[0];
        /* The thumbnail, not the original: these are 150px tiles in a
           drawer, and the originals cost ~600 KB each — 13 MB across the
           whole menu, on every page of the site. */
        return [slug, im?.thumbnail ?? im?.src ?? null] as const;
      } catch {
        return [slug, null] as const;
      }
    })
  );

  const out: Record<string, string> = {};
  for (const [slug, src] of entries) if (src) out[slug] = src;
  return out;
}

/**
 * In-stock sizes for the whole catalogue, keyed by parent product id.
 *
 * Why not `attributes[].terms`: the size attribute is a LOCAL attribute here,
 * not a taxonomy, so every product advertises all twelve sizes whether or not
 * they exist — Dior B27 Beige Suede lists 35–46 and has zero variations. The
 * Store API's `collection-data` facet endpoint returns nothing for a local
 * attribute either. Variations are the only honest source.
 *
 * Why not one request per product: that is what it looks like you should do,
 * and against this WordPress it cost 17 seconds for a 162-product category.
 * `type=variation` without a parent returns the entire catalogue instead —
 * 725 variations over 8 pages — and every variation carries its own `parent`,
 * so the whole index comes back in eight parallel requests and is shared by
 * every collection page.
 *
 * Returns null when it could not be read, so callers drop the size filter
 * rather than offer one built on fiction.
 */
export async function fetchSizeIndex(): Promise<Record<number, string[]> | null> {
  const page = (n: number) =>
    fetch(`${API_BASE}/products?type=variation&per_page=100&page=${n}`, {
      next: { revalidate: 600 },
    });

  try {
    const first = await page(1);
    if (!first.ok) return null;

    // Guard the page count: a bad header should not spawn a hundred requests.
    const pages = Math.min(
      15,
      Math.max(1, parseInt(first.headers.get("x-wp-totalpages") ?? "1", 10) || 1)
    );

    const rest = await Promise.all(
      Array.from({ length: pages - 1 }, (_, i) =>
        page(i + 2)
          .then((r) => (r.ok ? (r.json() as Promise<Product[]>) : []))
          .catch(() => [] as Product[])
      )
    );

    const all: Product[] = [(await first.json()) as Product[], ...rest].flat();
    if (all.length === 0) return null;

    const index: Record<number, string[]> = {};
    for (const v of all) {
      const parent = v.parent;
      if (!parent) continue;
      (index[parent] ??= []);
      if (!v.is_in_stock) continue;
      const size = variationSize(v);
      if (size && !index[parent].includes(size)) index[parent].push(size);
    }

    for (const key of Object.keys(index)) {
      index[Number(key)].sort((a, b) => sizeRank(a) - sizeRank(b));
    }

    return index;
  } catch {
    return null;
  }
}
