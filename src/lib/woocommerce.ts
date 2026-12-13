const API_BASE = "https://dripstorebro.com/wp-json/wc/store/v1";

export interface ProductImage {
  id: number;
  src: string;
  thumbnail: string;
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
    return res.json();
  }

  const res = await fetch(
    `${API_BASE}/products?slug=${encodeURIComponent(idOrSlug)}&per_page=1`,
    { next: { revalidate: 300 } }
  );
  if (!res.ok) return null;
  const list: Product[] = await res.json();
  return list[0] ?? null;
}

export async function fetchProductById(id: number): Promise<Product | null> {
  const res = await fetch(`${API_BASE}/products/${id}`, {
    next: { revalidate: 300 },
  });
  if (!res.ok) return null;
  return res.json();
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

/** Product name with a leading brand label removed, so cards don't repeat it. */
export function getShortName(product: Product, brand: string): string {
  const n = decodeEntities(product.name).trim();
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
        return [slug, list?.[0]?.images?.[0]?.src ?? null] as const;
      } catch {
        return [slug, null] as const;
      }
    })
  );

  const out: Record<string, string> = {};
  for (const [slug, src] of entries) if (src) out[slug] = src;
  return out;
}
