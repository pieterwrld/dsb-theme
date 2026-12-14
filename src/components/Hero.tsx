import { Photo } from "./Photo";
import Link from "next/link";
import { BrandStrip } from "./BrandStrip";
import { decodeEntities, type Product } from "@/lib/woocommerce";
import { CUSTOMERS_SERVED } from "@/lib/commerce";

const TRUST = [
  { icon: "clock", label: "Morgen in huis" },
  { icon: "truck", label: "Gratis verzending" },
  { icon: "star", label: "Direct uit voorraad" },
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
  if (name === "clock")
    return (
      <svg {...p}>
        <circle cx="12" cy="12" r="8.6" />
        <path d="M12 6.8V12l3.3 2.1" />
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
export function Hero({
  products,
}: {
  products: Product[];
}) {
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
          <div className="grid items-center gap-10 pb-20 pt-12 lg:min-h-[76vh] lg:grid-cols-[1.18fr_1fr] lg:gap-8 lg:pb-28 lg:pt-14">
            {/* ---------- Copy ---------- */}
            <div className="relative max-w-2xl">
              <h1 className="display display-hero text-[#0a0a0a]">
                <span
                  className="line line-in"
                  style={{ "--ld": "180ms" } as React.CSSProperties}
                >
                  <span>Exclusieve stijl.</span>
                </span>
                <span
                  className="line line-in"
                  style={{ "--ld": "320ms" } as React.CSSProperties}
                >
                  <span className="tone-em">Binnen handbereik.</span>
                </span>
              </h1>

              <p
                className="rise-in mt-7 max-w-lg text-[15px] leading-relaxed text-[var(--color-muted)]"
                style={{ "--delay": "640ms" } as React.CSSProperties}
              >
                Ontdek de populairste sneakers, kleding en accessoires. Scherp
                geprijsd, direct uit voorraad en altijd gratis verzonden.
              </p>

              <div
                className="rise-in mt-9 flex flex-wrap items-center gap-3"
                style={{ "--delay": "720ms" } as React.CSSProperties}
              >
                <Link
                  href="/collectie/alle-producten"
                  className="btn btn--lg btn-dark"
                >
                  Shop de collectie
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
                style={{ "--delay": "800ms" } as React.CSSProperties}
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
                      <Photo
                        src={picks[0].images[0].src}
                        srcset={picks[0].images[0].srcset}
                        alt={decodeEntities(picks[0].name)}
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
                      <Photo
                        src={picks[1].images[0].src}
                        srcset={picks[1].images[0].srcset}
                        alt={decodeEntities(picks[1].name)}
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
                      <Photo
                        src={picks[2].images[0].src}
                        srcset={picks[2].images[0].srcset}
                        alt={decodeEntities(picks[2].name)}
                        sizes="(max-width: 1024px) 48vw, 24vw"
                        className="object-cover"
                      />
                    </div>
                  </div>
                </div>
              )}

              {/* A price here priced the three shoes on screen and nothing
                  else, which is a fact about the photo rather than about the
                  shop. The badge now carries the one number the owner can
                  stand behind. Not "nummer één in kwaliteit": nobody counted,
                  so nobody can check it. */}
              {picks[0] && (
                <div
                  className="rise-in absolute bottom-[15%] left-[-3%] z-10 flex items-center gap-2.5 rounded-full bg-[#0a0a0a] py-2 pl-2.5 pr-4 shadow-[0_14px_30px_-14px_rgba(10,10,10,0.5)]"
                  style={{ "--delay": "880ms" } as React.CSSProperties}
                >
                  <Trophy />
                  <div>
                    <p className="font-mono text-[13.5px] font-bold leading-none text-white">
                      {CUSTOMERS_SERVED.split(" ")[0]}
                    </p>
                    <p className="mt-1 text-[10px] font-semibold uppercase leading-none tracking-[0.07em] text-white/45">
                      {CUSTOMERS_SERVED.split(" ").slice(1).join(" ")}
                    </p>
                  </div>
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

/**
 * The cup. Light travels across the bowl rather than the cup bobbing about:
 * a trophy that wobbles reads as a sticker, a trophy that catches the light
 * reads as metal. Two sparks follow the sweep, a beat apart.
 */
function Trophy() {
  return (
    <span aria-hidden className="relative block h-8 w-8 flex-shrink-0">
      <svg viewBox="0 0 32 32" className="h-full w-full">
        <defs>
          <linearGradient id="dsb-cup" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stopColor="#f3dca4" />
            <stop offset="0.45" stopColor="#d9b870" />
            <stop offset="1" stopColor="#b08e45" />
          </linearGradient>
          <clipPath id="dsb-cup-clip">
            <path d="M10 6h12v6.2a6 6 0 0 1-12 0z" />
          </clipPath>
        </defs>

        {/* handles */}
        <path
          d="M10 7.6H7.4a2.6 2.6 0 0 0 2.6 4.3M22 7.6h2.6a2.6 2.6 0 0 1-2.6 4.3"
          fill="none"
          stroke="url(#dsb-cup)"
          strokeWidth="1.5"
          strokeLinecap="round"
        />
        {/* bowl */}
        <path d="M10 6h12v6.2a6 6 0 0 1-12 0z" fill="url(#dsb-cup)" />
        {/* stem and base */}
        <path
          d="M16 18.2v3.4M12.4 24.6h7.2"
          stroke="url(#dsb-cup)"
          strokeWidth="1.8"
          strokeLinecap="round"
        />
        <rect x="11.4" y="25.4" width="9.2" height="1.8" rx="0.9" fill="url(#dsb-cup)" />

        {/* the sweep, clipped to the bowl */}
        <g clipPath="url(#dsb-cup-clip)">
          <rect
            className="cup-shine"
            x="-9"
            y="4"
            width="5.4"
            height="12"
            fill="#fffdf6"
            opacity="0.72"
            transform="skewX(-18)"
          />
        </g>

        {/* sparks */}
        <circle className="cup-spark" cx="24.8" cy="5.2" r="1.05" fill="#f6e4b4" />
        <circle
          className="cup-spark cup-spark--late"
          cx="6.6"
          cy="14.6"
          r="0.8"
          fill="#f6e4b4"
        />
      </svg>
    </span>
  );
}
