"use client";

import { fill } from "@/lib/config";
import { useStoreConfig } from "@/lib/config-context";
import type { SizeOption } from "@/lib/woocommerce";

export interface DeliveryView {
  /** A shipping day, and the cutoff has not passed. */
  beforeCutoff: boolean;
  /** The parcel leaves today. */
  shipsToday: boolean;
  /** "Vandaag" | "Morgen" | "ma 21 dec" */
  shipLabel: string;
  /** "wo 17 – do 18 dec" — an expected window, never a promise. */
  deliveryLabel: string;
}

/** "Morgen" -> "morgen", "ma 21 dec" -> "op ma 21 dec". */
export function shipDay(label: string): string {
  const lower = label.toLowerCase();
  return lower === "morgen" || lower === "vandaag" ? lower : `op ${label}`;
}

/**
 * Stock status and the shipping promise that goes with it, right above the
 * button. Every line is read off real data: the size's own status from the
 * shop, the dates from the delivery engine, the wording from the store
 * settings. A pre-order never gets the same-day promise, and a sold-out size
 * gets no date at all.
 */
export function BuyStatus({
  sizes,
  selected,
  delivery,
  leadTime,
  askHref,
}: {
  sizes: SizeOption[];
  selected: SizeOption | null;
  delivery: DeliveryView;
  /** "7–10 werkdagen", when the selected size is a pre-order. */
  leadTime: string | null;
  askHref: string;
}) {
  const cfg = useStoreConfig();
  const anyStock = sizes.some((s) => s.status === "in_stock") || sizes.length === 0;
  const anyPreorder = sizes.some((s) => s.status === "preorder");
  const state = selected
    ? selected.status
    : anyStock
      ? "in_stock"
      : anyPreorder
        ? "preorder"
        : "sold_out";

  const low =
    state === "in_stock" && selected && selected.stock !== null && selected.stock <= 2
      ? fill(cfg.copy.low_stock, cfg, { stock: String(selected.stock), size: selected.name })
      : null;

  const ship =
    delivery.beforeCutoff && delivery.shipsToday
      ? fill(cfg.copy.ship_today, cfg)
      : fill(cfg.copy.ship_later, cfg, { ship_day: shipDay(delivery.shipLabel) });

  const tone =
    state === "in_stock"
      ? low
        ? { text: "text-[var(--color-accent)]", dot: "bg-[var(--color-accent)]" }
        : { text: "text-[var(--color-success)]", dot: "bg-[var(--color-success)]" }
      : state === "preorder"
        ? { text: "text-[var(--color-preorder)]", dot: "bg-[var(--color-preorder)]" }
        : { text: "text-muted", dot: "bg-[var(--color-muted-dark)]" };

  const label =
    state === "in_stock"
      ? (low ?? cfg.copy.stock_in)
      : state === "preorder"
        ? cfg.copy.stock_preorder
        : cfg.copy.stock_soldout;

  return (
    <div className="space-y-1" aria-live="polite">
      <p className={`flex items-center gap-2 text-[13px] font-semibold ${tone.text}`}>
        <span aria-hidden="true" className={`h-[7px] w-[7px] flex-shrink-0 rounded-full ${tone.dot}`} />
        {label}
      </p>

      <p className="pl-[15px] text-[12.5px] leading-relaxed text-muted">
        {state === "in_stock" ? (
          <>
            <span className="font-medium text-foreground">{ship}</span>{" "}
            {fill(cfg.copy.delivery_window, cfg)}
          </>
        ) : state === "preorder" ? (
          selected && leadTime ? (
            fill(cfg.copy.preorder_note, cfg, { lead_time: leadTime })
          ) : (
            cfg.copy.preorder_choose
          )
        ) : (
          <>
            {selected ? cfg.copy.soldout_note : cfg.copy.soldout_product}{" "}
            <a
              href={askHref}
              target="_blank"
              rel="noopener noreferrer"
              className="link-draw font-semibold text-foreground"
            >
              {cfg.copy.soldout_ask} &rarr;
            </a>
          </>
        )}
      </p>
    </div>
  );
}
