import Link from "next/link";
import { getStoreConfig, linkHref } from "@/lib/store-config";

export async function FinalCta() {
  const cfg = await getStoreConfig();
  const f = cfg.homepage.final_cta;
  const primary = linkHref(f.cta_primary.link);
  const secondary = linkHref(f.cta_secondary.link);
  return (
    <section className="bg-white pb-20 md:pb-28">
      <div className="shell">
        <div className="noise reveal-quiet @container relative overflow-hidden rounded-[24px] bg-[#0a0a0a] px-6 py-14 md:px-14 md:py-20">
          {/* Glow. Bordeaux, so the only warm light on the page comes from the
              one colour the brand owns. */}
          <div
            aria-hidden
            className="pointer-events-none absolute -right-[8%] -top-[40%] h-[30rem] w-[30rem] rounded-full opacity-40 blur-[110px]"
            style={{
              background:
                "radial-gradient(circle, var(--color-accent) 0%, var(--color-accent-deep) 45%, transparent 72%)",
            }}
          />
          {/* Watermark */}
          <span
            aria-hidden
            className="display pointer-events-none absolute -bottom-6 left-1/2 w-full -translate-x-1/2 select-none text-center text-[13cqw] leading-none text-white/[0.03]"
          >
            DRIPSTOREBRO
          </span>

          <div className="relative flex flex-col gap-10 lg:flex-row lg:items-end lg:justify-between">
            <div>
              <div className="mb-5 inline-flex items-center gap-2.5 rounded-full border border-white/15 px-3.5 py-1.5">
                <span className="pulse-dot h-1.5 w-1.5 rounded-full bg-[var(--color-success)]" />
                <span className="eyebrow text-white/70">
                  Klaar om te bestellen?
                </span>
              </div>

              <h2 className="display display-lg max-w-2xl text-white">
                {f.headline_1}{" "}
                <span className="tone-em">{f.headline_2}</span>
              </h2>

              {/* The USP list that used to sit here repeated the six reasons
                  two sections up, word for word. A closing CTA does not need
                  to re-argue the case. */}
              {f.text && (
                <p className="mt-5 max-w-md text-[14.5px] leading-relaxed text-white/50">{f.text}</p>
              )}
            </div>

            <div className="flex shrink-0 flex-col gap-3 sm:flex-row lg:flex-col">
              {primary && (
              <Link
                href={primary}
                className="btn btn--lg btn-light"
              >
                {f.cta_primary.label}
                <span className="btn__badge">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                    <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </span>
              </Link>
              )}
              {secondary && (
              <Link
                href={secondary}
                className="btn btn--flat btn-outline justify-center"
              >
                {f.cta_secondary.label}
              </Link>
              )}
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
