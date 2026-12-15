import Link from "next/link";
import { Photo } from "./Photo";
import { SectionHead } from "./SectionHead";
import type { CollectionTile } from "./CollectionGrid";

/**
 * "Shop per categorie." Six upright tiles, one per department. Deliberately
 * a different shape from the brand grid above it: portrait and even, read as
 * a row of shelves rather than an editorial spread. Pairs on a phone, three
 * on a tablet, six across on a desktop.
 */
export function CategoryTiles({
  tiles,
  title,
  intro,
}: {
  tiles: CollectionTile[];
  title: React.ReactNode;
  intro?: string;
}) {
  if (tiles.length === 0) return null;
  return (
    <section className="bg-white py-20 md:py-28" aria-label="Shop per categorie">
      <div className="shell">
        <SectionHead eyebrow="Categorieën" title={title} intro={intro || undefined} />
        <ul className="mt-10 grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 lg:grid-cols-6">
          {tiles.slice(0, 6).map((t, i) => (
            <li key={`${t.href}-${i}`} className="reveal" style={{ "--reveal-delay": `${i * 70}ms` } as React.CSSProperties}>
              <Link href={t.href} className="media-zoom group relative block aspect-[3/4] overflow-hidden rounded-[16px] bg-[var(--color-surface)]">
                {t.image && (
                  <Photo
                    src={t.image}
                    srcset={t.srcset}
                    alt=""
                    sizes="(max-width: 640px) 48vw, (max-width: 1024px) 31vw, 16vw"
                    className="object-cover transition-transform duration-700 ease-out group-hover:scale-[1.05]"
                    style={t.position ? { objectPosition: t.position } : undefined}
                  />
                )}
                <span aria-hidden className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent" />
                <span className="absolute inset-x-0 bottom-0 flex items-center justify-between gap-2 p-3.5">
                  <span className="display text-[clamp(1rem,3.6vw,1.25rem)] text-white">{t.title}</span>
                  <span className="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/15 text-white ring-1 ring-white/30 backdrop-blur-sm transition-colors duration-300 group-hover:bg-white group-hover:text-[#0a0a0a]">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden="true">
                      <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                    </svg>
                  </span>
                </span>
              </Link>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
