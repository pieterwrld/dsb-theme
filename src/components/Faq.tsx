"use client";

import { useState } from "react";
import type { ReactNode } from "react";

const ITEMS: { q: string; a: ReactNode }[] = [
  {
    q: "Hoe snel heb ik mijn sneakers in huis?",
    a: (
      <>
        <p>
          <strong>Voor 17:30 besteld op een werkdag</strong> gaat je pakket
          dezelfde dag nog de deur uit.
        </p>
        <p className="mt-2">
          Daarna ligt het binnen 1 tot 2 werkdagen bij je thuis. Bestel je in
          het weekend, dan gaat het maandag mee.
        </p>
        <p className="mt-2">
          Zodra je pakket onderweg is krijg je een e-mail met je track &amp;
          trace-link.
        </p>
      </>
    ),
  },
  {
    q: "Wat kost de verzending?",
    a: (
      <p>
        Niets. Verzending is gratis op álle orders, zonder minimumbedrag en
        zonder een duurdere optie die je alsnog nodig hebt — er is één
        verzendsnelheid en die zit erbij.
      </p>
    ),
  },
  {
    q: "Welke maat moet ik kiezen?",
    a: (
      <p>
        Bij elk product vind je een maattabel met de voetlengte in centimeters.
        Twijfel je tussen twee maten? Neem de grotere. Bij sommige modellen staat
        vermeld dat ze een maat kleiner vallen — dat zie je duidelijk op de
        productpagina.
      </p>
    ),
  },
  {
    q: "Past het niet? Kan ik retourneren of ruilen?",
    a: (
      <p>
        Je hebt 14 dagen bedenktijd. Stuur de schoenen ongedragen en in de
        originele doos retour, dan ruilen we kosteloos om of storten we het
        bedrag terug. Even een WhatsApp vooraf en we zetten de andere maat
        alvast apart.
      </p>
    ),
  },
  {
    q: "Hoe volg ik mijn bestelling?",
    a: (
      <p>
        Je ontvangt automatisch een e-mail met track &amp; trace zodra je pakket
        is verzonden. Kom je er niet uit? Stuur ons een WhatsApp-bericht en we
        zoeken het direct voor je op.
      </p>
    ),
  },
  {
    q: "Hoe betaal ik en is dat veilig?",
    a: (
      <p>
        Je betaalt veilig via Mollie met iDEAL, creditcard, Bancontact of Apple
        Pay. Je gegevens worden versleuteld verstuurd en wij slaan geen
        betaalgegevens op.
      </p>
    ),
  },
  {
    q: "Zijn de producten op voorraad?",
    a: (
      <p>
        Alles wat je op de site ziet staat fysiek op voorraad. Is een maat
        uitverkocht, dan kun je die niet selecteren. Bij lage voorraad zie je dat
        direct op de productpagina.
      </p>
    ),
  },
];

export function Faq() {
  const [open, setOpen] = useState<number | null>(0);

  return (
    <section className="bg-white py-20 md:py-28">
      <div className="shell">
        <div className="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
          <div className="reveal-quiet">
            <p className="eyebrow eyebrow-rule mb-4 text-[var(--color-muted)]">
              FAQ
            </p>
            <h2 className="display display-lg text-[#0a0a0a]">
              Vragen?{" "}
              <span className="tone-em">
                Snel
                <br />
                geregeld.
              </span>
            </h2>
            <p className="mt-5 max-w-xs text-[14.5px] leading-relaxed text-[var(--color-muted)]">
              Alles over bezorging, maten, retouren en betalen. Staat je vraag er
              niet bij? Stuur ons een bericht — je krijgt binnen 24 uur antwoord.
            </p>

            <a
              href="https://wa.me/31685609553"
              className="btn btn--flat btn-outline-dark mt-8"
            >
              Contact opnemen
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
                  key={item.q}
                  className={`overflow-hidden rounded-[14px] border transition-colors duration-400 ${
                    isOpen
                      ? "border-[var(--color-accent)]/35 bg-[var(--color-accent-bg)]"
                      : "border-[var(--color-border-custom)] bg-white hover:border-[#0a0a0a]/20"
                  }`}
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
