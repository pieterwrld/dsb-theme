"use client";

import { fill } from "@/lib/config";
import { useStoreConfig } from "@/lib/config-context";
import { shipDay, type DeliveryView } from "./BuyStatus";
import { CarrierMark } from "./Marks";

/**
 * Real dates beat "een paar werkdagen": the customer can picture the parcel
 * arriving. The arithmetic lives in src/lib/commerce.ts (Amsterdam time, the
 * cutoff from the store settings, shipping and delivery days, Dutch public
 * holidays) and runs on the server, so the labels cannot drift against a
 * visitor's clock. Delivery is shown as an expected window, never as a
 * guaranteed date.
 *
 * A pre-order gets its own window and never the same-day line; a sold-out
 * size gets no timeline at all, because a date for something nobody can
 * order is the one kind of date that is always wrong.
 */
export function DeliveryTimeline({
  delivery,
  preorder = null,
}: {
  delivery: DeliveryView;
  /** Set when the chosen size is a pre-order: its window and lead time. */
  preorder?: { window: string; leadTime: string } | null;
}) {
  const cfg = useStoreConfig();
  const c = cfg.commerce;

  const steps = preorder
    ? [
        { label: "Besteld", date: "Vandaag", state: "done" as const },
        { label: "Verzonden", date: "Zodra binnen", state: "active" as const },
        { label: "Bezorgd", date: preorder.window, state: "todo" as const },
      ]
    : [
        { label: "Besteld", date: "Vandaag", state: "done" as const },
        { label: "Verzonden", date: delivery.shipLabel, state: "active" as const },
        { label: "Bezorgd", date: delivery.deliveryLabel, state: "todo" as const },
      ];

  const lead = preorder
    ? fill(cfg.copy.preorder_note, cfg, { lead_time: preorder.leadTime })
    : delivery.beforeCutoff && delivery.shipsToday
      ? `${fill(cfg.copy.ship_today, cfg)} ${fill(cfg.copy.delivery_window, cfg)}`
      : `${fill(cfg.copy.ship_later, cfg, { ship_day: shipDay(delivery.shipLabel) })} ${fill(cfg.copy.delivery_window, cfg)}`;

  return (
    <div className="rounded-[4px] border border-[var(--color-border-custom)]">
      <p className="px-4 pt-3.5 text-[13px] font-semibold">Wanneer ontvang ik mijn bestelling?</p>
      <p className="px-4 pt-1.5 text-[12px] text-muted">{lead}</p>

      <div className="px-4 pb-1 pt-4">
        <div className="relative">
          <div aria-hidden="true" className="absolute left-[12%] right-[12%] top-[7px] h-px bg-[var(--color-surface-2)]" />
          <div aria-hidden="true" className="absolute left-[12%] top-[7px] h-px bg-foreground" style={{ width: "38%" }} />

          <ol className="relative grid grid-cols-3">
            {steps.map((s) => (
              <li key={s.label} className="flex flex-col items-center text-center">
                <span
                  className={[
                    "flex h-[15px] w-[15px] items-center justify-center rounded-full",
                    s.state === "done"
                      ? "bg-foreground text-background"
                      : s.state === "active"
                        ? preorder
                          ? "bg-[var(--color-preorder)] text-white"
                          : "bg-[var(--color-accent)] text-white"
                        : "border border-[var(--color-surface-2)] bg-background",
                  ].join(" ")}
                >
                  {s.state === "done" && (
                    <svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="4" strokeLinecap="round" strokeLinejoin="round">
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                  )}
                  {s.state === "active" && <span className="h-[5px] w-[5px] rounded-full bg-white" />}
                </span>
                <span className="mt-2 text-[12px] font-semibold leading-tight">{s.label}</span>
                <span className="label-mono mt-0.5 text-[11px] leading-tight text-muted">
                  {s.state === "todo" ? <span className="sr-only">verwacht </span> : null}
                  {s.date}
                </span>
              </li>
            ))}
          </ol>
        </div>
      </div>

      <div className="flex items-start gap-2.5 border-t border-[var(--color-border-custom)] px-4 py-3">
        <CarrierMark carrier={c.carrier} className="mt-[1px] flex-shrink-0" height={18} />
        <p className="text-[12px] leading-relaxed text-muted">
          {c.free_shipping ? "Gratis verzonden" : "Verzonden"}
          {c.carrier ? ` met ${c.carrier}` : ""}. {cfg.copy.track_trace}
        </p>
      </div>
    </div>
  );
}
