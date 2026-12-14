const STEPS = [
  {
    icon: "shoe",
    title: "Kies je model",
    text: "Alles op de site is op voorraad. Getoonde maten zijn direct leverbaar.",
  },
  {
    icon: "clock",
    title: "Bestel voor 17:30",
    text: "Op werkdagen gaat je bestelling dezelfde dag nog de deur uit.",
  },
  {
    icon: "truck",
    title: "Gratis bezorgd",
    text: "Je ontvangt een track & trace zodra het pakket onderweg is.",
  },
  {
    icon: "return",
    title: "14 dagen bedenktijd",
    text: "Niet tevreden? Stuur het ongedragen retour binnen dertig dagen.",
  },
];

function StepIcon({ name }: { name: string }) {
  const p = {
    width: 20,
    height: 20,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 1.6,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
  };

  /* A sneaker, not a cursor: this step is "pick your pair", and the shop
     sells exactly one kind of thing. Closed upper, midsole line, two laces —
     the least detail that still reads as a shoe at 20px. */
  if (name === "shoe")
    return (
      <svg {...p} aria-hidden>
        <path d="M2.6 17.3V12c0-.56.42-1.03.98-1.1l2.44-.3 3.06-3.2c.5-.52 1.34-.47 1.77.1l1.84 2.44c.43.56 1.05.93 1.74 1.04l4.1.65a2.7 2.7 0 0 1 2.27 2.67v2.0a1.6 1.6 0 0 1-1.6 1.6H4.2a1.6 1.6 0 0 1-1.6-1.6z" />
        <path d="M7.2 11.1l1.9 2.2" />
        <path d="M10.1 8.1l2 2.3" />
        <path d="M2.9 15.2h18.9" />
      </svg>
    );
  if (name === "clock")
    return (
      <svg {...p} aria-hidden>
        <circle cx="12" cy="12" r="8.6" />
        <path d="M12 6.8V12l3.3 2.1" />
      </svg>
    );
  if (name === "truck")
    return (
      <svg {...p} aria-hidden>
        <path d="M1.8 5.2h11.6v10.4H1.8z" />
        <path d="M13.4 8.8h4.4L22 11.6v4h-8.6z" />
        <circle cx="6.2" cy="18.3" r="2.1" />
        <circle cx="17.6" cy="18.3" r="2.1" />
      </svg>
    );
  return (
    <svg {...p} aria-hidden>
      <path d="M1.8 4.4v5.6h5.6" />
      <path d="M4 15.2a8.6 8.6 0 103-9.4L1.8 10" />
    </svg>
  );
}

export function Steps() {
  return (
    <section className="bg-[var(--color-surface)] py-20 md:py-24">
      <div className="shell">
        <div className="reveal-quiet max-w-xl">
          <p className="eyebrow eyebrow-rule mb-4 text-[var(--color-muted)]">
            Service
          </p>
          <h2 className="display display-md text-[#0a0a0a]">Zo werkt het</h2>
          <p className="mt-4 text-[14.5px] leading-relaxed text-[var(--color-muted)]">
            Van bestellen tot bezorging. Duidelijk geregeld, zonder verrassingen.
          </p>
        </div>

        <div className="mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
          {STEPS.map((s, i) => (
            <div
              key={s.title}
              className="reveal relative"
              style={{ "--reveal-delay": `${i * 110}ms` } as React.CSSProperties}
            >
              {/* Runs from the badge's centre line to the next column. */}
              {i < STEPS.length - 1 && (
                <span
                  aria-hidden
                  className="absolute left-[3.25rem] top-[1.5rem] hidden h-px w-[calc(100%-2.5rem)] bg-[var(--color-surface-2)] lg:block"
                />
              )}

              <span className="relative z-10 grid h-12 w-12 place-items-center rounded-full bg-[var(--color-accent)] text-white">
                <StepIcon name={s.icon} />
              </span>

              <p className="num mt-5 text-[11px] font-bold text-[var(--color-muted-dark)]">
                {String(i + 1).padStart(2, "0")}
              </p>
              <h3 className="mt-1.5 text-[15px] font-bold uppercase tracking-[-0.01em] text-[#0a0a0a]">
                {s.title}
              </h3>
              <p className="mt-2 max-w-[17rem] text-[13px] leading-relaxed text-[var(--color-muted)]">
                {s.text}
              </p>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
