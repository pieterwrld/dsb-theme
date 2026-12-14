import { WHATSAPP_URL } from "@/lib/commerce";

/**
 * Six reasons to buy here.
 *
 * This section used to be a comparison table: our column against "Elders",
 * claiming other shops are "vaak dubbel zo duur", have "onduidelijke"
 * delivery and "wisselende" service. None of that was measured, and a table
 * cannot be honest without it, so the comparison is gone and what is left is
 * the half that was always true — what this shop actually offers. The frame,
 * the hairline grid and the ink/surface palette are the table's.
 */
const USPS = [
  {
    icon: "tag",
    title: "Scherpe prijzen",
    text: "De populairste modellen voor aantrekkelijke prijzen.",
  },
  {
    icon: "clock",
    title: "Morgen in huis",
    text: "Op werkdagen vóór 17:00 besteld, de volgende werkdag in huis.",
  },
  {
    icon: "truck",
    title: "Altijd gratis verzending",
    text: "Geen extra verzendkosten en geen minimaal bestelbedrag.",
  },
  {
    icon: "box",
    title: "Direct uit voorraad",
    text: "Geen onnodig lange wachttijden voor producten die op voorraad zijn.",
  },
  {
    icon: "star",
    title: "Zorgvuldig geselecteerde collectie",
    text: "Van populaire releases tot tijdloze modellen die je outfit compleet maken.",
  },
  {
    icon: "chat",
    title: "Persoonlijke service",
    text: "Een vraag over je bestelling of een product? Neem eenvoudig contact met ons op via WhatsApp.",
  },
] as const;

function Icon({ name }: { name: (typeof USPS)[number]["icon"] }) {
  const p = {
    width: 18,
    height: 18,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 1.6,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
    "aria-hidden": true,
  };
  if (name === "tag")
    return (
      <svg {...p}>
        <path d="M20.5 13.3L13.3 20.5a2 2 0 0 1-2.8 0L3.5 13.5V3.5h10l7 7a2 2 0 0 1 0 2.8z" />
        <circle cx="8" cy="8" r="1.4" />
      </svg>
    );
  if (name === "clock")
    return (
      <svg {...p}>
        <circle cx="12" cy="12" r="8.6" />
        <path d="M12 6.8V12l3.3 2.1" />
      </svg>
    );
  if (name === "truck")
    return (
      <svg {...p}>
        <path d="M1.8 5.2h11.6v10.4H1.8z" />
        <path d="M13.4 8.8h4.4L22 11.6v4h-8.6z" />
        <circle cx="6.2" cy="18.3" r="2.1" />
        <circle cx="17.6" cy="18.3" r="2.1" />
      </svg>
    );
  if (name === "box")
    return (
      <svg {...p}>
        <path d="M3.4 7.4L12 3l8.6 4.4v9.2L12 21l-8.6-4.4z" />
        <path d="M3.4 7.4L12 11.9l8.6-4.5M12 11.9V21" />
      </svg>
    );
  if (name === "star")
    return (
      <svg {...p}>
        <path d="M12 3l2.6 5.6 6.1.8-4.5 4.2 1.2 6-5.4-3-5.4 3 1.2-6L3.3 9.4l6.1-.8L12 3z" />
      </svg>
    );
  return (
    <svg {...p}>
      <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-4-1L3 21l2.1-5a8.4 8.4 0 0 1-1-4 8.5 8.5 0 0 1 8.4-8.5h.5a8.5 8.5 0 0 1 8 8z" />
    </svg>
  );
}

export function WhyDsb() {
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

            <a
              href={WHATSAPP_URL}
              target="_blank"
              rel="noopener noreferrer"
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
            className="reveal-quiet grid gap-px overflow-hidden rounded-[20px] border border-[var(--color-border-custom)] bg-[var(--color-border-custom)] sm:grid-cols-2"
            style={{ "--reveal-delay": "140ms" } as React.CSSProperties}
          >
            {USPS.map((u) => (
              <div
                key={u.title}
                className="flex gap-3.5 bg-white px-5 py-6 transition-colors duration-300 hover:bg-[var(--color-bg-off)]"
              >
                <span className="mt-px grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[var(--color-surface)] text-[#0a0a0a]">
                  <Icon name={u.icon} />
                </span>
                <div className="min-w-0">
                  <h3 className="text-[13.5px] font-bold leading-snug text-[#0a0a0a]">
                    {u.title}
                  </h3>
                  <p className="mt-1.5 text-[12.5px] leading-relaxed text-[var(--color-muted)]">
                    {u.text}
                  </p>
                </div>
              </div>
            ))}
          </div>
        </div>
      </div>
    </section>
  );
}
