import { Marquee } from "./Marquee";
import { UspIcon } from "./UspIcon";
import { fill, getStoreConfig } from "@/lib/store-config";

/**
 * The ticker above the header. Its messages, their order and the speed are
 * edited in WordPress (DSB Store Manager → Navigatie → Aankondigingsbalk);
 * {cutoff}-style placeholders fill from the shop settings, so the bar can
 * never state a different cutoff than the product page.
 */
export async function AnnouncementBar() {
  const cfg = await getStoreConfig();
  const bar = cfg.announcement;
  const messages = bar.messages.map((m) => ({ ...m, text: fill(m.text, cfg) })).filter((m) => m.text.trim());
  if (!bar.enabled || messages.length === 0) return null;

  return (
    <div className="relative z-50 bg-[#0a0a0a] py-2.5">
      <Marquee duration={Math.max(8, Math.min(80, bar.speed))} gap="2rem" plain>
        {messages.map((m, i) => (
          <span
            key={`${m.text}-${i}`}
            className="flex items-center gap-2.5 text-[11px] font-medium uppercase tracking-[0.16em] text-white/85"
          >
            <span className="text-white/45">
              <UspIcon name={m.icon} size={13} />
            </span>
            {m.text}
            <span className="ml-8 text-white/25" aria-hidden>
              ✦
            </span>
          </span>
        ))}
      </Marquee>
    </div>
  );
}
