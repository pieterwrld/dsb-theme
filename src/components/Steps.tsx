const STEPS = [
  {
    icon: "cursor",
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
    title: "30 dagen retour",
    text: "Niet tevreden? Stuur het ongedragen retour binnen dertig dagen.",
  },
];

function StepIcon({ name }: { name: string }) {
  const p = {
    width: 17,
    height: 17,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 1.8,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
  };
  if (name === "cursor")
    return (
      <svg {...p}>
        <path d="M4 3l7.5 17.5 2.3-7.2 7.2-2.3L4 3z" />
      </svg>
    );
  if (name === "clock")
    return (
      <svg {...p}>
        <circle cx="12" cy="12" r="9" />
        <path d="M12 7v5l3 2" />
      </svg>
    );
  if (name === "truck")
    return (
      <svg {...p}>
        <path d="M1 4h13v12H1zM15 8h4.5L23 11v5h-8V8z" />
        <circle cx="5.5" cy="18.5" r="2.2" />
        <circle cx="18.5" cy="18.5" r="2.2" />
      </svg>
    );
  return (
    <svg {...p}>
      <path d="M1 4v6h6" />
      <path d="M3.5 15a9 9 0 102.1-9.4L1 10" />
    </svg>
  );
}

export function Steps() {
  return (
    <section className="bg-[var(--color-surface)] py-20 md:py-24">
      <div className="shell">
        <div className="reveal max-w-xl">
          <p className="eyebrow eyebrow-rule mb-4 text-[var(--color-accent)]">
            Service
          </p>
          <h2 className="display display-md text-[#0a0a0a]">
            Zo werkt het
          </h2>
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
              {/* Connector line */}
              {i < STEPS.length - 1 && (
                <span
                  aria-hidden
                  className="absolute left-[46px] top-[21px] hidden h-px w-[calc(100%-32px)] bg-[var(--color-surface-2)] lg:block"
                />
              )}

              <span className="relative z-10 grid h-11 w-11 place-items-center rounded-full bg-[#0a0a0a] text-[var(--color-accent-light)]">
                <StepIcon name={s.icon} />
              </span>

              <p className="mt-5 font-mono text-[11px] font-bold text-[var(--color-accent)]">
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
