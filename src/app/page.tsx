import { Hero } from "@/components/Hero";
import { CollectionGrid, type CollectionTile } from "@/components/CollectionGrid";
import { AccentBand } from "@/components/AccentBand";
import { ProductRail } from "@/components/ProductRail";
import { PhotoReviews } from "@/components/PhotoReviews";
import { Comparison } from "@/components/Comparison";
import { Steps } from "@/components/Steps";
import { Faq } from "@/components/Faq";
import { ShoeStage } from "@/components/ShoeStage";
import { FinalCta } from "@/components/FinalCta";
import { resolveReviews } from "@/lib/reviews-view";
import {
  fetchCategoryBySlug,
  fetchProducts,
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

  /* The only number this section states comes from the catalogue itself. */
  const catalogue = await fetchCategoryBySlug("alle-producten").catch(() => null);

  const heroProducts = (bestsellers.length ? bestsellers : newest).filter(
    (p) => p.images?.[0]?.src
  );

  /* Only products the shop actually marked as bestsellers carry that label.
     The brand chips then show the brands inside that selection, which is a
     smaller roster than the catalogue — and the honest one. */
  const bestsellerPool = bestsellers.filter((p) => p.images?.[0]?.src);

  const reviews = await resolveReviews([
    ...bestsellers,
    ...newest,
    ...saleItems,
  ]);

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

      <ShoeStage modelCount={catalogue?.count ?? null} />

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

      <Comparison />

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
