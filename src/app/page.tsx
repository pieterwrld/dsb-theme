import { Hero } from "@/components/Hero";
import { CollectionGrid, type CollectionTile } from "@/components/CollectionGrid";
import { AccentBand } from "@/components/AccentBand";
import { ProductRail } from "@/components/ProductRail";
import { PhotoReviews } from "@/components/PhotoReviews";
import { WhyDsb } from "@/components/WhyDsb";
import { Steps } from "@/components/Steps";
import { Faq } from "@/components/Faq";
import { Spotlight, type SpotlightProduct } from "@/components/Spotlight";
import { FinalCta } from "@/components/FinalCta";
import { CUSTOMER_REVIEWS } from "@/content/reviews";
import {
  buildSizeOptions,
  fetchProducts,
  fetchVariations,
  getBrand,
  getFormattedPrice,
  getShortName,
  type Product,
} from "@/lib/woocommerce";

export const revalidate = 300;

const COLLECTIONS: { title: string; slug: string; tagline?: string }[] = [
  { title: "Travis Scott", slug: "nike-travis-scott", tagline: "Meest gezocht" },
  { title: "Dior B30", slug: "dior-b30" },
  { title: "Hermès", slug: "hermes" },
  { title: "Loro Piana", slug: "loro-piana" },
  { title: "Louis Vuitton", slug: "louis-vuitton" },
  { title: "Prada", slug: "prada" },
];

/**
 * The spotlight presents ONE model, so the pick has to be worth the stage: a
 * sneaker first (the section is built around a shoe), on sale if one is, and
 * always with a photograph. Its size count comes from the live variations —
 * the attribute list would claim every size exists.
 */
async function getSpotlight(pool: Product[]): Promise<SpotlightProduct | null> {
  const shot = (p: Product) => Boolean(p.images?.[0]?.src);
  const shoe = (p: Product) =>
    p.categories?.some((c) => c.slug.includes("shoes")) ?? false;

  /* The stage carries one name in letters a metre high, so it should be a
     name the shop is known for, in the order the brief ranks them. */
  const HERO = ["Travis Scott", "Dior", "Hermès", "Louis Vuitton", "Prada", "Chanel"];
  const ranked = [...pool].sort((a, b) => {
    const r = (p: Product) => {
      const i = HERO.indexOf(getBrand(p));
      return i === -1 ? HERO.length : i;
    };
    return r(a) - r(b);
  });

  /* The stage prints the brand and the model on separate lines, so a product
     whose own title carries the brand reads as one thing ("TRAVIS SCOTT /
     Nike Air Jordan 1 Low Olive") rather than two unrelated names. */
  const named = (p: Product) => {
    const brand = getBrand(p).toLowerCase();
    return brand.length > 2 && p.name.toLowerCase().includes(brand);
  };

  const pick =
    ranked.find((p) => shot(p) && shoe(p) && named(p) && p.on_sale) ??
    ranked.find((p) => shot(p) && shoe(p) && p.on_sale) ??
    ranked.find((p) => shot(p) && shoe(p)) ??
    ranked.find(shot);
  if (!pick) return null;

  const variations = await fetchVariations(pick).catch(() => [] as Product[]);
  const sizes = buildSizeOptions(pick, variations);
  const available = sizes.filter((s) => s.available).length;
  const brand = getBrand(pick);
  const { current, original, discount } = getFormattedPrice(pick);

  return {
    image: pick.images[0].src,
    brand: brand || "DripStoreBro",
    name: getShortName(pick, brand),
    href: `/product/${pick.slug}`,
    price: current,
    original,
    discount,
    sizeCount: available > 0 ? available : null,
    inStock: pick.is_in_stock,
  };
}

async function getTiles(): Promise<CollectionTile[]> {
  const results = await Promise.all(
    COLLECTIONS.map(async (c) => {
      try {
        const items = await fetchProducts({ category: c.slug, per_page: 4 });
        const withImage = items.find((p) => p.images?.[0]?.src);
        return { ...c, image: withImage?.images[0].src ?? null };
      } catch {
        return { ...c, image: null };
      }
    })
  );
  return results;
}

export default async function HomePage() {
  const [bestsellers, newest, saleItems, tiles] = await Promise.all([
    fetchProducts({ category: "bestsellers", per_page: 24 }).catch(
      () => [] as Product[]
    ),
    fetchProducts({ orderby: "date", order: "desc", per_page: 16 }).catch(
      () => [] as Product[]
    ),
    fetchProducts({ category: "sale", per_page: 12 }).catch(() => [] as Product[]),
    getTiles(),
  ]);

  const heroProducts = (bestsellers.length ? bestsellers : newest).filter(
    (p) => p.images?.[0]?.src
  );

  /* Only products the shop actually marked as bestsellers carry that label.
     The brand chips then show the brands inside that selection, which is a
     smaller roster than the catalogue — and the honest one. */
  const bestsellerPool = bestsellers.filter((p) => p.images?.[0]?.src);
  const spotlight = await getSpotlight(
    bestsellerPool.length ? bestsellerPool : newest
  );

  /* "Vanaf" has to name a price someone can actually pay today. */
  /* Reviews come from src/content/reviews.ts and nowhere else. A review that
     names a product gets that product's own photograph; a review of the shop
     gets none. Nothing is attached to a product it does not mention. */
  const bySlug = new Map(
    [...bestsellers, ...newest, ...saleItems].map((p) => [p.slug, p])
  );
  const reviews = CUSTOMER_REVIEWS.map((r) => {
    const product = r.productSlug ? bySlug.get(r.productSlug) : undefined;
    return {
      ...r,
      photo: product?.images?.[0]?.src ?? null,
      productName: product
        ? getShortName(product, getBrand(product))
        : null,
    };
  });

  return (
    <>
      <Hero products={heroProducts} />

      <ProductRail
        products={bestsellerPool}
        title={
          <>
            Onze <span className="tone-em">bestsellers</span>
          </>
        }
        intro="De populairste modellen van dit moment. Ontdek de favorieten van onze klanten."
        link={{ label: "Bekijk alle bestsellers", href: "/collectie/bestsellers" }}
        filterByBrand
      />

      <AccentBand />

      <CollectionGrid collections={tiles} />

      <PhotoReviews reviews={reviews} />

      {spotlight && <Spotlight product={spotlight} />}

      <ProductRail
        products={newest}
        title={
          <>
            Nieuw <span className="tone-em">binnen</span>
          </>
        }
        intro="Ontdek de nieuwste toevoegingen aan onze collectie."
        link={{ label: "Bekijk alle nieuwe items", href: "/collectie/nieuw" }}
        tone="off"
      />

      <WhyDsb />

      <Steps />

      {saleItems.length > 0 && (
        <ProductRail
          products={saleItems}
          eyebrow="Sale"
          title={
            <>
              Meer stijl voor <span className="tone-em">minder</span>
            </>
          }
          intro="Shop geselecteerde sneakers, kleding en accessoires met extra korting."
          link={{ label: "Shop de sale", href: "/collectie/sale" }}
        />
      )}

      <Faq />

      <FinalCta />
    </>
  );
}
