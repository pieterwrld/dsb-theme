import Link from "next/link";
import type { Metadata } from "next";
import { Photo } from "@/components/Photo";
import { BrandStrip } from "@/components/BrandStrip";
import { buildNav } from "@/lib/nav-data";
import { getStoreConfig } from "@/lib/store-config";

export const revalidate = 3600;

export const metadata: Metadata = {
  title: "Merken | DripStoreBro",
  description: "Alle merken bij DripStoreBro, van A tot Z.",
};

/** Every brand the shop carries: the featured ones as tiles, then A–Z. */
export default async function BrandsPage() {
  const cfg = await getStoreConfig();
  const { brands } = await buildNav(cfg);
  const featured = brands.filter((b) => b.featured);
  const sorted = [...brands].sort((a, b) => a.name.localeCompare(b.name, "nl"));
  const letters = new Map<string, typeof sorted>();
  for (const b of sorted) {
    const l = /^[a-z]/i.test(b.name) ? b.name[0].toUpperCase() : "#";
    letters.set(l, [...(letters.get(l) ?? []), b]);
  }

  return (
    <>
      <section className="coll-head relative isolate overflow-hidden">
        <div className="noise absolute inset-0" aria-hidden="true" />
        <div className="shell relative z-10 pb-14 pt-11 md:pb-20 md:pt-16">
          <p className="eyebrow text-white/45">Merken</p>
          <h1 className="display display-lg mt-3 text-white">
            Alle <em>merken</em>
          </h1>
          <p className="mt-4 max-w-md text-[14px] leading-relaxed text-white/60">
            <span className="num text-white">{brands.length}</span> merken, van A tot Z.
          </p>
        </div>
      </section>

      {featured.length > 0 && (
        <section className="shell pt-10 md:pt-14" aria-labelledby="featured-brands">
          <h2 id="featured-brands" className="eyebrow text-muted">
            Uitgelicht
          </h2>
          <ul className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            {featured.map((b) => (
              <li key={b.slug}>
                <Link href={b.href} className="group block">
                  <div className="media-zoom relative aspect-[4/5] overflow-hidden rounded-[14px] bg-[var(--color-surface)]">
                    {b.image && (
                      <Photo src={b.image} alt="" sizes="(max-width: 640px) 48vw, (max-width: 1024px) 32vw, 23vw" className="object-cover" />
                    )}
                    <span aria-hidden="true" className="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-black/60 to-transparent" />
                    <span className="absolute inset-x-4 bottom-4 flex items-end justify-between gap-2 text-white">
                      <span className="text-[15px] font-bold uppercase tracking-[0.04em]">{b.name}</span>
                      <span className="num text-[11px] text-white/70">{b.count}</span>
                    </span>
                  </div>
                </Link>
              </li>
            ))}
          </ul>
        </section>
      )}

      <section className="shell py-12 md:py-16" aria-label="Merken van A tot Z">
        <div className="grid gap-x-10 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
          {[...letters.entries()].map(([letter, list]) => (
            <div key={letter} className="border-t border-[var(--color-border-custom)] pt-4">
              <p className="display text-[28px] leading-none text-[var(--color-muted-dark)]">{letter}</p>
              <ul className="mt-3">
                {list.map((b) => (
                  <li key={b.slug}>
                    <Link href={b.href} className="group flex min-h-11 items-center justify-between gap-3 py-1.5 text-[15px] font-medium">
                      <span className="link-draw">{b.name}</span>
                      <span className="num text-[12px] text-muted">{b.count}</span>
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          ))}
        </div>
      </section>

      <BrandStrip />
    </>
  );
}
