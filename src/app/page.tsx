import { HeroCampaign } from "@/components/HeroCampaign";
import { Lifestyle } from "@/components/Lifestyle";
import { CollectionGrid, type CollectionTile } from "@/components/CollectionGrid";
import { CategoryTiles } from "@/components/CategoryTiles";
import { ProductRail } from "@/components/ProductRail";
import { PhotoReviews } from "@/components/PhotoReviews";
import { Comparison } from "@/components/Comparison";
import { Steps } from "@/components/Steps";
import { Faq } from "@/components/Faq";
import { ShoeStage } from "@/components/ShoeStage";
import { FinalCta } from "@/components/FinalCta";
import { EmTitle } from "@/components/EmTitle";
import { getHomeReviews } from "@/lib/reviews-view";
import { fetchProducts, type Product } from "@/lib/woocommerce";
import {
  getStoreConfig,
  hasImage,
  linkHref,
  objectPosition,
  type ConfigImage,
  type ConfigLink,
  type StoreConfig,
} from "@/lib/store-config";

export const revalidate = 300;

interface TileConfig {
  enabled: boolean;
  label: string;
  link: ConfigLink;
  image: ConfigImage;
}

/** The first product a link points at, for a tile the owner gave no photo. */
async function firstProduct(link: ConfigLink, cfg: StoreConfig): Promise<Product | null> {
  try {
    if (link.type === "category") return (await fetchProducts({ category: link.value, per_page: 1 }))[0] ?? null;
    if (link.type === "brand") return (await fetchProducts({ brand: link.value, per_page: 1 }))[0] ?? null;
    if (link.type === "collection") {
      const col = cfg.collections.find((c) => c.slug === link.value);
      if (col?.categories?.length) return (await fetchProducts({ category: col.categories.join(","), per_page: 1 }))[0] ?? null;
      if (col?.brands?.length) return (await fetchProducts({ brand: col.brands[0], per_page: 1 }))[0] ?? null;
    }
  } catch {
    /* a tile without a photo is still a working link */
  }
  return null;
}

async function resolveTiles(tiles: TileConfig[], cfg: StoreConfig): Promise<CollectionTile[]> {
  const out = await Promise.all(
    tiles
      .filter((t) => t.enabled)
      .map(async (t): Promise<CollectionTile | null> => {
        const href = linkHref(t.link);
        if (!href) return null;
        if (hasImage(t.image)) {
          return { title: t.label, href, image: t.image.url, srcset: t.image.srcset ?? null, position: objectPosition(t.image) };
        }
        const p = await firstProduct(t.link, cfg);
        const im = p?.images?.[0];
        return { title: t.label, href, image: im?.src ?? null, srcset: im?.srcset ?? null };
      })
  );
  return out.filter((t): t is CollectionTile => t !== null);
}

/**
 * The homepage, in the order and with the sections the owner set in DSB
 * Store Manager → Homepage. Each section reads its own words from the same
 * settings; this file only decides which data each one needs.
 */
export default async function HomePage() {
  const cfg = await getStoreConfig();
  const home = cfg.homepage;
  const on = new Set(home.sections.filter((s) => s.enabled).map((s) => s.id));
  const order = home.sections.filter((s) => s.enabled).map((s) => s.id);

  const [bestsellers, newest, saleItems, brandTiles, categoryTiles, reviews] = await Promise.all([
    on.has("bestsellers") || on.has("lifestyle")
      ? (home.bestsellers.product_ids.length
          ? fetchProducts({ include: home.bestsellers.product_ids, per_page: 24 })
          : fetchProducts({ category: home.bestsellers.category || "bestsellers", per_page: 24 })
        ).catch(() => [] as Product[])
      : Promise.resolve([] as Product[]),
    on.has("new")
      ? fetchProducts({ category: home.new.category || undefined, orderby: "date", order: "desc", per_page: 16 }).catch(() => [] as Product[])
      : Promise.resolve([] as Product[]),
    on.has("sale")
      ? fetchProducts({ category: home.sale.category || "sale", per_page: 12 }).catch(() => [] as Product[])
      : Promise.resolve([] as Product[]),
    on.has("brands") ? resolveTiles(home.brands.tiles, cfg) : Promise.resolve([]),
    on.has("categories") ? resolveTiles(home.categories.tiles, cfg) : Promise.resolve([]),
    on.has("reviews") ? getHomeReviews() : Promise.resolve([]),
  ]);

  /* Only products the shop actually marked as bestsellers carry that label. */
  const bestsellerPool = bestsellers.filter((p) => p.images?.[0]?.src);

  const sections: Record<string, React.ReactNode> = {
    hero: <HeroCampaign key="hero" />,
    bestsellers: (
      <ProductRail
        key="bestsellers"
        products={bestsellerPool}
        title={<EmTitle text={home.bestsellers.title} />}
        intro={home.bestsellers.text || undefined}
        link={
          linkHref(home.bestsellers.cta.link)
            ? { label: home.bestsellers.cta.label, href: linkHref(home.bestsellers.cta.link)! }
            : undefined
        }
        filterByBrand={home.bestsellers.brand_filter}
      />
    ),
    lifestyle: <Lifestyle key="lifestyle" products={bestsellerPool} />,
    brands: (
      <CollectionGrid
        key="brands"
        collections={brandTiles}
        title={<EmTitle text={home.brands.title} />}
        intro={home.brands.text || undefined}
        link={linkHref(home.brands.cta.link) ? { label: home.brands.cta.label, href: linkHref(home.brands.cta.link)! } : undefined}
      />
    ),
    new: (
      <ProductRail
        key="new"
        products={newest}
        title={<EmTitle text={home.new.title} />}
        intro={home.new.text || undefined}
        link={linkHref(home.new.cta.link) ? { label: home.new.cta.label, href: linkHref(home.new.cta.link)! } : undefined}
        tone="off"
      />
    ),
    categories: (
      <CategoryTiles
        key="categories"
        tiles={categoryTiles}
        title={<EmTitle text={home.categories.title} />}
        intro={home.categories.text || undefined}
      />
    ),
    reviews: <PhotoReviews key="reviews" reviews={reviews} />,
    sale:
      saleItems.length > 0 ? (
        <ProductRail
          key="sale"
          products={saleItems}
          eyebrow="Sale"
          title={<EmTitle text={home.sale.title} />}
          intro={home.sale.text || undefined}
          link={linkHref(home.sale.cta.link) ? { label: home.sale.cta.label, href: linkHref(home.sale.cta.link)! } : undefined}
        />
      ) : null,
    faq: <Faq key="faq" />,
    final_cta: <FinalCta key="final_cta" />,
    spotlight: <ShoeStage key="spotlight" />,
    comparison: <Comparison key="comparison" />,
    steps: <Steps key="steps" />,
  };

  return <>{order.map((id) => sections[id] ?? null)}</>;
}
