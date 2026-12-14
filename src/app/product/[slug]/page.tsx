import {
  buildSizeOptions,
  decodeEntities,
  fetchProduct,
  fetchProducts,
  fetchVariations,
  getBrand,
  getShortName,
  type Product,
} from "@/lib/woocommerce";
import { ProductPageClient } from "./ProductPageClient";
import { ProductRail } from "@/components/ProductRail";
import { AccentBand } from "@/components/AccentBand";
import { PhotoReviews } from "@/components/PhotoReviews";
import { Faq } from "@/components/Faq";
import { BrandStrip } from "@/components/BrandStrip";
import { notFound } from "next/navigation";
import Link from "next/link";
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

/** Departments that are not footwear — the cross-sell for a pair of sneakers. */
const NON_FOOTWEAR = [
  "tassen",
  "dames-tassen",
  "jassen",
  "mutsen",
  "cap",
  "accessoires",
];

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const product = await fetchProduct(slug);

  if (!product) {
    return { title: "Product niet gevonden — DripStoreBro" };
  }

  const name = decodeEntities(product.name);
  return {
    title: `${name} — DripStoreBro`,
    description: `${name} kopen bij DripStoreBro. Gratis verzending, voor 17:30 besteld vandaag verzonden, 30 dagen retour.`,
    openGraph: {
      title: `${name} — DripStoreBro`,
      images: product.images?.[0]?.src ? [product.images[0].src] : undefined,
    },
  };
}

function isFootwear(product: Product): boolean {
  return Boolean(
    product.categories?.some(
      (c) => c.slug.includes("shoes") || c.slug.includes("sandals")
    )
  );
}

/** Products from the same house, which is what someone browses next. */
async function getSameBrand(product: Product): Promise<Product[]> {
  const cat =
    product.categories?.find((c) => !NON_BRAND_CAT.has(c.slug)) ??
    product.categories?.[0];
  if (!cat) return [];
  try {
    const siblings = await fetchProducts({ category: cat.slug, per_page: 20 });
    return siblings.filter((p) => p.id !== product.id);
  } catch {
    return [];
  }
}

/**
 * Cross-sell across departments: a bag or a jacket next to a pair of sneakers,
 * sneakers next to a bag. Falls back to the newest arrivals when the opposite
 * department is thin, so the rail is never half-empty.
 */
async function getComplementary(product: Product): Promise<Product[]> {
  const wantFootwear = !isFootwear(product);
  try {
    const pools = await Promise.all(
      (wantFootwear ? ["men-shoes", "women-shoes"] : NON_FOOTWEAR).map((slug) =>
        fetchProducts({ category: slug, per_page: 12 }).catch(() => [])
      )
    );

    const seen = new Set<number>([product.id]);
    const out: Product[] = [];
    // Round-robin so one big department does not fill the whole rail.
    for (let i = 0; i < 12; i++) {
      for (const pool of pools) {
        const p = pool[i];
        if (!p || seen.has(p.id)) continue;
        seen.add(p.id);
        out.push(p);
      }
    }

    if (out.length >= 6) return out.slice(0, 16);

    const newest = await fetchProducts({
      orderby: "date",
      order: "desc",
      per_page: 20,
    });
    for (const p of newest) {
      if (seen.has(p.id)) continue;
      seen.add(p.id);
      out.push(p);
    }
    return out.slice(0, 16);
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

  // Variations carry the real per-size stock; the attribute terms only list
  // which sizes the product could have.
  const [variations, sameBrand, complementary] = await Promise.all([
    fetchVariations(product),
    getSameBrand(product),
    getComplementary(product),
  ]);

  const sizes = buildSizeOptions(product, variations);
  const brand = getBrand(product);
  const brandCat = product.categories?.find((c) => !NON_BRAND_CAT.has(c.slug));

  const seen = new Set<string>();
  const reviewPhotos = [product, ...sameBrand, ...complementary]
    .flatMap((p) => {
      const src = p.images?.[0]?.src;
      if (!src || seen.has(src)) return [];
      seen.add(src);
      return [{ src, product: getShortName(p, getBrand(p)) }];
    })
    .slice(0, 6);

  return (
    <>
      <nav aria-label="Kruimelpad" className="shell pt-5">
        <ol className="flex items-center gap-2 text-[11px] text-muted">
          <li>
            <Link href="/" className="hover:text-foreground transition-colors">
              Home
            </Link>
          </li>
          <li aria-hidden="true">/</li>
          {brandCat && (
            <>
              <li>
                <Link
                  href={`/collectie/${brandCat.slug}`}
                  className="hover:text-foreground transition-colors"
                >
                  {brand}
                </Link>
              </li>
              <li aria-hidden="true">/</li>
            </>
          )}
          <li className="text-foreground truncate max-w-[55vw] sm:max-w-none">
            {getShortName(product, brand)}
          </li>
        </ol>
      </nav>

      <ProductPageClient
        product={product}
        sizes={sizes}
        brand={brand}
        brandSlug={brandCat?.slug ?? null}
      />

      <ProductRail
        products={sameBrand}
        eyebrow={`Meer van ${brand}`}
        title={
          <>
            Dezelfde <span className="tone-em">signatuur</span>
          </>
        }
        intro={`Andere modellen van ${brand} die nu op voorraad liggen.`}
        link={
          brandCat
            ? { label: "Bekijk de collectie", href: `/collectie/${brandCat.slug}` }
            : undefined
        }
        tone="off"
      />

      <AccentBand />

      <ProductRail
        products={complementary}
        eyebrow="Compleet je look"
        title={
          <>
            Maak je outfit <span className="tone-em">af</span>
          </>
        }
        intro="Geselecteerd om naast dit model te dragen — en ook met gratis verzending."
      />

      <PhotoReviews photos={reviewPhotos} />

      <Faq />

      <BrandStrip />
    </>
  );
}
