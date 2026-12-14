import { CUTOFF_LABEL, RETURN_DAYS } from "@/lib/commerce";

const USPS = [
  {
    icon: "clock",
    title: "Snelle levering",
    text: `Voor ${CUTOFF_LABEL} besteld, morgen in huis.`,
  },
  {
    icon: "truck",
    title: "Gratis verzending",
    text: "Zonder minimaal bestelbedrag.",
  },
  {
    icon: "return",
    title: `${RETURN_DAYS} dagen bedenktijd`,
    text: "Eenvoudig contact voor ruilen of retourneren.",
  },
  {
    icon: "shield",
    title: "Veilig betalen",
    /* Not "iDEAL, Klarna of creditcard": the shop's active gateways are not
       readable from here, and naming three was a guess. */
    text: "Met jouw vertrouwde betaalmethode.",
  },
] as const;

/**
 * "Jouw voordelen bij DSB" — the anxiety block. It sits directly under the
 * price because that is the moment doubt arrives. Ink and a hairline grid, no
 * colour wash: bordeaux stays reserved for sale and the primary action, so the
 * eye still lands on the button below rather than on reassurance.
 *
 * Four claims, each one the shop can actually keep. Nothing here is aspiration,
 * and no express tier is offered because none exists.
 */
export function TrustBlock() {
  return (
    <div className="border border-[var(--color-border-custom)] rounded-[4px] overflow-hidden">
      <div className="px-4 py-3 border-b border-[var(--color-border-custom)] bg-[var(--color-bg-off)]">
        <p className="eyebrow text-foreground">Jouw voordelen bij DSB</p>
      </div>
      <div className="grid grid-cols-2">
        {USPS.map((u, i) => (
          <div
            key={u.title}
            className={`flex items-start gap-2.5 px-4 py-3.5 ${
              i % 2 === 0 ? "border-r border-[var(--color-border-custom)]" : ""
            } ${i < 2 ? "border-b border-[var(--color-border-custom)]" : ""}`}
          >
            <Icon name={u.icon} />
            <div className="min-w-0">
              <p className="text-[13px] font-semibold leading-tight">
                {u.title}
              </p>
              <p className="text-[12px] text-muted leading-tight mt-0.5">
                {u.text}
              </p>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}

function Icon({ name }: { name: (typeof USPS)[number]["icon"] }) {
  const common = {
    width: 15,
    height: 15,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 1.8,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
    className: "flex-shrink-0 mt-[2px] text-[var(--color-success)]",
  };

  if (name === "shield")
    return (
      <svg {...common}>
        <path d="M12 3l7 3v5c0 4.4-3 8.3-7 10-4-1.7-7-5.6-7-10V6l7-3z" />
        <path d="M9 12l2 2 4-4" />
      </svg>
    );
  if (name === "truck")
    return (
      <svg {...common}>
        <path d="M3 7h10v9H3z" />
        <path d="M13 10h4l3 3v3h-7" />
        <circle cx="7" cy="18" r="1.6" />
        <circle cx="17" cy="18" r="1.6" />
      </svg>
    );
  if (name === "clock")
    return (
      <svg {...common}>
        <circle cx="12" cy="12" r="8.5" />
        <path d="M12 7.5V12l3 1.8" />
      </svg>
    );
  return (
    <svg {...common}>
      <path d="M3 10a7 7 0 0 1 12-4.9L19 9" />
      <path d="M19 4v5h-5" />
      <path d="M21 14a7 7 0 0 1-12 4.9L5 15" />
      <path d="M5 20v-5h5" />
    </svg>
  );
}
