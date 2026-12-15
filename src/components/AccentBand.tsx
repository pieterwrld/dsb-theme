import { Marquee } from "./Marquee";
import { fill, getStoreConfig } from "@/lib/store-config";

interface AccentBandProps {
  items?: string[];
  duration?: number;
}

/**
 * Ink band. Deliberately NOT bordeaux — the accent owns one region only
 * (the brand band under the hero), so a second saturated strip here
 * would spend the colour twice and weaken both.
 */
export async function AccentBand({ items, duration = 34 }: AccentBandProps) {
  const cfg = await getStoreConfig();
  /* The same promises as the announcement bar, from the same settings. */
  const list = items ?? cfg.announcement.messages.map((m) => fill(m.text, cfg)).filter(Boolean);
  if (list.length === 0) return null;
  return (
    <div className="relative overflow-hidden bg-[#0a0a0a] py-5 md:py-6">
      <Marquee duration={duration} gap="2.5rem" plain>
        {list.map((t, i) => (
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
