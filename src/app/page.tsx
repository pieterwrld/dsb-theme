import { Hero } from "@/components/Hero";
import { BrandStrip } from "@/components/BrandStrip";
import { CollectionGrid, type CollectionTile } from "@/components/CollectionGrid";
import { AccentBand } from "@/components/AccentBand";
import { ProductRail } from "@/components/ProductRail";
import { PhotoReviews } from "@/components/PhotoReviews";
import { Comparison } from "@/components/Comparison";
import { Steps } from "@/components/Steps";
import { Faq } from "@/components/Faq";
import { FinalCta } from "@/components/FinalCta";
import {
  fetchProducts,
  getBrand,
  getShortName,
  type Product,
} from "@/lib/woocommerce";

export const revalidate = 300;

const COLLECTIONS: { title: string; slug: string; count: number; tagline?: string }[] = [
  { title: "Travis Scott", slug: "nike-travis-scott", count: 19, tagline: "Meest gezocht" },
  { title: "Dior B30", slug: "dior-b30", count: 8 },
  { title: "Hermès", slug: "hermes", count: 44 },
  { title: "Loro Piana", slug: "loro-piana", count: 62 },
  { title: "Louis Vuitton", slug: "louis-vuitton", count: 16 },
];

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
    fetchProducts({ category: "bestsellers", per_page: 12 }).catch(
      () => [] as Product[]
    ),
    fetchProducts({ orderby: "date", order: "desc", per_page: 12 }).catch(
      () => [] as Product[]
    ),
    fetchProducts({ category: "sale", per_page: 12 }).catch(() => [] as Product[]),
    getTiles(),
  ]);

  const heroProducts = (bestsellers.length ? bestsellers : newest).filter(
    (p) => p.images?.[0]?.src
  );

  // Real product shots double as the review photos. Sneakers first, and each
  // photo keeps its own product label so the caption always matches the image.
  const seen = new Set<string>();
  const reviewPhotos = [...bestsellers, ...newest]
    .filter((p) => p.categories?.some((c) => c.slug.includes("shoes")))
    .flatMap((p) => {
      const src = p.images?.[0]?.src;
      if (!src || seen.has(src)) return [];
      seen.add(src);
      return [{ src, product: getShortName(p, getBrand(p)) }];
    })
    .slice(0, 6);

  return (
    <>
      <Hero products={heroProducts} />

      <BrandStrip />

      <ProductRail
        products={bestsellers.length ? bestsellers : newest}
        eyebrow="Best verkocht"
        title={
          <>
            De paren die <span className="tone-gold">iedereen wil</span>
          </>
        }
        intro="Onze meest bestelde modellen van dit moment. Op voorraad en klaar voor verzending."
        link={{ label: "Shop bestsellers", href: "/collectie/bestsellers" }}
      />

      <AccentBand />

      <CollectionGrid collections={tiles} />

      <PhotoReviews photos={reviewPhotos} />

      <ProductRail
        products={newest}
        eyebrow="Nieuw binnen"
        title={
          <>
            Net <span className="tone-gold">binnengekomen</span>
          </>
        }
        intro="De nieuwste aanwinsten in de collectie, als eerste bij ons te vinden."
        link={{ label: "Bekijk alles", href: "/collectie/nieuw" }}
        tone="off"
      />

      <Comparison />

      <Steps />

      {saleItems.length > 0 && (
        <ProductRail
          products={saleItems}
          eyebrow="Afgeprijsd"
          title={
            <>
              Nu in de <span className="tone-gold">sale</span>
            </>
          }
          intro="Geselecteerde modellen met korting. Op = op."
          link={{ label: "Alles in de sale", href: "/collectie/sale" }}
        />
      )}

      <Faq />

      <FinalCta />
    </>
  );
}
