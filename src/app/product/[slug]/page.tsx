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
import { AboutStrip } from "@/components/AboutStrip";
import { BrandStrip } from "@/components/BrandStrip";
import { CUSTOMER_REVIEWS } from "@/content/reviews";
import { CUTOFF_LABEL, RETURN_DAYS, getDeliveryPlan } from "@/lib/commerce";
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
    description: `${name} kopen bij DripStoreBro. Altijd gratis verzending, voor ${CUTOFF_LABEL} besteld op werkdagen morgen in huis, ${RETURN_DAYS} dagen bedenktijd.`,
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
 * sneakers next to a bag. Only ever the opposite department — when it has
 * nothing, the rail does not render at all rather than fill with arrivals that
 * have no relation to what is on screen.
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

  /* Computed here, on the server, so the dates cannot disagree with the
     browser's clock and trip a hydration mismatch. */
  const plan = getDeliveryPlan();
  const delivery = {
    beforeCutoff: plan.beforeCutoff,
    shipLabel: plan.shipLabel,
    deliveryLabel: plan.deliveryLabel,
    nextDay: plan.nextDay,
  };
  const brand = getBrand(product);
  const brandCat = product.categories?.find((c) => !NON_BRAND_CAT.has(c.slug));

  /* A review is shown against the product it was written for, and nothing
     else. One with no productSlug is a shop review and says so. */
  const bySlug = new Map(
    [product, ...sameBrand, ...complementary].map((p) => [p.slug, p])
  );
  const reviews = CUSTOMER_REVIEWS.map((r) => {
    const subject = r.productSlug ? bySlug.get(r.productSlug) : undefined;
    return {
      ...r,
      photo: subject?.images?.[0]?.src ?? null,
      productName: subject ? getShortName(subject, getBrand(subject)) : null,
    };
  });

  return (
    <>
      <ProductPageClient
        product={product}
        sizes={sizes}
        brand={brand}
        brandSlug={brandCat?.slug ?? null}
        delivery={delivery}
      />

      <ProductRail
        products={sameBrand}
        title={
          <>
            Meer van <span className="tone-em">{brand}</span>
          </>
        }
        intro="Ontdek andere modellen uit dezelfde collectie."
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
        title={
          <>
            Maak je look <span className="tone-em">compleet</span>
          </>
        }
        intro="Ontdek items die goed passen bij jouw selectie."
      />

      <PhotoReviews reviews={reviews} />

      <AboutStrip />

      <Faq />

      <BrandStrip />
    </>
  );
}
