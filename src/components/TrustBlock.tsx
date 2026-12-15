"use client";

import { fill } from "@/lib/config";
import { useStoreConfig } from "@/lib/config-context";
import { UspIcon } from "./UspIcon";

/**
 * "Jouw voordelen bij DSB" — under the button, where the owner wants it: the
 * decision is made above, this answers the last doubt before checkout. Four
 * claims from the store settings, each one the shop can keep. A pre-order
 * swaps the same-day pair for its own lead time, so the block never promises
 * a speed the chosen size cannot have.
 *
 * Ink and a hairline grid, no colour wash: bordeaux stays with sale and the
 * primary action.
 */
export function TrustBlock({ preorderLead = null }: { preorderLead?: string | null }) {
  const cfg = useStoreConfig();
  const items = preorderLead ? cfg.product.benefits_preorder : cfg.product.benefits_stock;
  const extra = preorderLead ? { lead_time: preorderLead } : undefined;

  return (
    <div className="overflow-hidden rounded-[4px] border border-[var(--color-border-custom)]">
      <div className="border-b border-[var(--color-border-custom)] bg-[var(--color-bg-off)] px-4 py-3">
        <p className="eyebrow text-foreground">{cfg.product.benefits_title}</p>
      </div>
      <ul className="grid grid-cols-2">
        {items.slice(0, 4).map((u, i) => (
          <li
            key={`${u.icon}-${i}`}
            className={`flex items-start gap-2.5 px-4 py-3.5 ${
              i % 2 === 0 ? "border-r border-[var(--color-border-custom)]" : ""
            } ${i < 2 ? "border-b border-[var(--color-border-custom)]" : ""}`}
          >
            <UspIcon name={u.icon} size={15} className="mt-[2px] flex-shrink-0 text-[var(--color-success)]" />
            <div className="min-w-0">
              <p className="text-[13px] font-semibold leading-tight">{fill(u.title, cfg, extra)}</p>
              <p className="mt-0.5 text-[12px] leading-tight text-muted">{fill(u.text, cfg, extra)}</p>
            </div>
          </li>
        ))}
      </ul>
    </div>
  );
}
