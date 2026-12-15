import {
  buildSizeOptions,
  decodeEntities,
  dsbExtension,
  fetchProduct,
  fetchProducts,
  fetchVariations,
  getBrand,
  getBrandRef,
  variationSize,
  type Product,
} from "@/lib/woocommerce";
import { ProductPageClient } from "./ProductPageClient";
import { ProductRail } from "@/components/ProductRail";
import { AccentBand } from "@/components/AccentBand";
import { PhotoReviews } from "@/components/PhotoReviews";
import { Faq } from "@/components/Faq";
import { AboutStrip } from "@/components/AboutStrip";
import { BrandStrip } from "@/components/BrandStrip";
import { getProductReviews } from "@/lib/reviews-view";
import { getRating } from "@/lib/ratings";
import { getDeliveryPlan, getPreorderPlan } from "@/lib/commerce";
import { fill, getStoreConfig, productInGender, type StoreConfig } from "@/lib/store-config";
import { chooseSizeSet, productGenders } from "@/lib/sizes";
import { formatMoney } from "@/lib/cart";
import { notFound } from "next/navigation";
import type { Metadata } from "next";

export const dynamic = "force-dynamic";

interface PageProps {
  params: Promise<{ slug: string }>;
}

/** Departments that are not footwear — the cross-sell for a pair of shoes. */
const NON_FOOTWEAR = ["tassen", "dames-tassen", "jassen", "bodywarmers", "essentials-fog", "mutsen", "cap", "accessoires"];
const FOOTWEAR = ["men-shoes", "women-shoes", "men-slippers-sandals", "women-slippers-sandals", "loafers"];

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const [product, cfg] = await Promise.all([fetchProduct(slug), getStoreConfig()]);

  if (!product) {
    return { title: "Product niet gevonden — DripStoreBro" };
  }

  const name = decodeEntities(product.name);
  const free = cfg.commerce.free_shipping ? `${cfg.copy.free_shipping} en ` : "";
  return {
    title: `${name} — DripStoreBro`,
    description: `${name} bij DripStoreBro. ${fill(cfg.copy.ship_today, cfg)} ${free}${fill(cfg.copy.returns, cfg)}.`,
    openGraph: {
      title: `${name} — DripStoreBro`,
      images: product.images?.[0]?.src ? [product.images[0].src] : undefined,
    },
  };
}

function isFootwear(product: Product): boolean {
  return Boolean(product.categories?.some((c) => FOOTWEAR.includes(c.slug) || c.slug.includes("shoes")));
}

/**
 * Keep a rail inside the visitor's department. A product filed only under
 * heren keeps damesproducten out of its rails and the other way round; a
 * unisex product, or one in no gendered category, shows both.
 */
function genderFilter(product: Product, cfg: StoreConfig): (p: Product) => boolean {
  const genders = productGenders(product.categories.map((c) => c.slug), cfg);
  if (genders.size !== 1) return () => true;
  const [only] = [...genders];
  return (p) => productInGender(p.categories.map((c) => c.slug), only, cfg);
}

/** Products from the same house, which is what someone browses next. */
async function getSameBrand(product: Product, cfg: StoreConfig): Promise<Product[]> {
  const brand = getBrandRef(product);
  if (!brand) return [];
  try {
    const keep = genderFilter(product, cfg);
    const siblings = await fetchProducts({ brand: brand.slug, per_page: 30 });
    return siblings.filter((p) => p.id !== product.id && keep(p)).slice(0, 16);
  } catch {
    return [];
  }
}

/**
 * Cross-sell across departments: a bag or a jacket next to a pair of
 * sneakers, sneakers next to a bag — in the visitor's own department. When it
 * has nothing, the rail does not render at all rather than fill up with
 * arrivals that have no relation to what is on screen.
 */
async function getComplementary(product: Product, cfg: StoreConfig): Promise<Product[]> {
  const wantFootwear = !isFootwear(product);
  const keep = genderFilter(product, cfg);
  try {
    const pools = await Promise.all(
      (wantFootwear ? FOOTWEAR.slice(0, 2) : NON_FOOTWEAR).map((slug) =>
        fetchProducts({ category: slug, per_page: 12 }).catch(() => [])
      )
    );

    const seen = new Set<number>([product.id]);
    const out: Product[] = [];
    // Round-robin so one big department does not fill the whole rail.
    for (let i = 0; i < 12; i++) {
      for (const pool of pools) {
        const p = pool[i];
        if (!p || seen.has(p.id) || !keep(p)) continue;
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
  const [product, cfg] = await Promise.all([fetchProduct(slug), getStoreConfig()]);

  if (!product) {
    notFound();
  }

  // Variations carry the real per-size stock; the attribute terms only list
  // which sizes the product could have.
  const [variations, sameBrand, complementary, reviews] = await Promise.all([
    fetchVariations(product),
    getSameBrand(product, cfg),
    getComplementary(product, cfg),
    getProductReviews(product),
  ]);

  const categorySlugs = product.categories.map((c) => c.slug);
  const sizeSet = chooseSizeSet(
    categorySlugs,
    [
      ...variations.map(variationSize),
      ...(product.attributes.find((a) => a.has_variations)?.terms.map((t) => t.name) ?? []),
    ],
    cfg
  );
  const sizes = buildSizeOptions(product, variations, sizeSet?.sizes ?? null);

  /* Computed here, on the server, so the dates cannot disagree with the
     browser's clock and trip a hydration mismatch. */
  const plan = getDeliveryPlan(cfg.commerce);
  const delivery = {
    beforeCutoff: plan.beforeCutoff,
    shipsToday: plan.shipsToday,
    shipLabel: plan.shipLabel,
    deliveryLabel: plan.deliveryLabel,
  };
  const preorderWindows: Record<string, string> = {};
  for (const s of sizes) {
    if (s.status !== "preorder" || !s.leadTime) continue;
    const key = `${s.leadTime.min}-${s.leadTime.max}`;
    preorderWindows[key] ??= getPreorderPlan(cfg.commerce, s.leadTime).label;
  }

  const ext = dsbExtension(product);
  const referencePrice =
    ext?.reference_price && product.on_sale
      ? formatMoney(ext.reference_price, product.prices.currency_minor_unit)
      : null;

  const brand = getBrand(product);
  const brandRef = getBrandRef(product);

  return (
    <>
      <ProductPageClient
        product={product}
        sizes={sizes}
        brand={brand}
        brandHref={brandRef ? `/merk/${brandRef.slug}` : null}
        delivery={delivery}
        preorderWindows={preorderWindows}
        referencePrice={referencePrice}
        rating={getRating(product)}
      />

      <ProductRail
        products={sameBrand}
        title={
          <>
            Meer van <span className="tone-em">{brandRef?.name ?? brand}</span>
          </>
        }
        intro="Ontdek andere modellen uit dezelfde collectie."
        link={brandRef ? { label: "Bekijk de collectie", href: `/merk/${brandRef.slug}` } : undefined}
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
