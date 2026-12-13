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

/* Desktop keeps the editorial asymmetry: one hero tile two columns wide
   and two rows tall, the rest single. Mobile stays a strict 2x2x2 — pairs
   all the way down, no orphan row. */
const SPANS = [
  "lg:col-span-2 lg:row-span-2",
  "lg:col-span-1",
  "lg:col-span-1",
  "lg:col-span-1",
  "lg:col-span-1",
  "lg:col-span-1",
];

const HEIGHTS = [
  "h-[13.5rem] sm:h-[16rem] lg:h-full lg:min-h-[33rem]",
  "h-[13.5rem] sm:h-[16rem] lg:h-[16rem]",
  "h-[13.5rem] sm:h-[16rem] lg:h-[16rem]",
  "h-[13.5rem] sm:h-[16rem] lg:h-[16rem]",
  "h-[13.5rem] sm:h-[16rem] lg:h-[16rem]",
  "h-[13.5rem] sm:h-[16rem] lg:h-[16rem]",
];

export function CollectionGrid({
  collections,
}: {
  collections: CollectionTile[];
}) {
  const tiles = collections.slice(0, 6);

  return (
    <section className="bg-white py-20 md:py-28">
      <div className="shell">
        <SectionHead
          eyebrow="Collecties"
          title={
            <>
              Vind jouw <span className="tone-em">stijl.</span>
            </>
          }
          intro="Van Dior B30 tot Travis Scott — blader per collectie en vind het paar dat bij je past."
          link={{ label: "Alle collecties", href: "/collectie/alle-producten" }}
        />

        <div className="mt-12 grid auto-rows-min grid-cols-2 gap-2.5 sm:gap-3.5 lg:grid-cols-3">
          {tiles.map((c, i) => (
            <Link
              key={c.slug}
              href={`/collectie/${c.slug}`}
              className={`reveal media-zoom group relative overflow-hidden rounded-[18px] bg-[#0a0a0a] ${SPANS[i]} ${HEIGHTS[i]}`}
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
                className={`absolute left-3.5 top-3.5 font-mono font-bold tracking-tight text-white/40 md:left-5 md:top-5 ${
                  i === 0 ? "text-[12px] md:text-[13px]" : "text-[10px] md:text-[11px]"
                }`}
              >
                {String(i + 1).padStart(2, "0")}
              </span>

              {/* Count pill */}
              <span className="absolute right-3.5 top-3.5 rounded-full border border-white/20 bg-black/35 px-2 py-0.5 font-mono text-[9px] text-white/70 backdrop-blur-sm md:right-5 md:top-5 md:px-2.5 md:py-1 md:text-[10px]">
                {c.count} modellen
              </span>

              {/* Label */}
              <div className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 p-3.5 md:gap-4 md:p-6">
                <div>
                  {c.tagline && (
                    <p className="eyebrow mb-1.5 hidden text-white/50 sm:block">
                      {c.tagline}
                    </p>
                  )}
                  <h3
                    className={`display text-white ${
                      i === 0
                        ? "text-[clamp(1.1rem,4.6vw,2.9rem)]"
                        : "text-[clamp(0.95rem,3.4vw,1.6rem)]"
                    }`}
                  >
                    {c.title}
                  </h3>
                </div>

                <span className="hidden h-10 w-10 shrink-0 place-items-center rounded-full border border-white/25 bg-white/10 text-white backdrop-blur-sm transition-all duration-500 group-hover:border-transparent group-hover:bg-white group-hover:text-[#0a0a0a] sm:grid">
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
