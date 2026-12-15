import { Photo } from "./Photo";
import Link from "next/link";
import { decodeEntities, type Product } from "@/lib/woocommerce";
import { getStoreConfig, hasImage, isExternalHref, linkHref } from "@/lib/store-config";
import { UspIcon } from "./UspIcon";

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

function CtaLink({ href, className, children }: { href: string; className: string; children: React.ReactNode }) {
  return isExternalHref(href) ? (
    <a href={href} className={className}>
      {children}
    </a>
  ) : (
    <Link href={href} className={className}>
      {children}
    </Link>
  );
}

interface Pic {
  src: string;
  srcset?: string | null;
  alt: string;
  pos?: string;
}

/**
 * "De items die je zoekt." — the third section of the homepage, and the
 * former hero's composition: three photographs dealt out of one point that
 * then float on their own breath. The owner sets the three photographs in
 * DSB Store Manager; until then the first three bestsellers stand in.
 *
 * Desktop: copy on the left, the composition on the right. Phone: headline
 * and intro first, then the composition, then the reasons and the buttons.
 * Its entrance waits for the section to scroll into view.
 */
export async function Lifestyle({ products }: { products: Product[] }) {
  const cfg = await getStoreConfig();
  const l = cfg.lifestyle;
  const configured: Pic[] = l.images.filter(hasImage).map((im) => ({
    src: im.url,
    srcset: im.srcset ?? null,
    alt: im.alt,
    pos: `${im.focal_x}% ${im.focal_y}%`,
  }));
  const fallback: Pic[] = products
    .filter((p) => p.images?.[0]?.src)
    .map((p) => ({ src: p.images[0].src, srcset: p.images[0].srcset ?? null, alt: decodeEntities(p.name) }));
  const picks = [...configured, ...fallback].slice(0, 3);
  const primary = linkHref(l.cta_primary.link);
  const secondary = linkHref(l.cta_secondary.link);
  const usps = l.usps.filter((u) => u.text).slice(0, 4);

  return (
    <section className="relative isolate overflow-hidden bg-[var(--color-bg-off)]" aria-labelledby="lifestyle-title">
      <div
        aria-hidden
        className="pointer-events-none absolute inset-x-0 bottom-0 z-0 flex select-none justify-center"
      >
        <span className="display whitespace-nowrap text-[11vw] leading-none text-[#0a0a0a]/[0.045]">DRIPSTOREBRO</span>
      </div>

      <div className="shell relative z-10">
        <div className="lifestyle-stage reveal-quiet grid items-center gap-x-8 gap-y-10 py-20 lg:grid-cols-[1.05fr_1fr] lg:py-28">
          {/* ---------- Copy: headline and intro ---------- */}
          <div className="max-w-xl lg:col-start-1 lg:row-start-1 lg:self-end">
            <h2 id="lifestyle-title" className="display display-hero text-[#0a0a0a]">
              <span className="line line-in" style={{ "--ld": "120ms" } as React.CSSProperties}>
                <span>{l.headline_1}</span>
              </span>
              {l.headline_2 && (
                <span className="line line-in" style={{ "--ld": "260ms" } as React.CSSProperties}>
                  <span className="tone-em">{l.headline_2}</span>
                </span>
              )}
            </h2>
            {l.text && (
              <p className="rise-in mt-6 max-w-lg text-[15px] leading-relaxed text-[var(--color-muted)]" style={{ "--delay": "420ms" } as React.CSSProperties}>
                {l.text}
              </p>
            )}
          </div>

          {/* ---------- Composition ---------- */}
          <div className="relative h-[21rem] sm:h-[26rem] lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:h-[33rem]">
            {picks[0] && (
              <div
                className="deal-in absolute left-[2%] top-[7%] w-[58%]"
                style={{ "--delay": "240ms", "--from-x": "14%", "--from-y": "2.5rem", "--from-r": "-9deg" } as React.CSSProperties}
              >
                <div className="float-a overflow-hidden rounded-[18px] bg-white p-2 shadow-[0_28px_60px_-20px_rgba(10,10,10,0.3)] ring-1 ring-[#0a0a0a]/[0.07]">
                  <div className="relative aspect-square overflow-hidden rounded-[12px] bg-[var(--color-surface)]">
                    <Photo src={picks[0].src} srcset={picks[0].srcset} alt={picks[0].alt} sizes="(max-width: 1024px) 60vw, 30vw" className="object-cover" style={picks[0].pos ? { objectPosition: picks[0].pos } : undefined} />
                  </div>
                </div>
              </div>
            )}

            {picks[1] && (
              <div
                className="deal-in absolute right-[1%] top-[-1%] w-[44%]"
                style={{ "--delay": "370ms", "--from-x": "-20%", "--from-y": "3.5rem", "--from-r": "11deg" } as React.CSSProperties}
              >
                <div className="float-b overflow-hidden rounded-[16px] bg-white p-1.5 shadow-[0_22px_45px_-18px_rgba(10,10,10,0.28)] ring-1 ring-[#0a0a0a]/[0.07]">
                  <div className="relative aspect-square overflow-hidden rounded-[11px] bg-[var(--color-surface)]">
                    <Photo src={picks[1].src} srcset={picks[1].srcset} alt={picks[1].alt} sizes="(max-width: 1024px) 45vw, 22vw" className="object-cover" style={picks[1].pos ? { objectPosition: picks[1].pos } : undefined} />
                  </div>
                </div>
              </div>
            )}

            {picks[2] && (
              <div
                className="deal-in absolute bottom-[3%] right-[6%] w-[48%]"
                style={{ "--delay": "500ms", "--from-x": "-16%", "--from-y": "-2.5rem", "--from-r": "8deg" } as React.CSSProperties}
              >
                <div className="float-c overflow-hidden rounded-[16px] bg-white p-1.5 shadow-[0_24px_48px_-18px_rgba(10,10,10,0.28)] ring-1 ring-[#0a0a0a]/[0.07]">
                  <div className="relative aspect-square overflow-hidden rounded-[11px] bg-[var(--color-surface)]">
                    <Photo src={picks[2].src} srcset={picks[2].srcset} alt={picks[2].alt} sizes="(max-width: 1024px) 48vw, 24vw" className="object-cover" style={picks[2].pos ? { objectPosition: picks[2].pos } : undefined} />
                  </div>
                </div>
              </div>
            )}

            {/* The badge carries the one number the owner can stand behind.
                Not "nummer één in kwaliteit": nobody counted, so nobody can
                check it. */}
            {l.show_badge && picks[0] && (
              <div
                className="rise-in absolute bottom-[15%] left-[-3%] z-10 flex items-center gap-2.5 rounded-full bg-[#0a0a0a] py-2 pl-2.5 pr-4 shadow-[0_14px_30px_-14px_rgba(10,10,10,0.5)]"
                style={{ "--delay": "780ms" } as React.CSSProperties}
              >
                <Trophy />
                <div>
                  <p className="font-mono text-[13.5px] font-bold leading-none text-white">{cfg.commerce.customers_served}</p>
                  <p className="mt-1 text-[10px] font-semibold uppercase leading-none tracking-[0.07em] text-white/45">tevreden klanten</p>
                </div>
              </div>
            )}
          </div>

          {/* ---------- Reasons and buttons ---------- */}
          <div className="max-w-xl lg:col-start-1 lg:row-start-2 lg:self-start">
            {usps.length > 0 && (
              <ul className="rise-in grid grid-cols-2 gap-x-5 gap-y-3" style={{ "--delay": "560ms" } as React.CSSProperties}>
                {usps.map((u, i) => (
                  <li key={`${u.text}-${i}`} className="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.1em] text-[#3d3a36]">
                    <span className="grid h-7 w-7 flex-shrink-0 place-items-center rounded-full bg-white ring-1 ring-[var(--color-border-custom)]">
                      <UspIcon name={u.icon} size={13} />
                    </span>
                    {u.text}
                  </li>
                ))}
              </ul>
            )}

            {(primary || secondary) && (
              <div className="rise-in mt-8 flex flex-wrap items-center gap-3" style={{ "--delay": "680ms" } as React.CSSProperties}>
                {primary && (
                  <CtaLink href={primary} className="btn btn--lg btn-dark">
                    {l.cta_primary.label}
                    <span className="btn__badge">
                      <Arrow />
                    </span>
                  </CtaLink>
                )}
                {secondary && (
                  <CtaLink href={secondary} className="btn btn--flat btn-outline-dark">
                    {l.cta_secondary.label}
                  </CtaLink>
                )}
              </div>
            )}
          </div>
        </div>
      </div>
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
