import { fetchProducts, fetchProductById } from "@/lib/woocommerce";
import { ProductPageClient } from "./ProductPageClient";
import { notFound } from "next/navigation";
import type { Metadata } from "next";

export const dynamic = "force-dynamic";

interface PageProps {
  params: Promise<{ slug: string }>;
}

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const products = await fetchProducts({ per_page: 100 });
  const product = products.find((p) => p.slug === slug);

  if (!product) {
    return { title: "Product niet gevonden — DripStoreBro" };
  }

  return {
    title: `${product.name} — DripStoreBro`,
    description: `Koop ${product.name} bij DripStoreBro. Gratis verzending. 30 dagen retour.`,
  };
}

export default async function ProductPage({ params }: PageProps) {
  const { slug } = await params;
  const products = await fetchProducts({ per_page: 100 });
  const product = products.find((p) => p.slug === slug);

  if (!product) {
    notFound();
  }

  const relatedProducts = products.filter((p) => p.id !== product.id);

  return <ProductPageClient product={product} relatedProducts={relatedProducts} />;
}
