"use client";

import { useEffect, useState } from "react";
import type { ReactNode } from "react";
import { PAGES, RETURN_DAYS } from "@/lib/commerce";

/**
 * One FAQ for the whole site. The homepage and every product page render this
 * same component, so an answer is written once and cannot drift between pages.
 *
 * Each item carries a stable `id`: the footer links to /#faq-<id>, and the
 * matching question opens itself on arrival. Add items at the end — the
 * numbering is positional but the anchors are not.
 */
const ITEMS: { id: string; q: string; a: ReactNode }[] = [
  {
    id: "levering",
    q: "Hoe snel ontvang ik mijn bestelling?",
    a: (
      <p>
        Bestel je op werkdagen vóór 17:00? Dan ontvang je jouw direct leverbare
        bestelling de volgende werkdag. Zodra je pakket onderweg is, ontvang je
        een track &amp; trace per e-mail.
      </p>
    ),
  },
  {
    id: "verzendkosten",
    q: "Wat zijn de verzendkosten?",
    a: (
      <p>
        Verzending is altijd gratis, ongeacht het bedrag van je bestelling.
      </p>
    ),
  },
  {
    id: "maat",
    q: "Welke maat moet ik kiezen?",
    a: (
      <p>
        Bij onze producten vind je een maattabel. Twijfel je over de juiste
        maat? Neem contact met ons op via WhatsApp. We helpen je graag.
      </p>
    ),
  },
  {
    id: "ruilen",
    q: "Kan ik mijn bestelling ruilen of retourneren?",
    a: (
      <p>
        Je hebt na ontvangst {RETURN_DAYS} dagen bedenktijd. Neem contact op met
        onze klantenservice wanneer je een product wilt ruilen of retourneren.
        Bekijk{" "}
        <a
          href={PAGES.returns}
          className="font-semibold text-[var(--color-accent)] underline underline-offset-2"
        >
          ons retourbeleid
        </a>{" "}
        voor de voorwaarden en verdere informatie.
      </p>
    ),
  },
  {
    id: "volgen",
    q: "Hoe kan ik mijn bestelling volgen?",
    a: (
      <p>
        Zodra je bestelling is verzonden, ontvang je per e-mail een track &amp;
        trace-link waarmee je jouw pakket kunt volgen.
      </p>
    ),
  },
  {
    id: "betalen",
    /* No payment brands are named here on purpose: the demo reads products
       from the Store API but not the checkout's active gateways, so listing
       iDEAL or Apple Pay would be a claim this site cannot verify. */
    q: "Welke betaalmethoden kan ik gebruiken?",
    a: (
      <p>
        Je betaalt eenvoudig en veilig via de beschikbare betaalmethoden bij het
        afrekenen.
      </p>
    ),
  },
  {
    id: "voorraad",
    q: "Zijn de producten direct leverbaar?",
    a: (
      <p>
        De beschikbare maten en voorraadstatus worden weergegeven op de
        productpagina. Producten die op voorraad zijn, kunnen direct worden
        besteld.
      </p>
    ),
  },
  {
    id: "contact",
    q: "Hoe kan ik contact opnemen?",
    a: (
      <p>
        Je kunt ons bereiken via WhatsApp of e-mail. Onze klantenservice helpt
        je graag verder.
      </p>
    ),
  },
];

export function Faq() {
  const [open, setOpen] = useState<number | null>(0);

  /* A link from the footer lands on #faq-<id>; open that answer rather than
     leaving the visitor staring at a closed row. */
  useEffect(() => {
    const sync = () => {
      const id = window.location.hash.replace(/^#faq-/, "");
      if (!id || id.startsWith("#")) return;
      const i = ITEMS.findIndex((item) => item.id === id);
      if (i === -1) return;
      setOpen(i);
      requestAnimationFrame(() =>
        document
          .getElementById(`faq-${id}`)
          ?.scrollIntoView({ block: "center", behavior: "smooth" })
      );
    };
    sync();
    window.addEventListener("hashchange", sync);
    return () => window.removeEventListener("hashchange", sync);
  }, []);

  return (
    <section id="faq" className="scroll-mt-24 bg-white py-20 md:py-28">
      <div className="shell">
        <div className="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
          <div className="reveal-quiet">
            <h2 className="display display-lg text-[#0a0a0a]">
              Veelgestelde{" "}
              <span className="tone-em">
                <br className="hidden lg:block" />
                vragen
              </span>
            </h2>
            <p className="mt-5 max-w-xs text-[14.5px] leading-relaxed text-[var(--color-muted)]">
              Alles wat je wilt weten over bestellen, bezorgen en retourneren.
            </p>

            <a href={PAGES.contact} className="btn btn--flat btn-outline-dark mt-8">
              Neem contact op
            </a>
          </div>

          <div
            className="reveal-quiet space-y-2.5"
            style={{ "--reveal-delay": "120ms" } as React.CSSProperties}
          >
            {ITEMS.map((item, i) => {
              const isOpen = open === i;
              return (
                <div
                  key={item.id}
                  id={`faq-${item.id}`}
                  className={`overflow-hidden rounded-[14px] border transition-colors duration-400 ${
                    isOpen
                      ? "border-[var(--color-accent)]/35 bg-[var(--color-accent-bg)]"
                      : "border-[var(--color-border-custom)] bg-white hover:border-[#0a0a0a]/20"
                  }`}
                  style={{ scrollMarginTop: "6rem" }}
                >
                  <button
                    onClick={() => setOpen(isOpen ? null : i)}
                    aria-expanded={isOpen}
                    className="flex w-full items-center gap-4 px-5 py-4 text-left md:px-6"
                  >
                    <span className="font-mono text-[11px] font-bold text-[var(--color-muted)]">
                      {String(i + 1).padStart(2, "0")}
                    </span>
                    <span
                      className={`flex-1 text-[13.5px] font-semibold leading-snug transition-colors md:text-[14.5px] ${
                        isOpen ? "text-[var(--color-accent)]" : "text-[#0a0a0a]"
                      }`}
                    >
                      {item.q}
                    </span>
                    <span
                      className={`grid h-7 w-7 shrink-0 place-items-center rounded-full transition-all duration-400 ${
                        isOpen
                          ? "rotate-45 bg-[var(--color-accent)] text-white"
                          : "border border-[var(--color-border-custom)] text-[#0a0a0a]"
                      }`}
                    >
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                        <path d="M12 5v14M5 12h14" strokeLinecap="round" />
                      </svg>
                    </span>
                  </button>

                  <div className="acc-panel" data-open={isOpen}>
                    <div>
                      <div className="px-5 pb-5 pl-[3.1rem] text-[13px] leading-relaxed text-[#3a3a3a] md:px-6 md:pl-[3.6rem]">
                        {item.a}
                      </div>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </div>
    </section>
  );
}
