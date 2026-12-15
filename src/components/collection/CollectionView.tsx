import { BrandStrip } from "@/components/BrandStrip";
import { buildCollection, facetGroups, type CollectionSpec } from "@/lib/collection";
import type { StoreConfig } from "@/lib/config";
import type { Category, Product } from "@/lib/woocommerce";
import { CollectionBrowser, type BrandNavLink } from "./CollectionBrowser";

interface CollectionViewProps {
  spec: CollectionSpec;
  cfg: StoreConfig;
  products: Product[];
  index: Record<number, string[]> | null;
  categories: Category[];
  eyebrow: string;
  brandNav?: { links: BrandNavLink[]; active: string } | null;
}

/** Masthead, quick filters, grid. Shared by /collectie, /merk. */
export function CollectionView({ spec, cfg, products, index, categories, eyebrow, brandNav = null }: CollectionViewProps) {
  const data = buildCollection(products, index, facetGroups(spec, cfg, categories), cfg);
  const total = data.items.length;
  const direct = data.items.filter((i) => i.status === "in_stock").length;

  return (
    <>
      {/* Bordeaux owns the top of this page: AccentBand, its usual region,
          is not on it, so the licence moves rather than doubles. */}
      <section className="coll-head relative isolate overflow-hidden">
        <span
          aria-hidden="true"
          className="coll-head__ghost pointer-events-none absolute -bottom-[0.42em] left-[-0.035em] whitespace-nowrap font-extrabold uppercase"
        >
          {spec.title}
        </span>
        <div className="noise absolute inset-0" aria-hidden="true" />
        <div className="shell relative z-10 pb-14 pt-11 md:pb-20 md:pt-16">
          <p className="eyebrow text-white/45">{eyebrow}</p>
          <h1 className="display display-lg mt-3 text-white">{spec.title}</h1>
          {spec.subtitle && <p className="mt-4 max-w-md text-[15px] leading-relaxed text-white/75">{spec.subtitle}</p>}
          <p className="mt-3 max-w-md text-[13.5px] leading-relaxed text-white/55">
            {total === 0 ? (
              "Deze collectie is op dit moment leeg."
            ) : (
              <>
                <span className="num text-white">{total}</span> {total === 1 ? "model" : "modellen"}
                {data.sizesKnown && direct > 0 && direct < total && (
                  <>
                    , waarvan <span className="num text-white">{direct}</span> direct leverbaar
                  </>
                )}
                .
              </>
            )}
          </p>
        </div>
      </section>

      {total === 0 ? (
        <div className="shell py-24 text-center">
          <p className="text-[15px] font-semibold">Nog niets in deze collectie.</p>
          <p className="mx-auto mt-2 max-w-sm text-[13px] leading-relaxed text-muted">
            Zoek je iets specifieks? Stuur ons gerust een WhatsApp.
          </p>
        </div>
      ) : (
        <CollectionBrowser
          items={data.items}
          groups={data.groups}
          genders={data.genders}
          hasPreorders={data.hasPreorders}
          sizesKnown={data.sizesKnown}
          brandNav={brandNav}
          saleFilter={spec.slug !== "sale"}
          title={spec.title}
        />
      )}

      <BrandStrip />
    </>
  );
}
