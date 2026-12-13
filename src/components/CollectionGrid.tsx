import Image from "next/image";
import Link from "next/link";
import { SectionHead } from "./SectionHead";

export interface CollectionTile {
  title: string;
  slug: string;
  count: number;
  image: string | null;
  tagline?: string;
}

const SPANS = [
  "lg:col-span-2 lg:row-span-2",
  "lg:col-span-1",
  "lg:col-span-1",
  "lg:col-span-1",
  "lg:col-span-2",
];

const HEIGHTS = [
  "h-[26rem] lg:h-full lg:min-h-[34rem]",
  "h-[16rem] lg:h-[16.5rem]",
  "h-[16rem] lg:h-[16.5rem]",
  "h-[16rem] lg:h-[16.5rem]",
  "h-[16rem] lg:h-[16.5rem]",
];

export function CollectionGrid({
  collections,
}: {
  collections: CollectionTile[];
}) {
  const tiles = collections.slice(0, 5);

  return (
    <section className="bg-white py-20 md:py-28">
      <div className="shell">
        <SectionHead
          eyebrow="Collecties"
          title={
            <>
              Vind jouw <span className="tone-gold">stijl.</span>
            </>
          }
          intro="Van Dior B30 tot Travis Scott — blader per collectie en vind het paar dat bij je past."
          link={{ label: "Alle collecties", href: "/collectie/alle-producten" }}
        />

        <div className="mt-12 grid auto-rows-min grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
          {tiles.map((c, i) => (
            <Link
              key={c.slug}
              href={`/collectie/${c.slug}`}
              className={`reveal card-lift media-zoom group relative overflow-hidden rounded-[18px] bg-[#0a0a0a] ${SPANS[i]} ${HEIGHTS[i]}`}
              style={{ "--reveal-delay": `${i * 90}ms` } as React.CSSProperties}
            >
              {c.image && (
                <Image
                  src={c.image}
                  alt={c.title}
                  fill
                  sizes={
                    i === 0
                      ? "(max-width: 1024px) 100vw, 55vw"
                      : "(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 28vw"
                  }
                  className="object-cover opacity-85 transition-opacity duration-700 group-hover:opacity-100"
                />
              )}

              {/* Scrim */}
              <div
                aria-hidden
                className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-black/10"
              />

              {/* Number */}
              <span
                className={`absolute left-5 top-5 font-mono font-bold tracking-tight text-white/35 ${
                  i === 0 ? "text-[13px]" : "text-[11px]"
                }`}
              >
                {String(i + 1).padStart(2, "0")}
              </span>

              {/* Count pill */}
              <span className="absolute right-5 top-5 rounded-full border border-white/20 bg-black/35 px-2.5 py-1 font-mono text-[10px] text-white/70 backdrop-blur-sm">
                {c.count} modellen
              </span>

              {/* Label */}
              <div className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-5 md:p-6">
                <div>
                  {c.tagline && (
                    <p className="eyebrow mb-2 text-[var(--color-accent-bright)]">
                      {c.tagline}
                    </p>
                  )}
                  <h3
                    className={`display text-white ${
                      i === 0
                        ? "text-[clamp(1.9rem,3.6vw,2.9rem)]"
                        : "text-[clamp(1.25rem,2vw,1.6rem)]"
                    }`}
                  >
                    {c.title}
                  </h3>
                </div>

                <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-white/25 bg-white/10 text-white backdrop-blur-sm transition-all duration-500 group-hover:border-transparent group-hover:bg-white group-hover:text-[#0a0a0a]">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                    <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </span>
              </div>
            </Link>
          ))}
        </div>
      </div>
    </section>
  );
}
