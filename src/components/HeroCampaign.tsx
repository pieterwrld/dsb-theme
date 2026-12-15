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
 * Homepage → Hero: the two photographs and their focal points, the overlay,
 * both headline lines, the shimmer, the six brand tiles, both buttons and the
 * three promises.
 *
 * Every part of it sits on the photograph, at every width.
 *
 * Phone: the portrait photograph is shown whole, at its own proportions, and
 * the copy begins at 42% of its height — under the subject the photograph is
 * built around (the shop's sign), so nothing is printed over it. The tiles,
 * buttons and promises follow over the lower part of the photograph, which a
 * veil darkens into the hero's ground colour, so the last line or two that
 * run past the photograph's foot sit on the same colour it fades into.
 *
 * Tablet and desktop: the photograph fills the hero and keeps its subject in
 * the upper half; the copy and the tiles share a band along the foot, the
 * copy on the left, the tiles on the right. The landscape photograph from
 * 1024px and on a tablet held sideways, the portrait one on a tablet held
 * upright, so the subject is never cropped at the sides.
 *
 * The headline is sized from its own column (container query units) so each
 * sentence stays on one line: two lines on a phone, never four.
 */
export async function HeroCampaign() {
  const cfg = await getStoreConfig();
  const h = cfg.hero;
  const desktop = hasImage(h.image_desktop) ? h.image_desktop : null;
  const mobile = hasImage(h.image_mobile) ? h.image_mobile : desktop;
  const photo = mobile ?? desktop;
  /* "light" = light text on a dark photograph. */
  const light = h.tone === "light";
  const veil = Math.min(80, Math.max(0, Number(h.overlay) || 0)) / 100;
  /* The phone photograph's height per unit of width, from its own size. */
  const mobileRatio = mobile && mobile.width > 0 && mobile.height > 0 ? mobile.height / mobile.width : 16 / 9;

  /* Each sentence on one line: size the type from the longer sentence. An
     uppercase character in this face averages ~0.6em at this tracking; the
     constant leaves a few percent of air so a wide glyph never wraps it. */
  const longest = Math.max(h.headline_1?.length ?? 0, h.headline_2?.length ?? 0, 8);
  const headlineEm = Math.round((longest * 0.6 + 0.3) * 100) / 100;

  const cards = h.cards
    .filter((c) => c.enabled)
    .map((c) => ({ ...c, href: linkHref(c.link) }))
    .filter((c): c is typeof c & { href: string } => Boolean(c.href) && hasImage(c.image))
    .slice(0, 6);

  const primary = linkHref(h.cta_primary.link);
  const secondary = linkHref(h.cta_secondary.link);
  const usps = h.usps.filter((u) => u.text).slice(0, 3);

  return (
    <section
      className="hero-campaign"
      data-tone={light ? "light" : "dark"}
      data-photo={photo ? "" : undefined}
      style={
        {
          "--hero-from": h.highlight_from,
          "--hero-to": h.highlight_to,
          "--hero-glint": h.highlight_glint,
          "--pos-m": mobile ? `${mobile.focal_x}% ${mobile.focal_y}%` : undefined,
          "--pos-d": desktop ? `${desktop.focal_x}% ${desktop.focal_y}%` : undefined,
          "--m-ratio": mobileRatio.toFixed(4),
          "--veil": veil.toFixed(2),
          "--hl-em": headlineEm,
        } as React.CSSProperties
      }
      aria-labelledby="hero-title"
    >
      {/* ---------- Photograph ---------- */}
      {photo && (
        <div className="hero-media">
          <div className="hero-frame">
            <picture>
              {desktop && (
                <source
                  media="(min-width: 1024px), (min-width: 768px) and (orientation: landscape)"
                  srcSet={desktop.srcset || desktop.url}
                  sizes="100vw"
                  width={desktop.width || undefined}
                  height={desktop.height || undefined}
                />
              )}
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={photo.url}
                srcSet={photo.srcset || undefined}
                sizes="100vw"
                width={photo.width || undefined}
                height={photo.height || undefined}
                alt={(desktop ?? photo).alt}
                fetchPriority="high"
                decoding="async"
                className="hero-photo"
              />
            </picture>
            <div aria-hidden="true" className="hero-veil" />
          </div>
        </div>
      )}

      <div className="shell hero-inner">
        <div className="hero-grid">
          <div className="hero-copy">
            <h1 id="hero-title" className="hero-title display">
              <span className="line line-in" style={{ "--ld": "160ms" } as React.CSSProperties}>
                <span>{h.headline_1}</span>
              </span>
              {h.headline_2 && (
                <span className="line line-in" style={{ "--ld": "300ms" } as React.CSSProperties}>
                  <span>
                    <span className={`hero-shimmer ${h.shimmer ? "hero-shimmer--on" : ""}`}>{h.headline_2}</span>
                  </span>
                </span>
              )}
            </h1>

            {h.subheadline && (
              <p className="hero-sub rise-in" style={{ "--delay": "480ms" } as React.CSSProperties}>
                {h.subheadline}
              </p>
            )}
          </div>

          {cards.length > 0 && (
            <nav aria-label="Shop per merk" className="hero-shop">
              <ul className="hero-tiles">
                {cards.map((c, i) => (
                  <li key={`${c.href}-${i}`} className="rise-in min-w-0" style={{ "--delay": `${560 + i * 60}ms` } as React.CSSProperties}>
                    <CtaLink href={c.href} className="glass-tile">
                      <span className="glass-tile__media">
                        {/* eslint-disable-next-line @next/next/no-img-element */}
                        <img
                          src={c.image.url}
                          srcSet={(c.image as ConfigImage).srcset || undefined}
                          sizes="(max-width: 767px) 31vw, 9rem"
                          alt=""
                          loading={i < 3 ? "eager" : "lazy"}
                          decoding="async"
                          style={{ objectPosition: `${c.image.focal_x}% ${c.image.focal_y}%` }}
                        />
                      </span>
                      <span className="glass-tile__label">
                        <span className="min-w-0 truncate">{c.label}</span>
                        <span className="glass-tile__arrow" aria-hidden="true">
                          <Arrow size={9} />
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
            <div className="hero-actions rise-in" style={{ "--delay": "940ms" } as React.CSSProperties}>
              {primary && (
                <CtaLink href={primary} className={`btn btn--lg ${light ? "btn-light" : "btn-dark"} hero-actions__primary`}>
                  {h.cta_primary.label}
                  <span className="btn__badge">
                    <Arrow />
                  </span>
                </CtaLink>
              )}
              {secondary && (
                <CtaLink href={secondary} className="btn btn--flat hero-ghost">
                  {h.cta_secondary.label}
                </CtaLink>
              )}
            </div>
          )}

          {usps.length > 0 && (
            <ul className="hero-usps rise-in" style={{ "--delay": "1040ms" } as React.CSSProperties}>
              {usps.map((u, i) => (
                <li key={`${u.text}-${i}`}>
                  <UspIcon name={u.icon} size={13} className="flex-shrink-0" />
                  {fill(u.text, cfg)}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </section>
  );
}
