import { CUSTOMERS_SERVED, CUTOFF_LABEL, WHATSAPP_URL } from "@/lib/commerce";

/**
 * The comparison table, rebuilt.
 *
 * An earlier version of this section claimed other shops are "vaak dubbel zo
 * duur", have "onduidelijke" levertijden and "wisselende" service. None of
 * that was measured, so it was replaced by a plain list of what this shop
 * offers. The owner wants the table back, and he is right that it reads
 * better — so this version keeps the format and fixes the claims instead:
 *
 *   · the DSB column is the six USPs he approved, verbatim in substance,
 *     with the cutoff coming from commerce.ts rather than typed in;
 *   · the other column is hedged ("vaak", "meestal") and compares against
 *     conditions common in webshops, not against a named competitor — the
 *     footnote says so in as many words.
 *
 * If a row cannot be hedged honestly, it does not belong in the table.
 */
const ROWS = [
  {
    label: "Prijs",
    us: "De populairste modellen, scherp geprijsd",
    them: "Vaak de volle adviesprijs",
  },
  {
    label: "Levering",
    us: `Voor ${CUTOFF_LABEL} besteld, morgen in huis`,
    them: "Meestal een paar werkdagen wachten",
  },
  {
    label: "Verzendkosten",
    us: "Altijd gratis, geen minimum",
    them: "Vaak pas gratis vanaf een bedrag",
  },
  {
    label: "Voorraad",
    us: "Direct uit voorraad, geen wachttijd",
    them: "Regelmatig pre-order of nabestellen",
  },
  {
    label: "Collectie",
    us: "Zorgvuldig geselecteerd, geen ruis",
    them: "Eindeloos scrollen door hetzelfde",
  },
  {
    label: "Service",
    us: "Persoonlijk, direct via WhatsApp",
    them: "Contactformulier en afwachten",
  },
] as const;

function Check() {
  return (
    <span className="mt-px grid h-[18px] w-[18px] shrink-0 place-items-center rounded-full bg-[#0a0a0a] text-white">
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3.5" aria-hidden>
        <path d="M20 6L9 17l-5-5" strokeLinecap="round" strokeLinejoin="round" />
      </svg>
    </span>
  );
}

function Dash() {
  return (
    <span className="mt-px grid h-[18px] w-[18px] shrink-0 place-items-center rounded-full border border-[var(--color-border-custom)] text-[var(--color-muted)]">
      <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3" aria-hidden>
        <path d="M5 12h14" strokeLinecap="round" />
      </svg>
    </span>
  );
}

/* Three columns need ~200px each to hold a phrase like "Voor 17:00 besteld,
   morgen in huis" on two lines. A phone has ~115px per column, which breaks
   the phrase mid-word. So below md the row stops being a table row and
   becomes a labelled pair, stacked: same data, same order, no clipping. */
const ROW_GRID =
  "px-4 py-4 md:grid md:grid-cols-[0.72fr_1.28fr_1fr] md:items-center md:gap-3 md:px-6";

export function Comparison() {
  return (
    <section className="bg-white py-20 md:py-28">
      <div className="shell">
        <div className="grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
          <div className="reveal-quiet">
            <h2 className="display display-lg text-[#0a0a0a]">
              Daarom shop je bij <span className="tone-em">DSB</span>
            </h2>
            <p className="mt-5 max-w-sm text-[14.5px] leading-relaxed text-[var(--color-muted)]">
              De items die je zoekt, scherpe prijzen en service waarop je kunt
              rekenen.
            </p>

            <p className="mt-6 flex items-center gap-2.5 text-[12.5px] font-semibold text-[#0a0a0a]">
              <span className="grid h-7 w-7 place-items-center rounded-full bg-[var(--color-accent)]/10 text-[var(--color-accent)]">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
                  <path d="M16 20v-1.6a3.2 3.2 0 0 0-3.2-3.2H6.2A3.2 3.2 0 0 0 3 18.4V20" />
                  <circle cx="9.5" cy="7.6" r="3.4" />
                  <path d="M21 20v-1.6a3.2 3.2 0 0 0-2.4-3.1M15.4 4.4a3.2 3.2 0 0 1 0 6.2" />
                </svg>
              </span>
              {CUSTOMERS_SERVED}
            </p>

            <a
              href={WHATSAPP_URL}
              target="_blank"
              rel="noopener noreferrer"
              className="btn btn--lg btn-dark mt-7"
            >
              Stel je vraag
              <span className="btn__badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden>
                  <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </span>
            </a>
          </div>

          <div className="reveal-quiet" style={{ "--reveal-delay": "140ms" } as React.CSSProperties}>
            <div className="overflow-hidden rounded-[20px] border border-[var(--color-border-custom)]">
              {/* Header. On a phone it is a legend for the ✓ / – markers used
                  in the stacked rows below, so both sides stay readable. */}
              <div
                className={`border-b border-[var(--color-border-custom)] bg-[var(--color-bg-off)] ${ROW_GRID} py-3.5 md:py-4`}
              >
                <span className="hidden md:block" />
                <span className="flex items-center gap-2 text-[12px] font-bold tracking-[0.04em] text-[#0a0a0a] md:text-[12.5px]">
                  <Check />
                  DripStoreBro
                </span>
                <span className="mt-2 flex items-center gap-2 text-[12px] font-semibold tracking-[0.04em] text-[var(--color-muted)] md:mt-0 md:text-[12.5px]">
                  <Dash />
                  Vaak elders
                </span>
              </div>

              {ROWS.map((row, i) => (
                <div
                  key={row.label}
                  className={`${ROW_GRID} ${
                    i < ROWS.length - 1
                      ? "border-b border-[var(--color-border-custom)]"
                      : ""
                  } transition-colors duration-300 hover:bg-[var(--color-bg-off)]/60`}
                >
                  <span className="eyebrow mb-2 block text-[var(--color-muted)] md:mb-0 md:text-[11px]">
                    {row.label}
                  </span>

                  <span className="flex items-start gap-2.5 text-[13px] font-semibold leading-snug text-[#0a0a0a] md:text-[13.5px]">
                    <span className="md:hidden">
                      <Check />
                    </span>
                    {row.us}
                  </span>

                  <span className="mt-1.5 flex items-start gap-2.5 text-[12.5px] leading-snug text-[var(--color-muted)] md:mt-0 md:text-[13px]">
                    <span className="md:hidden">
                      <Dash />
                    </span>
                    {row.them}
                  </span>
                </div>
              ))}
            </div>

            <p className="mt-3.5 px-1 text-[11.5px] leading-relaxed text-[var(--color-muted)]">
              Vergeleken met voorwaarden die je vaak bij webshops tegenkomt.
              Geen uitspraak over een specifieke winkel.
            </p>
          </div>
        </div>
      </div>
    </section>
  );
}
