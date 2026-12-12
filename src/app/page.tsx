import { fetchProducts } from "@/lib/woocommerce";
import { HeroSection } from "@/components/HeroSection";
import { TrustBadges } from "@/components/TrustBadges";
import { BrandLogos } from "@/components/BrandLogos";
import { CollectionGrid } from "@/components/CollectionGrid";
import { ProductCard } from "@/components/ProductCard";
import { ReviewsSection } from "@/components/ReviewsSection";
import { AboutSection } from "@/components/AboutSection";
import Link from "next/link";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  const [bestsellers, allProducts] = await Promise.all([
    fetchProducts({ per_page: 20, category: "282" }),
    fetchProducts({ per_page: 40 }),
  ]);

  const heroProducts =
    bestsellers.length >= 4 ? bestsellers.slice(0, 4) : allProducts.slice(0, 4);

  const categoryImages: Record<string, string> = {};
  for (const product of allProducts) {
    for (const cat of product.categories) {
      if (!categoryImages[cat.slug] && product.images[0]) {
        categoryImages[cat.slug] = product.images[0].src;
      }
    }
  }

  const displayProducts = bestsellers.length > 0 ? bestsellers : allProducts;

  return (
    <>
      <HeroSection products={heroProducts} />

      <div className="max-w-7xl mx-auto px-4 py-10">
        <TrustBadges />
      </div>

      <BrandLogos />

      <CollectionGrid categoryImages={categoryImages} />

      <section className="py-16 md:py-24 bg-[var(--bg-off)]">
        <div className="max-w-7xl mx-auto px-4">
          <div className="flex items-end justify-between mb-8">
            <div>
              <h2 className="text-3xl md:text-4xl font-extrabold tracking-tight">
                Bestsellers
              </h2>
              <p className="text-muted mt-1">
                De populairste items van dit moment.
              </p>
            </div>
            <Link
              href="/collectie/bestsellers"
              className="hidden sm:inline-flex text-sm font-medium text-accent hover:text-accent-light transition-colors"
            >
              Bekijk alles &rarr;
            </Link>
          </div>

          <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
            {displayProducts.slice(0, 8).map((product) => (
              <ProductCard key={product.id} product={product} />
            ))}
          </div>

          <div className="mt-8 text-center sm:hidden">
            <Link
              href="/collectie/bestsellers"
              className="text-sm font-medium text-accent"
            >
              Bekijk alle bestsellers &rarr;
            </Link>
          </div>
        </div>
      </section>

      <ReviewsSection />
      <AboutSection />
      <BrandLogos />
    </>
  );
}
