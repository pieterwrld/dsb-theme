import Image from "next/image";
import Link from "next/link";
import { decodeEntities, type Product } from "@/lib/woocommerce";

const TRUST = [
  { icon: "star", label: "Topmerken" },
  { icon: "truck", label: "Gratis verzending" },
  { icon: "return", label: "30 dagen retour" },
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

export function Hero({ products }: { products: Product[] }) {
  const picks = products.filter((p) => p.images?.[0]?.src).slice(0, 4);

  return (
    <section className="noise spotlight relative overflow-hidden bg-[#0a0a0a]">
      {/* Ambient glows */}
      <div
        aria-hidden
        className="pointer-events-none absolute -right-[12%] top-[-18%] h-[46rem] w-[46rem] rounded-full opacity-[0.22] blur-[110px]"
        style={{
          background:
            "radial-gradient(circle, #d4af37 0%, #b8860b 38%, transparent 68%)",
        }}
      />
      <div
        aria-hidden
        className="pointer-events-none absolute -left-[16%] bottom-[-26%] h-[36rem] w-[36rem] rounded-full opacity-[0.13] blur-[120px]"
        style={{
          background: "radial-gradient(circle, #e8c766 0%, transparent 70%)",
        }}
      />

      {/* Oversized watermark */}
      <div
        aria-hidden
        className="pointer-events-none absolute inset-x-0 bottom-[-9%] select-none overflow-hidden text-center"
      >
        <span className="display whitespace-nowrap text-[21vw] leading-none text-white/[0.016]">
          DRIPSTOREBRO
        </span>
      </div>

      <div className="shell relative">
        <div className="grid items-center gap-10 pb-16 pt-14 lg:min-h-[82vh] lg:grid-cols-[1.05fr_1fr] lg:gap-6 lg:pb-24 lg:pt-16">
          {/* ---------- Copy ---------- */}
          <div className="relative z-10 max-w-xl">
            <div
              className="rise-in inline-flex items-center gap-2.5 rounded-full border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/[0.09] px-3.5 py-1.5"
              style={{ "--delay": "60ms" } as React.CSSProperties}
            >
              <span className="pulse-dot h-1.5 w-1.5 rounded-full bg-[var(--color-accent-bright)]" />
              <span className="eyebrow text-[var(--color-accent-bright)]">
                Nieuw binnen
              </span>
            </div>

            <h1 className="display display-xl mt-6 text-white">
              <span className="line line-in" style={{ "--ld": "140ms" } as React.CSSProperties}>
                <span>De sneakers</span>
              </span>
              <span className="line line-in" style={{ "--ld": "250ms" } as React.CSSProperties}>
                <span>
                  van <span className="tone-fade-dark">het</span>
                </span>
              </span>
              <span className="line line-in" style={{ "--ld": "360ms" } as React.CSSProperties}>
                <span className="gold-text">moment</span>
              </span>
            </h1>

            <p
              className="rise-in mt-7 max-w-md text-[15px] leading-relaxed text-white/55"
              style={{ "--delay": "520ms" } as React.CSSProperties}
            >
              Dior, Hermès, Louis Vuitton, Travis Scott — de modellen waar
              iedereen het over heeft. Beperkte voorraad, gratis verzending.
            </p>

            <div
              className="rise-in mt-9 flex flex-wrap items-center gap-3"
              style={{ "--delay": "620ms" } as React.CSSProperties}
            >
              <Link href="/collectie/men-shoes" className="btn btn--lg btn-light">
                Ontdekken
                <span className="btn__badge">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                    <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </span>
              </Link>
              <Link
                href="/collectie/bestsellers"
                className="btn btn--flat btn-outline"
              >
                Bestsellers
              </Link>
            </div>

            <ul
              className="rise-in mt-10 flex flex-wrap gap-x-6 gap-y-3"
              style={{ "--delay": "720ms" } as React.CSSProperties}
            >
              {TRUST.map((t) => (
                <li
                  key={t.label}
                  className="flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.11em] text-white/45"
                >
                  <span className="text-[var(--color-accent-light)]">
                    <TrustIcon name={t.icon} />
                  </span>
                  {t.label}
                </li>
              ))}
            </ul>
          </div>

          {/* ---------- Product composite ---------- */}
          <div className="relative h-[21rem] sm:h-[26rem] lg:h-[34rem]">
            {picks[0] && (
              <div
                className="scale-in absolute left-[2%] top-[6%] w-[58%] drop-shadow-[0_40px_60px_rgba(0,0,0,0.75)]"
                style={{ "--delay": "300ms" } as React.CSSProperties}
              >
                <div className="float-a overflow-hidden rounded-[18px] border border-white/10 bg-gradient-to-br from-white/[0.09] to-white/[0.02] p-2 backdrop-blur-sm">
                  <div className="relative aspect-square overflow-hidden rounded-[12px] bg-white">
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
                className="scale-in absolute right-[1%] top-[-2%] w-[44%] drop-shadow-[0_30px_50px_rgba(0,0,0,0.7)]"
                style={{ "--delay": "450ms" } as React.CSSProperties}
              >
                <div className="float-b overflow-hidden rounded-[16px] border border-white/10 bg-white/[0.06] p-1.5 backdrop-blur-sm">
                  <div className="relative aspect-square overflow-hidden rounded-[11px] bg-white">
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
                className="scale-in absolute bottom-[2%] right-[6%] w-[48%] drop-shadow-[0_34px_55px_rgba(0,0,0,0.7)]"
                style={{ "--delay": "600ms" } as React.CSSProperties}
              >
                <div className="float-c overflow-hidden rounded-[16px] border border-white/10 bg-white/[0.06] p-1.5 backdrop-blur-sm">
                  <div className="relative aspect-square overflow-hidden rounded-[11px] bg-white">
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

            {/* Floating price tag */}
            {picks[0] && (
              <div
                className="rise-in absolute bottom-[16%] left-[-2%] z-10 rounded-full border border-white/15 bg-black/75 px-4 py-2.5 backdrop-blur-md"
                style={{ "--delay": "760ms" } as React.CSSProperties}
              >
                <p className="label-mono text-white/45">Vanaf</p>
                <p className="font-mono text-[15px] font-bold text-[var(--color-accent-bright)]">
                  €79,95
                </p>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Bottom fade into next section */}
      <div
        aria-hidden
        className="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-black/40 to-transparent"
      />
    </section>
  );
}
