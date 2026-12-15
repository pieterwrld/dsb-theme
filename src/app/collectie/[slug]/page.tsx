import { notFound, permanentRedirect } from "next/navigation";
import type { Metadata } from "next";
import { CollectionView } from "@/components/collection/CollectionView";
import { DEPARTMENT_TITLES, resolveCollection } from "@/lib/collection";
import { fetchBrands } from "@/lib/nav-data";
import { getStoreConfig } from "@/lib/store-config";
import { fetchAllProducts, fetchCategories, fetchSizeIndex, type Product } from "@/lib/woocommerce";

/* Real per-size stock is read from the whole catalogue's variations, so the
   page is built ahead and refreshed in the background, never per visitor. */
export const revalidate = 900;
export const maxDuration = 60;

interface PageProps {
  params: Promise<{ slug: string }>;
}

export async function generateStaticParams() {
  const cfg = await getStoreConfig();
  const slugs = new Set([
    ...cfg.collections.filter((c) => c.enabled !== false).map((c) => c.slug),
    ...Object.keys(DEPARTMENT_TITLES),
  ]);
  return [...slugs].map((slug) => ({ slug }));
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const [cfg, categories] = await Promise.all([getStoreConfig(), fetchCategories().catch(() => [])]);
  const spec = resolveCollection(slug, cfg, categories);
  const name = spec?.title ?? slug;
  return {
    title: `${name} | DripStoreBro`,
    description: spec?.subtitle ?? `Shop ${name} bij DripStoreBro. Filter op maat en zie direct wat leverbaar is.`,
  };
}

export default async function CollectionPage({ params }: PageProps) {
  const { slug } = await params;
  const [cfg, categories] = await Promise.all([getStoreConfig(), fetchCategories().catch(() => [])]);
  const spec = resolveCollection(slug, cfg, categories);

  if (!spec) {
    // Old brand links (/collectie/dior) land on the brand page.
    const brands = await fetchBrands();
    if (brands.some((b) => b.slug === slug)) permanentRedirect(`/merk/${slug}`);
    notFound();
  }

  const [products, index] = await Promise.all([
    // Ask the API for this set directly: fetching the catalogue and filtering
    // here would silently drop everything past the first page.
    fetchAllProducts(spec.query).catch(() => [] as Product[]),
    fetchSizeIndex().catch(() => null),
  ]);

  return <CollectionView spec={spec} cfg={cfg} products={products} index={index} categories={categories} eyebrow="Collectie" />;
}
