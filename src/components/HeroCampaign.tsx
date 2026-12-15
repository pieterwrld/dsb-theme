import Link from "next/link";
import { fill, getStoreConfig, hasImage, isExternalHref, linkHref, type ConfigImage } from "@/lib/store-config";
import { UspIcon } from "./UspIcon";

function Arrow({ size = 14 }: { size?: number }) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden="true">
      <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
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

/**
 * The campaign hero. Everything in it comes from DSB Store Manager →
 * Homepage → Hero: the two photographs and their focal points, the scrim,
 * both headline lines, the shimmer, the six brand tiles, both buttons and the
 * three promises.
 *
 * Desktop: the photograph fills the hero; the copy and the tiles sit in a
 * column on the side the photograph leaves free, over a soft scrim.
 * Phone: the photograph is a band with the headline set into its foot, and
 * the tiles, buttons and promises follow on the stone underneath. Nothing is
 * forced to full screen height: the band is sized so the tiles still begin
 * on the first screen.
 */
export async function HeroCampaign() {
  const cfg = await getStoreConfig();
  const h = cfg.hero;
  const desktop = hasImage(h.image_desktop) ? h.image_desktop : null;
  const mobile = hasImage(h.image_mobile) ? h.image_mobile : desktop;
  const dark = h.tone !== "light";
  const strength = Math.min(90, Math.max(0, Number(h.overlay) || 0)) / 100;

  const cards = h.cards
    .filter((c) => c.enabled)
    .map((c) => ({ ...c, href: linkHref(c.link) }))
    .filter((c): c is typeof c & { href: string } => Boolean(c.href) && hasImage(c.image))
    .slice(0, 6);

  const primary = linkHref(h.cta_primary.link);
  const secondary = linkHref(h.cta_secondary.link);
  const usps = h.usps.filter((u) => u.text).slice(0, 3);

  /* Desktop ink follows the tone the owner chose for the photograph. */
  const ink = dark ? "lg:text-[#0a0a0a]" : "lg:text-white";
  const sub = dark ? "lg:text-[#3d3a36]" : "lg:text-white/80";
  const scrim = dark
    ? `linear-gradient(90deg, rgba(239,233,225,${Math.min(0.94, 0.42 + strength)}) 0%, rgba(239,233,225,${Math.min(0.8, 0.2 + strength * 0.8)}) 38%, rgba(239,233,225,0) 66%)`
    : `linear-gradient(90deg, rgba(10,10,10,${Math.min(0.9, 0.3 + strength)}) 0%, rgba(10,10,10,${Math.min(0.7, 0.12 + strength * 0.7)}) 40%, rgba(10,10,10,0) 68%)`;

  return (
    <section
      className="hero-campaign relative isolate overflow-hidden bg-[#ebe6de]"
      data-tone={dark ? "dark" : "light"}
      style={
        {
          "--hero-from": h.highlight_from,
          "--hero-to": h.highlight_to,
          "--hero-glint": h.highlight_glint,
          "--pos-m": mobile ? `${mobile.focal_x}% ${mobile.focal_y}%` : undefined,
          "--pos-d": desktop ? `${desktop.focal_x}% ${desktop.focal_y}%` : undefined,
        } as React.CSSProperties
      }
      aria-labelledby="hero-title"
    >
      {/* ---------- Photograph ---------- */}
      {(desktop || mobile) && (
        <div className="absolute inset-x-0 top-0 h-[var(--hero-band)] overflow-hidden bg-[#d9d2c7] lg:inset-0 lg:h-auto">
          <picture>
            {desktop && (
              <source media="(min-width: 1024px)" srcSet={desktop.srcset || desktop.url} sizes="100vw" width={desktop.width || undefined} height={desktop.height || undefined} />
            )}
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={(mobile ?? desktop)!.url}
              srcSet={(mobile ?? desktop)!.srcset || undefined}
              sizes="100vw"
              width={(mobile ?? desktop)!.width || undefined}
              height={(mobile ?? desktop)!.height || undefined}
              alt={(desktop ?? mobile)!.alt}
              fetchPriority="high"
              decoding="async"
              className="hero-photo absolute inset-0 h-full w-full object-cover"
            />
          </picture>
          {/* Phone: the photograph's foot darkens so the headline set into it
              reads in white. */}
          <div aria-hidden="true" className="absolute inset-x-0 bottom-0 h-[62%] bg-gradient-to-t from-black/75 via-black/30 to-transparent lg:hidden" />
          {/* Desktop: a soft scrim on the copy side only. */}
          <div aria-hidden="true" className="absolute inset-0 hidden lg:block" style={{ background: scrim }} />
        </div>
      )}

      <div className="shell relative z-10">
        <div className="lg:grid lg:min-h-[min(54rem,calc(100svh-7.5rem))] lg:grid-cols-[minmax(0,33rem)_1fr] lg:items-center lg:py-14">
          <div>
            {/* The headline sits in the photograph's foot on a phone. */}
            <div className="flex min-h-[var(--hero-band)] flex-col justify-end pb-7 lg:min-h-0 lg:pb-0">
              <h1
                id="hero-title"
                className={`display text-[clamp(2.15rem,8.4vw,3.05rem)] leading-[0.9] text-white lg:text-[clamp(2.6rem,3.6vw,3.7rem)] ${ink}`}
                style={{ letterSpacing: "-0.035em" }}
              >
                <span className="line line-in" style={{ "--ld": "160ms" } as React.CSSProperties}>
                  <span>{h.headline_1}</span>
                </span>
                {h.headline_2 && (
                  <span className="line line-in" style={{ "--ld": "300ms" } as React.CSSProperties}>
                    <span className={`hero-shimmer ${h.shimmer ? "hero-shimmer--on" : ""}`}>{h.headline_2}</span>
                  </span>
                )}
              </h1>
            </div>

            {h.subheadline && (
              <p
                className={`rise-in mt-6 max-w-md text-[14.5px] leading-relaxed text-[#4a4540] lg:mt-6 lg:text-[15.5px] ${sub}`}
                style={{ "--delay": "520ms" } as React.CSSProperties}
              >
                {h.subheadline}
              </p>
            )}

            {cards.length > 0 && (
              <nav aria-label="Shop per merk" className="mt-6 lg:mt-8">
                <ul className="grid max-w-[30rem] grid-cols-3 gap-2 sm:gap-2.5">
                  {cards.map((c, i) => (
                    <li key={`${c.href}-${i}`} className="rise-in min-w-0" style={{ "--delay": `${600 + i * 70}ms` } as React.CSSProperties}>
                      <CtaLink href={c.href} className="glass-tile">
                        <span className="glass-tile__media block">
                          {/* eslint-disable-next-line @next/next/no-img-element */}
                          <img
                            src={c.image.url}
                            srcSet={(c.image as ConfigImage).srcset || undefined}
                            sizes="(max-width: 640px) 30vw, 10rem"
                            alt=""
                            loading={i < 3 ? "eager" : "lazy"}
                            decoding="async"
                            className="absolute inset-0 h-full w-full object-cover"
                            style={{ objectPosition: `${c.image.focal_x}% ${c.image.focal_y}%` }}
                          />
                        </span>
                        <span className="glass-tile__label">
                          <span className="min-w-0 truncate">
                            <span className="hidden sm:inline">Shop </span>
                            {c.label}
                          </span>
                          <span className="glass-tile__arrow" aria-hidden="true">
                            <Arrow size={10} />
                          </span>
                        </span>
                        <span className="sr-only">{c.title || `Shop ${c.label}`}</span>
                      </CtaLink>
                    </li>
                  ))}
                </ul>
              </nav>
            )}

            {(primary || secondary) && (
              <div
                className="rise-in mt-6 flex flex-wrap items-center gap-2.5 lg:mt-8"
                style={{ "--delay": "1020ms" } as React.CSSProperties}
              >
                {primary && (
                  <CtaLink href={primary} className="btn btn--lg btn-dark flex-1 justify-between sm:flex-none">
                    {h.cta_primary.label}
                    <span className="btn__badge">
                      <Arrow />
                    </span>
                  </CtaLink>
                )}
                {secondary && (
                  <CtaLink
                    href={secondary}
                    className="btn btn--flat btn-outline-dark bg-white/40 backdrop-blur-sm"
                  >
                    {h.cta_secondary.label}
                  </CtaLink>
                )}
              </div>
            )}

            {usps.length > 0 && (
              <ul
                className={`hero-usps rise-in mt-6 pb-9 text-[10.5px] font-semibold uppercase tracking-[0.11em] text-[#3d3a36] lg:mt-7 lg:pb-0 ${dark ? "" : "lg:text-white/85"}`}
                style={{ "--delay": "1120ms" } as React.CSSProperties}
              >
                {usps.map((u, i) => (
                  <li key={`${u.text}-${i}`} className="flex items-center gap-1.5">
                    <UspIcon name={u.icon} size={13} className="flex-shrink-0" />
                    {fill(u.text, cfg)}
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}
