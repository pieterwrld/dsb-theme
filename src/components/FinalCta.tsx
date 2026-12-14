import Link from "next/link";

const POINTS = ["Gratis verzending", "In één keer je juiste maat", "14 dagen bedenktijd"];

export function FinalCta() {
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
                Je volgende sneakers{" "}
                <span className="tone-em">wachten op je</span>
              </h2>

              <p className="mt-5 max-w-md text-[14.5px] leading-relaxed text-white/50">
                Kies je model, wij doen de rest. Bestellen in twee minuten, veilig
                betalen met iDEAL.
              </p>

              <ul className="mt-7 flex flex-wrap gap-x-6 gap-y-2.5">
                {POINTS.map((p) => (
                  <li
                    key={p}
                    className="flex items-center gap-2 text-[11.5px] font-medium uppercase tracking-[0.1em] text-white/55"
                  >
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3" className="text-white/70">
                      <path d="M20 6L9 17l-5-5" strokeLinecap="round" strokeLinejoin="round" />
                    </svg>
                    {p}
                  </li>
                ))}
              </ul>
            </div>

            <div className="flex shrink-0 flex-col gap-3 sm:flex-row lg:flex-col">
              <Link href="/collectie/men-shoes" className="btn btn--lg btn-light">
                Onze sneakers
                <span className="btn__badge">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                    <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </span>
              </Link>
              <Link
                href="/collectie/bestsellers"
                className="btn btn--flat btn-outline justify-center"
              >
                Bestsellers
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
