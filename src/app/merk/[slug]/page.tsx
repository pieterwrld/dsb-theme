import { notFound } from "next/navigation";
import type { Metadata } from "next";
import { CollectionView } from "@/components/collection/CollectionView";
import type { CollectionSpec } from "@/lib/collection";
import { fetchBrands } from "@/lib/nav-data";
import { getStoreConfig } from "@/lib/store-config";
import { fetchAllProducts, fetchCategories, fetchSizeIndex, type Product } from "@/lib/woocommerce";

export const revalidate = 900;
export const maxDuration = 60;

interface PageProps {
  params: Promise<{ slug: string }>;
}

export async function generateStaticParams() {
  const brands = await fetchBrands();
  return brands.map((b) => ({ slug: b.slug }));
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const brand = (await fetchBrands()).find((b) => b.slug === slug);
  const name = brand?.name ?? slug;
  return {
    title: `${name} | DripStoreBro`,
    description: `Shop ${name} bij DripStoreBro. Filter op maat en zie direct wat leverbaar is.`,
  };
}

export default async function BrandPage({ params }: PageProps) {
  const { slug } = await params;
  const [cfg, brands, categories] = await Promise.all([getStoreConfig(), fetchBrands(), fetchCategories().catch(() => [])]);
  const brand = brands.find((b) => b.slug === slug);
  if (!brand) notFound();

  const hidden = new Set(cfg.navigation.brands.hidden);
  const featured = cfg.navigation.brands.featured;
  const links = brands
    .filter((b) => !hidden.has(b.slug) || b.slug === slug)
    .sort((a, b) => {
      const fa = featured.indexOf(a.slug);
      const fb = featured.indexOf(b.slug);
      if (fa !== -1 || fb !== -1) return (fa === -1 ? 99 : fa) - (fb === -1 ? 99 : fb);
      return b.count - a.count;
    })
    .map((b) => ({ slug: b.slug, label: b.name, count: b.count, href: `/merk/${b.slug}` }));

  const spec: CollectionSpec = {
    kind: "brand",
    slug,
    title: brand.name,
    subtitle: null,
    query: { brand: slug },
    categories: [],
  };

  const [products, index] = await Promise.all([
    fetchAllProducts({ brand: slug }).catch(() => [] as Product[]),
    fetchSizeIndex().catch(() => null),
  ]);

  return (
    <CollectionView
      spec={spec}
      cfg={cfg}
      products={products}
      index={index}
      categories={categories}
      eyebrow="Merk"
      brandNav={{ links: [{ slug: "", label: "Alle merken", count: -1, href: "/merken" }, ...links], active: slug }}
    />
  );
}
