import { Marquee } from "./Marquee";

const DEFAULT_ITEMS = [
  "Gratis verzending",
  "14 dagen bedenktijd",
  "Voor 17:30 besteld, vandaag verzonden",
  "Veilig betalen met iDEAL",
  "In één keer je juiste maat",
];

interface AccentBandProps {
  items?: string[];
  duration?: number;
}

/**
 * Ink band. Deliberately NOT bordeaux — the accent owns one region only
 * (the brand band under the hero), so a second saturated strip here
 * would spend the colour twice and weaken both.
 */
export function AccentBand({
  items = DEFAULT_ITEMS,
  duration = 34,
}: AccentBandProps) {
  return (
    <div className="relative overflow-hidden bg-[#0a0a0a] py-5 md:py-6">
      <Marquee duration={duration} gap="2.5rem" plain>
        {items.map((t, i) => (
          <span key={`${t}-${i}`} className="flex shrink-0 items-center gap-10">
            <span className="display whitespace-nowrap text-[clamp(1.15rem,2.6vw,1.9rem)] text-white">
              {t}
            </span>
            <span className="text-[13px] text-white/25">✦</span>
          </span>
        ))}
      </Marquee>
    </div>
  );
}
