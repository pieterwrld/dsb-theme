import { Marquee } from "./Marquee";

const DEFAULT_ITEMS = [
  "Gratis verzending",
  "30 dagen retour",
  "Voor 17:30 besteld, vandaag verzonden",
  "Veilig betalen met iDEAL",
  "In één keer je juiste maat",
];

interface AccentBandProps {
  items?: string[];
  variant?: "gold" | "dark";
  duration?: number;
}

export function AccentBand({
  items = DEFAULT_ITEMS,
  variant = "gold",
  duration = 38,
}: AccentBandProps) {
  const gold = variant === "gold";

  return (
    <div
      className={`relative overflow-hidden py-5 md:py-6 ${
        gold ? "gold-accent" : "bg-[#0a0a0a]"
      }`}
    >
      <Marquee duration={duration} gap="2.5rem" plain>
        {items.map((t, i) => (
          <span key={`${t}-${i}`} className="flex shrink-0 items-center gap-10">
            <span
              className={`display whitespace-nowrap text-[clamp(1.15rem,2.6vw,1.9rem)] ${
                gold ? "text-[#0a0a0a]" : "text-white"
              }`}
            >
              {t}
            </span>
            <span
              className={`text-[13px] ${
                gold ? "text-[#0a0a0a]/45" : "text-[var(--color-accent-light)]/60"
              }`}
            >
              ✦
            </span>
          </span>
        ))}
      </Marquee>
    </div>
  );
}
