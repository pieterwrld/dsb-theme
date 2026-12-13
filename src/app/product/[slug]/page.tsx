import {
  fetchProduct,
  fetchProducts,
  type Product,
} from "@/lib/woocommerce";
import { ProductPageClient } from "./ProductPageClient";
import { notFound } from "next/navigation";
import type { Metadata } from "next";

export const dynamic = "force-dynamic";

interface PageProps {
  params: Promise<{ slug: string }>;
}

/** Category slugs that describe a department, not a brand. */
const NON_BRAND_CAT = new Set([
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

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const product = await fetchProduct(slug);

  if (!product) {
    return { title: "Product niet gevonden — DripStoreBro" };
  }

  return {
    title: `${product.name} — DripStoreBro`,
    description: `Koop ${product.name} bij DripStoreBro. Gratis verzending. 30 dagen retour.`,
  };
}

/**
 * Related products come from the product's own brand category, fetched
 * server-side. Fetching the whole catalogue and filtering here would miss
 * every product past the first page.
 */
async function getRelated(product: Product): Promise<Product[]> {
  const brandCat = product.categories?.find((c) => !NON_BRAND_CAT.has(c.slug));
  const fallbackCat = product.categories?.[0];
  const cat = brandCat ?? fallbackCat;

  try {
    const siblings = cat
      ? await fetchProducts({ category: cat.slug, per_page: 24 })
      : [];
    const filtered = siblings.filter((p) => p.id !== product.id);
    if (filtered.length >= 4) return filtered;

    // Thin category: top up with the newest products so the rails aren't empty.
    const newest = await fetchProducts({
      orderby: "date",
      order: "desc",
      per_page: 24,
    });
    const seen = new Set(filtered.map((p) => p.id));
    for (const p of newest) {
      if (p.id === product.id || seen.has(p.id)) continue;
      seen.add(p.id);
      filtered.push(p);
    }
    return filtered;
  } catch {
    return [];
  }
}

export default async function ProductPage({ params }: PageProps) {
  const { slug } = await params;
  const product = await fetchProduct(slug);

  if (!product) {
    notFound();
  }

  const relatedProducts = await getRelated(product);

  return <ProductPageClient product={product} relatedProducts={relatedProducts} />;
}
