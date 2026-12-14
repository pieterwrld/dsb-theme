import Logo from "./Logo";

const ROWS = [
  { label: "Prijs", us: "Scherp geprijsd", them: "Vaak dubbel zo duur" },
  { label: "Verzending", us: "Altijd gratis, geen minimum", them: "Pas vanaf €100+" },
  { label: "Levertijd", us: "Voor 17:30 besteld, vandaag verzonden", them: "Onduidelijk" },
  { label: "Retourneren", us: "14 dagen, geregeld via WhatsApp", them: "Formulier en afwachten" },
  { label: "Maat", us: "Maattabel bij elk product", them: "Gokken" },
  { label: "Klantenservice", us: "WhatsApp, binnen 24 uur", them: "Wisselend" },
];

function Check() {
  return (
    <span className="mt-px grid h-[18px] w-[18px] shrink-0 place-items-center rounded-full bg-[#0a0a0a] text-white">
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3.5">
        <path d="M20 6L9 17l-5-5" strokeLinecap="round" strokeLinejoin="round" />
      </svg>
    </span>
  );
}

function Dash() {
  return (
    <span className="mt-px grid h-[18px] w-[18px] shrink-0 place-items-center rounded-full border border-[var(--color-border-custom)] text-[var(--color-muted)]">
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3">
        <path d="M5 12h14" strokeLinecap="round" />
      </svg>
    </span>
  );
}

/* Three columns need ~200px each to hold a phrase like "Voor 17:30 besteld,
   vandaag verzonden" on two lines. A phone has ~115px per column, which breaks
   the phrase mid-word. So below md the row stops being a table row and becomes
   a labelled pair, stacked: same data, same order, no clipping. */
const ROW_GRID =
  "px-4 py-4 md:grid md:grid-cols-[0.8fr_1.3fr_1fr] md:items-center md:gap-3 md:px-6";

export function Comparison() {
  return (
    <section className="bg-white py-20 md:py-28">
      <div className="shell">
        <div className="grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
          <div className="reveal-quiet">
            <p className="eyebrow eyebrow-rule mb-4 text-[var(--color-muted)]">
              Waarom wij
            </p>
            <h2 className="display display-lg text-[#0a0a0a]">
              Waarom DripStoreBro{" "}
              <span className="tone-fade">en niet</span>{" "}
              <span className="tone-em">de rest?</span>
            </h2>
            <p className="mt-5 max-w-sm text-[14.5px] leading-relaxed text-[var(--color-muted)]">
              We bouwden de shop die we zelf zochten: eerlijke prijzen, duidelijke
              maten en geen verrassingen na je bestelling.
            </p>

            <a
              href="https://wa.me/31685609553"
              className="btn btn--lg btn-dark mt-8"
            >
              Stel je vraag
              <span className="btn__badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                  <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </span>
            </a>
          </div>

          <div
            className="reveal-quiet overflow-hidden rounded-[20px] border border-[var(--color-border-custom)]"
            style={{ "--reveal-delay": "140ms" } as React.CSSProperties}
          >
            {/* Header. On a phone it is a single line — us on the left, them on
                the right — so the stacked rows below still have two sides. */}
            <div
              className={`flex items-center justify-between gap-3 border-b border-[var(--color-border-custom)] bg-[var(--color-bg-off)] ${ROW_GRID} py-3.5 md:py-4`}
            >
              <span className="hidden md:block" />
              <div className="flex items-center gap-2 rounded-full bg-[#0a0a0a] px-3 py-2 md:justify-center">
                <Logo tone="onDark" className="h-5 w-auto text-white md:h-6" />
                <span className="text-[10px] font-bold uppercase tracking-[0.14em] text-white">
                  DripStoreBro
                </span>
              </div>
              <span className="text-[10px] font-semibold uppercase tracking-[0.18em] text-[var(--color-muted)] md:text-center">
                Elders
              </span>
            </div>

            {ROWS.map((r, i) => (
              <div
                key={r.label}
                className={`${ROW_GRID} ${
                  i !== ROWS.length - 1
                    ? "border-b border-[var(--color-border-custom)]"
                    : ""
                }`}
              >
                <span className="mb-2.5 block text-[10px] font-semibold uppercase tracking-[0.14em] text-[var(--color-muted)] md:mb-0 md:text-[13px] md:font-medium md:normal-case md:tracking-normal md:text-[#0a0a0a]">
                  {r.label}
                </span>

                <div className="flex items-start gap-2 rounded-[10px] bg-[var(--color-surface)] px-3 py-2.5 md:justify-center md:text-center">
                  <Check />
                  <span className="text-[12.5px] font-semibold leading-snug text-[#0a0a0a]">
                    {r.us}
                  </span>
                </div>

                <div className="mt-2 flex items-start gap-2 px-3 md:mt-0 md:justify-center md:px-0 md:text-center">
                  <Dash />
                  <span className="text-[12.5px] leading-snug text-[var(--color-muted)]">
                    <span className="md:hidden">Elders: </span>
                    {r.them}
                  </span>
                </div>
              </div>
            ))}
          </div>
        </div>

        <p className="reveal-quiet mt-6 text-[11px] text-[var(--color-muted)] lg:text-right">
          Vergeleken met de meest gangbare voorwaarden van webshops in Nederland.
        </p>
      </div>
    </section>
  );
}
