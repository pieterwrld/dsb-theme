/**
 * What a collection, category or brand page knows about each product, worked
 * out once on the server so the browser can filter 230 models without a
 * request per tick.
 *
 * The rules that matter:
 *  - A size is only offered when it can be ordered: in stock, or a pre-order
 *    the shop's plugin has allowed. Sold-out sizes never reach a filter or a
 *    card.
 *  - "Direct leverbaar" and "pre-order" are kept apart all the way to the
 *    grid, so a pre-order never passes for stock.
 *  - Departments come from the shop's own gender categories; a product with
 *    none (most clothing, all accessories) counts for both.
 */
import type { StoreConfig } from "./config";
import { productInGender } from "./config";
import { chooseSizeSet } from "./sizes";
import {
  cleanName,
  decodeEntities,
  dsbExtension,
  getBrand,
  getSizeAttribute,
  normSize,
  sizeRank,
  toCard,
  type CardProduct,
  type Category,
  type Product,
} from "./woocommerce";

export type CollectionKind = "collection" | "category" | "brand";

export interface CollectionSpec {
  kind: CollectionKind;
  slug: string;
  title: string;
  subtitle: string | null;
  /** The Store API query that returns this page's products. */
  query: { category?: string; brand?: string };
  /** For a configured collection: its own categories, offered as the facet. */
  categories: string[];
}

export type ItemStatus = "in_stock" | "preorder" | "sold_out" | "unpriced";
export type SizeKind = "shoe" | "clothing" | "onesize";

export interface BrowseItem {
  card: CardProduct;
  brand: string;
  brandKey: string;
  /** Departments this product shows under. */
  genders: string[];
  /** Facet groups (collections, or a collection's sub-categories). */
  groups: string[];
  kind: SizeKind | null;
  /** Orderable sizes, ladder order, normalised. */
  inStock: string[];
  preorder: string[];
  status: ItemStatus;
  /** Minor units; 0 when WooCommerce reports no price. */
  price: number;
  discount: number;
  /** Position in the shop's own order, for "Aanbevolen". */
  rank: number;
}

export interface GroupDef {
  key: string;
  label: string;
  categories: string[];
}

export interface CollectionData {
  items: BrowseItem[];
  groups: { key: string; label: string }[];
  genders: { id: string; label: string }[];
  /** True when the plugin reported any pre-order size on this page. */
  hasPreorders: boolean;
  /** False when the per-size stock could not be read: no size filter then. */
  sizesKnown: boolean;
}

/** Department pages whose WooCommerce names are admin shorthand. */
export const DEPARTMENT_TITLES: Record<string, string> = {
  "alle-producten": "Alle producten",
  "men-shoes": "Herenschoenen",
  "women-shoes": "Damesschoenen",
  "men-slippers-sandals": "Herenslippers",
  "women-slippers-sandals": "Damesslippers",
  "slippers-sandalen-2": "Slippers & sandalen",
  accessoires: "Accessoires",
  nieuw: "Nieuw binnen",
  sale: "Sale",
  bestsellers: "Bestsellers",
  trainers: "Trainers",
};

function slugify(s: string): string {
  return s
    .normalize("NFD")
    .replace(/[̀-ͯ]/g, "")
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-|-$/g, "");
}

/** The nav's own label for a category, else WooCommerce's, cleaned. */
export function categoryLabel(slug: string, cfg: Pick<StoreConfig, "navigation">, categories: Category[]): string {
  if (DEPARTMENT_TITLES[slug]) return DEPARTMENT_TITLES[slug];
  for (const items of Object.values(cfg.navigation.menus)) {
    for (const item of items) {
      for (const node of [item, ...item.children]) {
        if (node.link.type === "category" && node.link.value === slug && !/^alle\b/i.test(node.label)) {
          return node.label;
        }
      }
    }
  }
  const c = categories.find((x) => x.slug === slug);
  return c ? cleanName(c.name) : decodeEntities(slug);
}

/**
 * What /collectie/<slug> is: a collection the owner set up in the plugin
 * wins, then a WooCommerce category. Null when it is neither — the route
 * then tries a brand, and only then gives up.
 */
export function resolveCollection(
  slug: string,
  cfg: Pick<StoreConfig, "collections" | "navigation">,
  categories: Category[]
): CollectionSpec | null {
  const col = cfg.collections.find((c) => c.slug === slug && c.enabled !== false);
  if (col && (col.categories.length > 0 || col.brands.length > 0)) {
    return {
      kind: "collection",
      slug,
      title: col.title,
      subtitle: col.subtitle || null,
      query: {
        category: col.categories.length ? col.categories.join(",") : undefined,
        brand: col.brands.length ? col.brands.join(",") : undefined,
      },
      categories: col.categories,
    };
  }
  const cat = categories.find((c) => c.slug === slug);
  if (cat) {
    return {
      kind: "category",
      slug,
      title: categoryLabel(slug, cfg, categories),
      subtitle: null,
      query: { category: slug },
      categories: [],
    };
  }
  return null;
}

/** The "Categorie" facet: a collection's own parts, else the collections. */
export function facetGroups(
  spec: CollectionSpec,
  cfg: Pick<StoreConfig, "collections" | "navigation">,
  categories: Category[]
): GroupDef[] {
  if (spec.kind === "collection" && spec.categories.length > 1) {
    return spec.categories.map((slug) => ({
      key: slug,
      label: categoryLabel(slug, cfg, categories),
      categories: [slug],
    }));
  }
  return cfg.collections
    .filter((c) => c.enabled !== false && c.categories.length > 0)
    .map((c) => ({ key: c.slug, label: c.title, categories: c.categories }));
}

function cents(raw: string | undefined): number {
  const n = parseInt(raw ?? "", 10);
  return Number.isFinite(n) ? n : 0;
}

function uniqueSorted(list: string[]): string[] {
  return [...new Set(list.map(normSize).filter(Boolean))].sort((a, b) => sizeRank(a) - sizeRank(b));
}

/**
 * One product's facts. `index` is the catalogue-wide in-stock size index
 * (null when it could not be read): with the plugin its extension wins, as
 * it also knows pre-orders.
 */
export function browseItem(
  p: Product,
  rank: number,
  index: Record<number, string[]> | null,
  groups: GroupDef[],
  cfg: Pick<StoreConfig, "navigation" | "size_sets">
): BrowseItem {
  const slugs = (p.categories ?? []).map((c) => c.slug);
  const price = cents(p.prices?.price);
  const regular = cents(p.prices?.regular_price);

  let inStock: string[] = [];
  let preorder: string[] = [];
  let status: ItemStatus;
  const variable = p.type === "variable" || (p.variations?.length ?? 0) > 0;

  const ext = dsbExtension(p);
  if (ext && ext.variations.length > 0) {
    inStock = uniqueSorted(ext.variations.filter((v) => v.status === "in_stock").map((v) => v.size));
    preorder = uniqueSorted(ext.variations.filter((v) => v.status === "preorder").map((v) => v.size));
  } else if (variable && index) {
    inStock = uniqueSorted(index[p.id] ?? []);
  }

  if (price <= 0) status = "unpriced";
  else if (inStock.length > 0) status = "in_stock";
  else if (preorder.length > 0) status = "preorder";
  else if (variable && (index || ext)) status = "sold_out";
  else status = p.is_in_stock ? "in_stock" : "sold_out";

  const attrSizes = (getSizeAttribute(p)?.terms ?? []).map((t) => decodeEntities(t.name));
  const set = chooseSizeSet(slugs, [...attrSizes, ...inStock, ...preorder], cfg);
  const brand = getBrand(p) || "Overig";

  return {
    card: toCard(p),
    brand,
    brandKey: p.brands?.[0]?.slug ?? slugify(brand),
    genders: cfg.navigation.genders.filter((g) => productInGender(slugs, g.id, cfg)).map((g) => g.id),
    groups: groups.filter((g) => g.categories.some((c) => slugs.includes(c))).map((g) => g.key),
    kind: (set?.kind as SizeKind | undefined) ?? null,
    inStock,
    preorder,
    status,
    price,
    discount: p.on_sale && regular > price && price > 0 ? Math.round(((regular - price) / regular) * 100) : 0,
    rank,
  };
}

export function buildCollection(
  products: Product[],
  index: Record<number, string[]> | null,
  groups: GroupDef[],
  cfg: Pick<StoreConfig, "navigation" | "size_sets">
): CollectionData {
  const items = products.map((p, i) => browseItem(p, i, index, groups, cfg));
  const used = new Set(items.flatMap((i) => i.groups));
  return {
    items,
    groups: groups.filter((g) => used.has(g.key)).map(({ key, label }) => ({ key, label })),
    genders: cfg.navigation.genders.map((g) => ({ id: g.id, label: g.label })),
    hasPreorders: items.some((i) => i.preorder.length > 0),
    sizesKnown: index !== null || products.some((p) => (dsbExtension(p)?.variations.length ?? 0) > 0),
  };
}
