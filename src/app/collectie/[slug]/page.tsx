import {
  BRAND_DISPLAY_NAMES,
  BRAND_SLUGS,
  decodeEntities,
  fetchCategories,
  fetchProducts,
  fetchSizeIndex,
  sizeRank,
  type Product,
} from "@/lib/woocommerce";
import { CollectionBrowser, type BrandLink } from "@/components/collection/CollectionBrowser";
import { BrandStrip } from "@/components/BrandStrip";
import { notFound } from "next/navigation";
import type { Metadata } from "next";

/* Reading real sizes costs one request per product, so the page is cached and
   rebuilt in the background rather than assembled per visitor. */
export const revalidate = 900;
export const maxDuration = 60;

/**
 * Build the collections people actually navigate to, rather than assembling
 * each one the first time somebody asks. Every slug here is already a
 * constant in this codebase — the brand roster and the departments below —
 * so this adds no API call of its own; Next shares the fetch cache across the
 * pages, which is why thirty pages cost barely more than one.
 *
 * Any other slug still renders on demand and is cached from then on.
 */
export function generateStaticParams() {
  return [...BRAND_SLUGS, ...Object.keys(DEPARTMENTS)].map((slug) => ({ slug }));
}

interface PageProps {
  params: Promise<{ slug: string }>;
}

/** Collections that describe a department rather than a house. */
const DEPARTMENTS: Record<string, string> = {
  "alle-producten": "Alles",
  "men-shoes": "Heren schoenen",
  "women-shoes": "Dames schoenen",
  "men-slippers-sandals": "Heren slippers",
  "women-slippers-sandals": "Dames slippers",
  "slippers-sandalen-2": "Slippers & sandalen",
  accessoires: "Accessoires",
  nieuw: "Nieuw binnen",
  sale: "Sale",
  bestsellers: "Bestsellers",
  trainers: "Trainers",
};

export async function generateMetadata({ params }: PageProps): Promise<Metadata> {
  const { slug } = await params;
  const categories = await fetchCategories().catch(() => []);
  const category = categories.find((c) => c.slug === slug);
  const name =
    BRAND_DISPLAY_NAMES[slug] ??
    DEPARTMENTS[slug] ??
    (category ? decodeEntities(category.name) : slug);

  return {
    title: `${name} — DripStoreBro`,
    description: `Shop ${name} bij DripStoreBro. Filter op maat en merk, alles wat je ziet ligt op voorraad.`,
  };
}

export default async function CollectionPage({ params }: PageProps) {
  const { slug } = await params;

  const [categories, products, sizeIndex] = await Promise.all([
    fetchCategories(),
    // Ask the API for this category directly. Fetching the catalogue and
    // filtering here would silently drop everything past the first page.
    fetchProducts({ category: slug, per_page: 100 }).catch(() => [] as Product[]),
    // Real per-size stock for the whole catalogue, in eight requests.
    fetchSizeIndex().catch(() => null),
  ]);

  const category = categories.find((c) => c.slug === slug);
  if (!category) {
    notFound();
  }

  const title =
    BRAND_DISPLAY_NAMES[slug] ??
    DEPARTMENTS[slug] ??
    decodeEntities(category.name);

  // Only the sizes that exist in THIS collection, so a sneaker page never
  // offers XL and a knitwear page never offers 38.5.
  const allSizes = sizeIndex
    ? [
        ...new Set(products.flatMap((p) => sizeIndex[p.id] ?? [])),
      ].sort((a, b) => sizeRank(a) - sizeRank(b))
    : [];

  const allCount =
    categories.find((c) => c.slug === "alle-producten")?.count ?? products.length;

  const brandLinks: BrandLink[] = [
    { slug: "alle-producten", label: "Alle merken", count: allCount },
    ...BRAND_SLUGS.flatMap((s) => {
      const c = categories.find((cat) => cat.slug === s);
      if (!c || c.count === 0) return [];
      return [
        {
          slug: c.slug,
          label: BRAND_DISPLAY_NAMES[c.slug] ?? decodeEntities(c.name),
          count: c.count,
        },
      ];
    }).sort((a, b) => b.count - a.count),
  ];

  const inStock = products.filter((p) => p.is_in_stock).length;

  return (
    <>
      {/* Masthead. Bordeaux owns the top of this page because AccentBand —
          its usual region — is not on it: the licence moves, it never doubles. */}
      <section className="coll-head relative isolate overflow-hidden">
        <span
          aria-hidden="true"
          className="coll-head__ghost pointer-events-none absolute -bottom-[0.42em] left-[-0.035em] whitespace-nowrap font-extrabold uppercase"
        >
          {title}
        </span>
        <div className="noise absolute inset-0" aria-hidden="true" />

        <div className="shell relative z-10 pb-16 pt-12 md:pb-24 md:pt-16">
          <p className="eyebrow text-white/45">Collectie</p>
          <h1 className="display display-lg mt-3 text-white">{title}</h1>

          <p className="mt-4 max-w-md text-[14px] leading-relaxed text-white/60">
            {products.length > 0 ? (
              <>
                <span className="num text-white">{products.length}</span>{" "}
                {products.length === 1 ? "model" : "modellen"}
                {inStock > 0 && inStock < products.length && (
                  <>
                    , waarvan{" "}
                    <span className="num text-white">{inStock}</span> direct
                    leverbaar
                  </>
                )}
                . Filter op maat en zie in één keer wat er in jouw maat ligt.
              </>
            ) : (
              <>Deze collectie is op dit moment leeg.</>
            )}
          </p>
        </div>
      </section>

      {products.length === 0 ? (
        <div className="shell py-24 text-center">
          <p className="text-[15px] font-semibold">Nog niets in deze collectie.</p>
          <p className="mx-auto mt-2 max-w-sm text-[13px] leading-relaxed text-muted">
            Er komt wekelijks nieuwe voorraad binnen. Stuur ons gerust een
            WhatsApp als je iets specifieks zoekt.
          </p>
        </div>
      ) : (
        <CollectionBrowser
          products={products}
          sizeIndex={sizeIndex}
          allSizes={allSizes}
          brandLinks={brandLinks}
          activeSlug={slug}
        />
      )}

      <BrandStrip />
    </>
  );
}
