import {
  fetchProducts,
  fetchCategories,
  BRAND_DISPLAY_NAMES,
  type Product,
} from "@/lib/woocommerce";
import { ProductCard } from "@/components/ProductCard";
import { BrandStrip } from "@/components/BrandStrip";
import { notFound } from "next/navigation";
import type { Metadata } from "next";

export const dynamic = "force-dynamic";

interface PageProps {
  params: Promise<{ slug: string }>;
}

export async function generateMetadata({
  params,
}: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const categories = await fetchCategories();
  const category = categories.find((c) => c.slug === slug);
  const name = category?.name || slug;

  return {
    title: `${name} — DripStoreBro`,
    description: `Shop ${name} bij DripStoreBro. Gratis verzending op alle orders.`,
  };
}

export default async function CollectionPage({ params }: PageProps) {
  const { slug } = await params;
  // Ask the API for this category directly. Fetching the whole catalogue and
  // filtering here would silently drop every product past the first page.
  const [categories, products] = await Promise.all([
    fetchCategories(),
    fetchProducts({ category: slug, per_page: 100 }).catch(() => [] as Product[]),
  ]);

  const category = categories.find((c) => c.slug === slug);
  if (!category) {
    notFound();
  }

  const displayName =
    BRAND_DISPLAY_NAMES[slug] || category.name;

  return (
    <>
      <section className="overflow-hidden py-6 bg-[var(--color-bg-off)]">
        <div className="marquee-track">
          {Array.from({ length: 12 }).map((_, i) => (
            <span
              key={i}
              className="flex-shrink-0 px-6 text-5xl md:text-7xl font-extrabold tracking-tight text-foreground/5 uppercase whitespace-nowrap"
            >
              {displayName}
            </span>
          ))}
        </div>
      </section>

      <div className="max-w-7xl mx-auto px-4 py-8 md:py-12">
        <div className="mb-8">
          <h1 className="text-3xl md:text-4xl font-extrabold tracking-tight">
            {displayName}
          </h1>
          <p className="text-muted mt-1">
            {products.length} {products.length === 1 ? "model" : "modellen"}
          </p>
          <p className="text-sm text-muted mt-1">
            Iconische modellen. Jouw kleur. Jouw stijl.
          </p>
        </div>

        {products.length === 0 ? (
          <p className="text-muted py-16 text-center">
            Geen producten gevonden in deze collectie.
          </p>
        ) : (
          <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
            {products.map((product, i) => (
              <>
                <ProductCard key={product.id} product={product} />
                {(i + 1) % 8 === 0 && i < products.length - 1 && (
                  <div
                    key={`trust-${i}`}
                    className="col-span-2 md:col-span-3 lg:col-span-4 py-4 text-center"
                  >
                    <p className="text-xs text-muted">
                      Gratis verzending &middot; 30 dagen retour &middot;
                      Veilig betalen
                    </p>
                  </div>
                )}
              </>
            ))}
          </div>
        )}
      </div>

      <BrandStrip />
    </>
  );
}
