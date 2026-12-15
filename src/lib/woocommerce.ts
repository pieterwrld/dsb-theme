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
  /** The product_brand taxonomy. Present on every product in this shop. */
  brands?: { id: number; name: string; slug: string; link?: string }[];
  /** Store API extensions. `dsb` is written by the DSB Store Manager plugin
      and is absent until that plugin runs on the shop. */
  extensions?: { dsb?: DsbProductExt } & Record<string, unknown>;
}

/**
 * What a product card reads, and nothing more. A Store API product is about
 * 7 KB, almost all of it every image's srcset; a card needs two images. Lists
 * that travel to the browser — a collection of 230 models — go as these, so
 * the page ships ~0.9 KB a product instead of ~7 KB.
 */
export type CardProduct = Pick<
  Product,
  "id" | "name" | "slug" | "on_sale" | "prices" | "average_rating" | "review_count" | "is_in_stock" | "categories"
> & {
  brands?: { id: number; name: string; slug: string }[];
  images: Pick<ProductImage, "src" | "srcset" | "alt">[];
};

export function toCard(p: Product): CardProduct {
  return {
    id: p.id,
    name: p.name,
    slug: p.slug,
    on_sale: p.on_sale,
    prices: p.prices,
    average_rating: p.average_rating,
    review_count: p.review_count,
    is_in_stock: p.is_in_stock,
    categories: (p.categories ?? []).map(({ id, name, slug }) => ({ id, name, slug })),
    brands: p.brands?.map(({ id, name, slug }) => ({ id, name, slug })),
    images: (p.images ?? []).slice(0, 2).map(({ src, srcset, alt }) => ({ src, srcset, alt })),
  };
}

export type SizeStatus = "in_stock" | "preorder" | "sold_out";
export interface LeadTime {
  min: number;
  max: number;
}

/** One variation as the DSB Store Manager plugin reports it. The plugin
    decides the status server-side with the same six rules that guard the
    cart, so the storefront never second-guesses it. */
export interface DsbVariationExt {
  id: number;
  size: string;
  status: SizeStatus;
  /** Only for managed stock at five or fewer. */
  stock: number | null;
  /** The effective pre-order window, when status is "preorder". */
  lead_time: LeadTime | null;
  blocked: "sale" | "no_lead_time" | "disabled" | null;
}

export interface DsbProductExt {
  preorders: boolean;
  lead_time: LeadTime | null;
  variations: DsbVariationExt[];
  /** Lowest price of the 30 days before a running campaign, minor units. */
  reference_price: number | null;
  campaign: { id: number; name: string; ends_at: string | null } | null;
}

const STATUSES: SizeStatus[] = ["in_stock", "preorder", "sold_out"];

function validLead(raw: unknown): LeadTime | null {
  if (!raw || typeof raw !== "object") return null;
  const { min, max } = raw as Record<string, unknown>;
  const a = Number(min);
  const b = Number(max);
  if (!Number.isFinite(a) || !Number.isFinite(b) || a < 1 || b < a || b > 365) return null;
  return { min: Math.round(a), max: Math.round(b) };
}

/**
 * The plugin's extension, checked field by field. Anything malformed reads as
 * "no plugin", which is the safe state: no pre-orders, sold-out sizes closed.
 */
export function dsbExtension(product: Product): DsbProductExt | null {
  const raw = product.extensions?.dsb as unknown;
  if (!raw || typeof raw !== "object") return null;
  const r = raw as Record<string, unknown>;
  if (!Array.isArray(r.variations)) return null;
  const variations: DsbVariationExt[] = [];
  for (const v of r.variations as unknown[]) {
    if (!v || typeof v !== "object") continue;
    const x = v as Record<string, unknown>;
    const status = STATUSES.includes(x.status as SizeStatus) ? (x.status as SizeStatus) : "sold_out";
    const lead = validLead(x.lead_time);
    variations.push({
      id: Number(x.id) || 0,
      size: typeof x.size === "string" ? decodeEntities(x.size).trim() : "",
      /* A pre-order without a window is not offered: the plugin should never
         send one, and the storefront does not invent one if it does. */
      status: status === "preorder" && !lead ? "sold_out" : status,
      stock: typeof x.stock === "number" && x.stock >= 0 ? Math.floor(x.stock) : null,
      lead_time: status === "preorder" ? lead : null,
      blocked: (["sale", "no_lead_time", "disabled"] as const).find((b) => b === x.blocked) ?? null,
    });
  }
  const c = r.campaign as Record<string, unknown> | null;
  return {
    preorders: r.preorders === true,
    lead_time: validLead(r.lead_time),
    variations: variations.filter((v) => v.size),
    reference_price: typeof r.reference_price === "number" && r.reference_price > 0 ? r.reference_price : null,
    campaign:
      c && typeof c === "object" && typeof c.name === "string"
        ? { id: Number(c.id) || 0, name: c.name, ends_at: typeof c.ends_at === "string" ? c.ends_at : null }
        : null,
  };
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
export function isPriceless(product: Pick<Product, "prices">): boolean {
  return (parseInt(product.prices.price, 10) || 0) <= 0;
}

export function getFormattedPrice(product: Pick<Product, "prices" | "on_sale">): {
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

/** Every product fetch carries this tag, so one webhook refreshes them all. */
const PRODUCTS = { revalidate: 300, tags: ["products"] };

export async function fetchProducts(params?: {
  per_page?: number;
  page?: number;
  category?: string;
  brand?: string;
  include?: number[];
  orderby?: string;
  order?: string;
  on_sale?: boolean;
}): Promise<Product[]> {
  const searchParams = new URLSearchParams();
  if (params?.per_page) searchParams.set("per_page", String(params.per_page));
  if (params?.page) searchParams.set("page", String(params.page));
  if (params?.category) searchParams.set("category", params.category);
  if (params?.brand) searchParams.set("brand", params.brand);
  if (params?.include?.length) searchParams.set("include", params.include.join(","));
  if (params?.orderby) searchParams.set("orderby", params.orderby);
  if (params?.order) searchParams.set("order", params.order);
  if (params?.on_sale) searchParams.set("on_sale", "true");

  const url = `${API_BASE}/products?${searchParams.toString()}`;
  const res = await fetch(url, { next: PRODUCTS });
  if (!res.ok) throw new Error(`WooCommerce API error: ${res.status}`);
  return res.json();
}

/**
 * Every product in a set of categories or a brand, across pages. The Store
 * API caps a page at 100; the biggest collection here is ~180, so three
 * pages is the ceiling and a bad header cannot spawn more.
 */
export async function fetchAllProducts(params: {
  category?: string;
  brand?: string;
  on_sale?: boolean;
}): Promise<Product[]> {
  const qs = new URLSearchParams({ per_page: "100" });
  if (params.category) qs.set("category", params.category);
  if (params.brand) qs.set("brand", params.brand);
  if (params.on_sale) qs.set("on_sale", "true");
  const page = (n: number) =>
    fetch(`${API_BASE}/products?${qs.toString()}&page=${n}`, { next: PRODUCTS });

  const first = await page(1);
  if (!first.ok) throw new Error(`WooCommerce API error: ${first.status}`);
  const pages = Math.min(5, Math.max(1, parseInt(first.headers.get("x-wp-totalpages") ?? "1", 10) || 1));
  const rest = await Promise.all(
    Array.from({ length: pages - 1 }, (_, i) =>
      page(i + 2)
        .then((r) => (r.ok ? (r.json() as Promise<Product[]>) : []))
        .catch(() => [] as Product[])
    )
  );
  const seen = new Set<number>();
  return [(await first.json()) as Product[], ...rest].flat().filter((p) => {
    if (seen.has(p.id)) return false;
    seen.add(p.id);
    return true;
  });
}

export async function fetchProduct(idOrSlug: string): Promise<Product | null> {
  if (/^\d+$/.test(idOrSlug)) {
    const res = await fetch(`${API_BASE}/products/${idOrSlug}`, {
      next: PRODUCTS,
    });
    if (!res.ok) return null;
    return resolveToParent(await res.json());
  }

  const res = await fetch(
    `${API_BASE}/products?slug=${encodeURIComponent(idOrSlug)}&per_page=1`,
    { next: PRODUCTS }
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
    next: PRODUCTS,
  });
  if (!res.ok) return null;
  return res.json();
}

export interface SizeOption {
  /** "42", "42.5", "M" … as WooCommerce spells it. */
  name: string;
  status: SizeStatus;
  /** Shorthand for status === "in_stock". */
  available: boolean;
  /** Units left when the shop reports a low count, else null. */
  stock: number | null;
  variationId: number | null;
  /** The pre-order window in working days, only when status is "preorder". */
  leadTime: LeadTime | null;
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
    { next: PRODUCTS }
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

/** "37,5" and "37.5" are the same size; compare them as one. */
export function normSize(name: string): string {
  return decodeEntities(name).trim().replace(",", ".").replace(/\s+/g, " ").toUpperCase();
}

/**
 * The size grid, each size with a status the cart will agree with.
 *
 * With the DSB Store Manager plugin running, its extension is the authority:
 * it sees sold-out variations the public API hides, and it has already
 * applied the pre-order rules (product switch, size switch, lead time, no
 * active sale). The grid then shows exactly the shop's variations.
 *
 * Without the plugin there are no pre-orders. In-stock variations come from
 * the API; the sizes around them are taken from the product's own attribute,
 * narrowed to the size set that fits it (heren 39–46, dames 35–41 …) and shown
 * as sold out. A size the attribute never listed is never added, and a sold-out
 * size is never orderable.
 */
export function buildSizeOptions(
  product: Product,
  variations: Product[],
  ladder: string[] | null = null
): SizeOption[] {
  const ext = dsbExtension(product);
  if (ext && ext.variations.length > 0) {
    const seen = new Set<string>();
    const out: SizeOption[] = [];
    for (const v of ext.variations) {
      const key = normSize(v.size);
      if (seen.has(key)) continue;
      seen.add(key);
      out.push({
        name: v.size,
        status: v.status,
        available: v.status === "in_stock",
        stock: v.status === "in_stock" ? v.stock : null,
        variationId: v.id || null,
        leadTime: v.status === "preorder" ? v.lead_time : null,
      });
    }
    return out.sort((a, b) => sizeRank(a.name) - sizeRank(b.name));
  }

  const attr = getSizeAttribute(product);
  const live = new Map<string, Product>();
  for (const v of variations) {
    const value = variationSize(v);
    if (value && v.is_in_stock) live.set(normSize(value), v);
  }

  const allowed = ladder ? new Set(ladder.map(normSize)) : null;
  const names = new Map<string, string>();
  for (const t of attr?.terms ?? []) {
    const name = decodeEntities(t.name).trim();
    const key = normSize(name);
    if (!allowed || allowed.has(key)) names.set(key, name);
  }
  for (const v of live.values()) names.set(normSize(variationSize(v)), variationSize(v));

  const options: SizeOption[] = [...names.entries()].map(([key, name]) => {
    const v = live.get(key);
    return {
      name,
      status: v ? "in_stock" : "sold_out",
      available: Boolean(v),
      stock: v?.low_stock_remaining ?? null,
      variationId: v?.id ?? null,
      leadTime: null,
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
export function getBrand(product: Pick<Product, "brands" | "categories" | "name">): string {
  const taxonomy = product.brands?.[0]?.name;
  if (taxonomy) return decodeEntities(taxonomy);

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

/** The brand term itself, for links to /merk/<slug>. */
export function getBrandRef(product: Pick<Product, "brands">): { name: string; slug: string } | null {
  const b = product.brands?.[0];
  return b ? { name: decodeEntities(b.name), slug: b.slug } : null;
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
export function getShortName(product: Pick<Product, "name">, brand: string): string {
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
      next: { revalidate: 600, tags: ["products"] },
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
