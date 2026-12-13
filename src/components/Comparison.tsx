import Image from "next/image";

const ROWS = [
  { label: "Prijs", us: "Scherp geprijsd", them: "Vaak dubbel zo duur" },
  { label: "Verzending", us: "Altijd gratis, geen minimum", them: "Pas vanaf €100+" },
  { label: "Levertijd", us: "Voor 17:30 besteld, vandaag verzonden", them: "Onduidelijk" },
  { label: "Retourneren", us: "30 dagen", them: "14 dagen" },
  { label: "Maat", us: "Maattabel bij elk product", them: "Gokken" },
  { label: "Klantenservice", us: "WhatsApp, binnen 24 uur", them: "Wisselend" },
];

function Check() {
  return (
    <span className="grid h-[18px] w-[18px] shrink-0 place-items-center rounded-full bg-[var(--color-accent)] text-white">
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3.5">
        <path d="M20 6L9 17l-5-5" strokeLinecap="round" strokeLinejoin="round" />
      </svg>
    </span>
  );
}

function Dash() {
  return (
    <span className="grid h-[18px] w-[18px] shrink-0 place-items-center rounded-full border border-[var(--color-border-custom)] text-[var(--color-muted)]">
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3">
        <path d="M5 12h14" strokeLinecap="round" />
      </svg>
    </span>
  );
}

export function Comparison() {
  return (
    <section className="bg-white py-20 md:py-28">
      <div className="shell">
        <div className="grid gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
          <div className="reveal">
            <p className="eyebrow eyebrow-rule mb-4 text-[var(--color-accent)]">
              Waarom wij
            </p>
            <h2 className="display display-lg text-[#0a0a0a]">
              Waarom DripStoreBro{" "}
              <span className="tone-fade">en niet</span>{" "}
              <span className="tone-gold">de rest?</span>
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

          {/* Table */}
          <div
            className="reveal overflow-hidden rounded-[20px] border border-[var(--color-border-custom)]"
            style={{ "--reveal-delay": "140ms" } as React.CSSProperties}
          >
            {/* Header */}
            <div className="grid grid-cols-[1fr_1.35fr_1fr] items-center gap-2 border-b border-[var(--color-border-custom)] bg-[var(--color-bg-off)] px-4 py-4 md:px-6">
              <span />
              <div className="flex items-center justify-center gap-2 rounded-full bg-[#0a0a0a] px-3 py-2">
                <Image
                  src="/brand/logo-white.png"
                  alt="DripStoreBro"
                  width={136}
                  height={132}
                  className="h-6 w-auto"
                />
                <span className="hidden text-[10px] font-bold uppercase tracking-[0.14em] text-white sm:block">
                  DripStoreBro
                </span>
              </div>
              <span className="text-center text-[10px] font-semibold uppercase tracking-[0.18em] text-[var(--color-muted)]">
                Elders
              </span>
            </div>

            {ROWS.map((r, i) => (
              <div
                key={r.label}
                className={`grid grid-cols-[1fr_1.35fr_1fr] items-center gap-2 px-4 py-4 md:px-6 ${
                  i !== ROWS.length - 1
                    ? "border-b border-[var(--color-border-custom)]"
                    : ""
                }`}
              >
                <span className="text-[12px] font-medium text-[#0a0a0a] md:text-[13px]">
                  {r.label}
                </span>

                <div className="flex items-center justify-center gap-2 rounded-[10px] bg-[var(--color-accent-bg)] px-2.5 py-2.5 text-center">
                  <Check />
                  <span className="text-[11.5px] font-semibold leading-tight text-[#0a0a0a] md:text-[12.5px]">
                    {r.us}
                  </span>
                </div>

                <div className="flex items-center justify-center gap-2">
                  <Dash />
                  <span className="text-[11.5px] leading-tight text-[var(--color-muted)] md:text-[12.5px]">
                    {r.them}
                  </span>
                </div>
              </div>
            ))}
          </div>
        </div>

        <p className="reveal mt-6 text-center text-[11px] text-[var(--color-muted)] lg:text-right">
          Vergeleken met de meest gangbare voorwaarden van webshops in Nederland.
        </p>
      </div>
    </section>
  );
}
