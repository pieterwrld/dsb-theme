import Link from "next/link";
import { CUTOFF_LABEL } from "@/lib/commerce";

const FACTS = [
  {
    title: "Alleen echte voorraad",
    text: "Wat je op de site ziet, ligt hier. Geen backorders, geen wachtlijst.",
  },
  {
    title: `Voor ${CUTOFF_LABEL} verzonden`,
    text: "Besteld op een werkdag en het gaat dezelfde dag de deur uit.",
  },
  {
    title: "Een mens aan de lijn",
    /* "meestal binnen een paar minuten" was a response time nobody measured. */
    text: "WhatsApp ons over pasvorm, voorraad of je bestelling. Je krijgt antwoord van een mens.",
  },
];

/**
 * "Over ons", on the product page.
 *
 * It sits after the reviews and before the FAQ, which is where the question
 * actually arrives: someone has seen the shoe, seen that other people bought
 * one, and now wants to know who they would be buying from. Ink, not bordeaux
 * — reassurance never competes with the buy button for the accent.
 */
export function AboutStrip() {
  return (
    <section className="bg-[#0a0a0a] text-white">
      <div className="shell py-14 md:py-20">
        <div className="grid gap-10 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-16">
          <div className="reveal">
            <p className="eyebrow text-white/40">Over DripStoreBro</p>
            <h2 className="display display-md mt-3 text-white">
              Een kleine selectie,{" "}
              <span className="tone-em">goed gekozen</span>.
            </h2>
          </div>

          <div className="reveal" style={{ "--delay": "90ms" } as React.CSSProperties}>
            <p className="max-w-xl text-[14.5px] leading-relaxed text-white/60">
              DripStoreBro is een Nederlandse winkel voor sneakers en designer
              accessoires. We houden de selectie klein en de voorraad eerlijk:
              elk model op deze site ligt er ook echt, in de maten die je ziet
              staan. Twijfel je over pasvorm of wil je weten of een maat
              terugkomt? Je krijgt een mens aan de lijn, geen ticketnummer.
            </p>

            <dl className="mt-9 grid gap-px overflow-hidden rounded-[4px] bg-white/10 sm:grid-cols-3">
              {FACTS.map((f) => (
                <div key={f.title} className="bg-[#0a0a0a] px-4 py-4">
                  <dt className="text-[13px] font-semibold leading-tight">
                    {f.title}
                  </dt>
                  <dd className="mt-1.5 text-[12px] leading-snug text-white/50">
                    {f.text}
                  </dd>
                </div>
              ))}
            </dl>

            <div className="mt-8 flex flex-wrap items-center gap-3">
              <a
                href="https://wa.me/31685609553"
                target="_blank"
                rel="noopener noreferrer"
                className="btn btn--md btn-light"
              >
                Stuur ons een WhatsApp
                <span className="btn__badge">
                  <svg
                    width="13"
                    height="13"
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
                </span>
              </a>
              <Link
                href="/collectie/alle-producten"
                className="link-draw text-[13px] font-semibold text-white/60 hover:text-white"
              >
                Bekijk de hele collectie
              </Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
