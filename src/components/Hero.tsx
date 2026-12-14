import Image from "next/image";
import Link from "next/link";
import { BrandStrip } from "./BrandStrip";
import { decodeEntities, type Product } from "@/lib/woocommerce";

const TRUST = [
  { icon: "star", label: "Topmerken" },
  { icon: "truck", label: "Gratis verzending" },
  { icon: "return", label: "14 dagen bedenktijd" },
  { icon: "lock", label: "Veilig betalen" },
];

function TrustIcon({ name }: { name: string }) {
  const p = {
    width: 14,
    height: 14,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 1.9,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
  };
  if (name === "star")
    return (
      <svg {...p}>
        <path d="M12 3l2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.4l6.1-.8L12 3z" />
      </svg>
    );
  if (name === "truck")
    return (
      <svg {...p}>
        <path d="M1 4h13v12H1zM15 8h4.5L23 11v5h-8V8z" />
        <circle cx="5.5" cy="18.5" r="2.2" />
        <circle cx="18.5" cy="18.5" r="2.2" />
      </svg>
    );
  if (name === "return")
    return (
      <svg {...p}>
        <path d="M1 4v6h6" />
        <path d="M3.5 15a9 9 0 102.1-9.4L1 10" />
      </svg>
    );
  return (
    <svg {...p}>
      <rect x="4" y="10" width="16" height="11" rx="2" />
      <path d="M8 10V7a4 4 0 118 0v3" />
    </svg>
  );
}

function Arrow() {
  return (
    <svg
      width="14"
      height="14"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="2.5"
    >
      <path
        d="M5 12h14M13 6l6 6-6 6"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
    </svg>
  );
}

/**
 * The focal moment of the whole site. ONE rehearsed entrance sequence
 * runs here — eyebrow, headline lines from behind a mask, product
 * composite, then the bordeaux band. Nothing further down the page
 * repeats this; sections below simply are there.
 */
export function Hero({ products }: { products: Product[] }) {
  const picks = products.filter((p) => p.images?.[0]?.src).slice(0, 3);

  return (
    <section className="relative isolate bg-[var(--color-bg-off)]">
      {/* The light stage. The band below is a sibling, not an overlay, so the
          wordmark can sit on the stage floor and still clear it. */}
      <div className="relative overflow-hidden">
        {/* Wordmark baseline. leading-none puts the cap baseline a shade above
            the stage floor, so the band meets whole letters, not sliced ones. */}
        <div
          aria-hidden
          className="pointer-events-none absolute inset-x-0 bottom-0 z-0 flex select-none justify-center"
        >
          <span
            className="fade-in display whitespace-nowrap text-[11vw] leading-none text-[#0a0a0a]/[0.05]"
            style={{ "--delay": "150ms" } as React.CSSProperties}
          >
            DRIPSTOREBRO
          </span>
        </div>

        <div className="shell relative z-10">
          <div className="grid items-center gap-10 pb-20 pt-12 lg:min-h-[76vh] lg:grid-cols-[1.04fr_1fr] lg:gap-8 lg:pb-28 lg:pt-14">
            {/* ---------- Copy ---------- */}
            <div className="relative max-w-2xl">
              <div
                className="rise-in inline-flex items-center gap-2.5 rounded-full border border-[#0a0a0a]/12 bg-white px-3.5 py-1.5"
                style={{ "--delay": "80ms" } as React.CSSProperties}
              >
                <span className="pulse-dot h-1.5 w-1.5 rounded-full bg-[var(--color-accent)]" />
                <span className="eyebrow text-[#0a0a0a]/70">Nieuw binnen</span>
              </div>

              <h1 className="display display-hero mt-6 text-[#0a0a0a]">
                <span
                  className="line line-in"
                  style={{ "--ld": "180ms" } as React.CSSProperties}
                >
                  <span>Dezelfde drip.</span>
                </span>
                <span
                  className="line line-in"
                  style={{ "--ld": "300ms" } as React.CSSProperties}
                >
                  <span>
                    Niet <span className="tone-fade">dezelfde</span>
                  </span>
                </span>
                <span
                  className="line line-in"
                  style={{ "--ld": "420ms" } as React.CSSProperties}
                >
                  <span className="tone-em">prijs.</span>
                </span>
              </h1>

              <p
                className="rise-in mt-7 max-w-md text-[15px] leading-relaxed text-[var(--color-muted)]"
                style={{ "--delay": "700ms" } as React.CSSProperties}
              >
                Dior, Hermès, Louis Vuitton, Travis Scott — de modellen waar
                iedereen het over heeft. Beperkte voorraad, gratis verzending.
              </p>

              <div
                className="rise-in mt-9 flex flex-wrap items-center gap-3"
                style={{ "--delay": "790ms" } as React.CSSProperties}
              >
                <Link
                  href="/collectie/men-shoes"
                  className="btn btn--lg btn-dark"
                >
                  Ontdekken
                  <span className="btn__badge">
                    <Arrow />
                  </span>
                </Link>
                <Link
                  href="/collectie/bestsellers"
                  className="btn btn--flat btn-outline-dark"
                >
                  Bestsellers
                </Link>
              </div>

              <ul
                className="rise-in mt-10 flex flex-wrap gap-x-6 gap-y-3"
                style={{ "--delay": "870ms" } as React.CSSProperties}
              >
                {TRUST.map((t) => (
                  <li
                    key={t.label}
                    className="flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.11em] text-[var(--color-muted)]"
                  >
                    <span className="text-[#0a0a0a]">
                      <TrustIcon name={t.icon} />
                    </span>
                    {t.label}
                  </li>
                ))}
              </ul>
            </div>

            {/* ---------- Product composite ---------- */}
            <div className="relative h-[21rem] sm:h-[26rem] lg:h-[33rem]">
              {picks[0] && (
                <div
                  className="deal-in absolute left-[2%] top-[7%] w-[58%]"
                  style={
                    {
                      "--delay": "320ms",
                      "--from-x": "14%",
                      "--from-y": "2.5rem",
                      "--from-r": "-9deg",
                    } as React.CSSProperties
                  }
                >
                  <div className="float-a overflow-hidden rounded-[18px] bg-white p-2 shadow-[0_28px_60px_-20px_rgba(10,10,10,0.3)] ring-1 ring-[#0a0a0a]/[0.07]">
                    <div className="relative aspect-square overflow-hidden rounded-[12px] bg-[var(--color-surface)]">
                      <Image
                        src={picks[0].images[0].src}
                        alt={decodeEntities(picks[0].name)}
                        fill
                        sizes="(max-width: 1024px) 60vw, 30vw"
                        className="object-cover"
                        priority
                      />
                    </div>
                  </div>
                </div>
              )}

              {picks[1] && (
                <div
                  className="deal-in absolute right-[1%] top-[-1%] w-[44%]"
                  style={
                    {
                      "--delay": "450ms",
                      "--from-x": "-20%",
                      "--from-y": "3.5rem",
                      "--from-r": "11deg",
                    } as React.CSSProperties
                  }
                >
                  <div className="float-b overflow-hidden rounded-[16px] bg-white p-1.5 shadow-[0_22px_45px_-18px_rgba(10,10,10,0.28)] ring-1 ring-[#0a0a0a]/[0.07]">
                    <div className="relative aspect-square overflow-hidden rounded-[11px] bg-[var(--color-surface)]">
                      <Image
                        src={picks[1].images[0].src}
                        alt={decodeEntities(picks[1].name)}
                        fill
                        sizes="(max-width: 1024px) 45vw, 22vw"
                        className="object-cover"
                      />
                    </div>
                  </div>
                </div>
              )}

              {picks[2] && (
                <div
                  className="deal-in absolute bottom-[3%] right-[6%] w-[48%]"
                  style={
                    {
                      "--delay": "580ms",
                      "--from-x": "-16%",
                      "--from-y": "-2.5rem",
                      "--from-r": "8deg",
                    } as React.CSSProperties
                  }
                >
                  <div className="float-c overflow-hidden rounded-[16px] bg-white p-1.5 shadow-[0_24px_48px_-18px_rgba(10,10,10,0.28)] ring-1 ring-[#0a0a0a]/[0.07]">
                    <div className="relative aspect-square overflow-hidden rounded-[11px] bg-[var(--color-surface)]">
                      <Image
                        src={picks[2].images[0].src}
                        alt={decodeEntities(picks[2].name)}
                        fill
                        sizes="(max-width: 1024px) 48vw, 24vw"
                        className="object-cover"
                      />
                    </div>
                  </div>
                </div>
              )}

              {picks[0] && (
                <div
                  className="rise-in absolute bottom-[17%] left-[-2%] z-10 rounded-full bg-[#0a0a0a] px-4 py-2.5"
                  style={{ "--delay": "930ms" } as React.CSSProperties}
                >
                  <p className="label-mono text-white/45">Vanaf</p>
                  <p className="font-mono text-[15px] font-bold text-white">
                    €79,95
                  </p>
                </div>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* The band is part of the hero, not a section after it. */}
      <BrandStrip className="fade-in relative z-10" />
    </section>
  );
}
