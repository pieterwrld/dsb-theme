import type { ClientConfig, StoreConfig } from "./config";
import { genderCategories } from "./config";
import { dsbExtension, normSize, type Product } from "./woocommerce";

type SizeSet = StoreConfig["size_sets"][number];
type Source = Pick<ClientConfig, "size_sets" | "navigation">;

const LETTERS = new Set(["XXS", "XS", "S", "M", "L", "XL", "XXL", "XXXL", "3XL", "4XL"]);

/** Which departments a product sits in, read from the gender categories. */
export function productGenders(categorySlugs: string[], cfg: Pick<StoreConfig, "navigation">): Set<string> {
  const slugs = new Set(categorySlugs);
  const out = new Set<string>();
  for (const [id, cats] of genderCategories(cfg)) {
    if ([...cats].some((c) => slugs.has(c))) out.add(id);
  }
  return out;
}

/**
 * The size set a product belongs to. It decides which sizes the grid may
 * show around the real variations, and which chips a collection filter
 * offers. It never creates a size: the product's own attribute and
 * variations stay the source, the set only narrows them.
 */
export function chooseSizeSet(
  categorySlugs: string[],
  sizeNames: string[],
  cfg: Source
): SizeSet | null {
  const byId = (id: string) => cfg.size_sets.find((s) => s.id === id) ?? null;
  const names = sizeNames.map(normSize).filter(Boolean);

  if (names.some((n) => LETTERS.has(n))) return byId("kleding");
  if (names.length > 0 && names.every((n) => /^(ONE ?SIZE|OS|TU)$/.test(n))) return byId("accessoires");

  const nums = names.map((n) => parseFloat(n)).filter((n) => Number.isFinite(n));
  if (categorySlugs.some((c) => c.includes("kids")) || (nums.length > 0 && Math.max(...nums) <= 35)) {
    return byId("kinderschoenen");
  }
  if (nums.length === 0) return null;

  const genders = productGenders(categorySlugs, cfg);
  if (genders.has("heren") && !genders.has("dames")) return byId("heren-schoenen");
  if (genders.has("dames") && !genders.has("heren")) return byId("dames-schoenen");
  return byId("unisex-schoenen");
}

/** The kind of sizes a set holds: shoe, clothing, onesize. */
export function sizeKind(set: SizeSet | null): string | null {
  return set?.kind ?? null;
}

export interface ProductSizes {
  inStock: string[];
  preorder: string[];
}

/**
 * Orderable sizes for a product card or a filter, without a request per
 * product. With the plugin, its extension rides along on every product in a
 * list response; without it, the catalogue-wide variation index supplies the
 * in-stock sizes and there are no pre-orders.
 */
export function orderableSizes(product: Product, index: Record<number, string[]> | null): ProductSizes {
  const ext = dsbExtension(product);
  if (ext && ext.variations.length > 0) {
    return {
      inStock: ext.variations.filter((v) => v.status === "in_stock").map((v) => v.size),
      preorder: ext.variations.filter((v) => v.status === "preorder").map((v) => v.size),
    };
  }
  return { inStock: index?.[product.id] ?? [], preorder: [] };
}
