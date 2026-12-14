import { CARRIER, CUTOFF_LABEL } from "@/lib/commerce";
import { CarrierMark } from "./Marks";

export interface DeliveryView {
  /** True when a working day's 17:00 cutoff has not passed yet. */
  beforeCutoff: boolean;
  /** "Vandaag" | "Morgen" | "di 16 dec" */
  shipLabel: string;
  deliveryLabel: string;
  /** True when the parcel genuinely arrives the day after ordering. */
  nextDay: boolean;
}

export interface PreorderView {
  /** "di 29 dec" — the near end of the window. */
  minLabel: string;
  maxLabel: string;
}

/**
 * Real dates beat "een paar werkdagen": the customer can picture the parcel
 * arriving. The arithmetic lives in src/lib/commerce.ts — Amsterdam time, the
 * 17:00 cutoff, weekends, Dutch public holidays, and Saturday delivery — and
 * runs on the server so the labels cannot drift against a visitor's device
 * clock.
 *
 * The promise is withheld when the product is not purchasable: a timeline for
 * something nobody can order is the one kind of date that is always wrong.
 */
export function DeliveryTimeline({
  delivery,
  inStock,
  preorder = null,
}: {
  delivery: DeliveryView;
  inStock: boolean;
  /** Set when the chosen size has to be ordered in. */
  preorder?: PreorderView | null;
}) {
  const { beforeCutoff, shipLabel, deliveryLabel, nextDay } = delivery;

  const steps = preorder
    ? [
        { label: "Besteld", date: "Vandaag", state: "done" as const },
        { label: "Verzonden", date: "Zodra binnen", state: "active" as const },
        { label: "Bezorgd", date: preorder.minLabel, state: "todo" as const },
      ]
    : [
        { label: "Besteld", date: "Vandaag", state: "done" as const },
        { label: "Verzonden", date: shipLabel, state: "active" as const },
        { label: "Bezorgd", date: deliveryLabel, state: "todo" as const },
      ];

  /* A pre-order size can always be bought, so it outranks "uitverkocht". */
  const buyable = inStock || preorder !== null;

  return (
    <div className="border border-[var(--color-border-custom)] rounded-[4px]">
      <div className="flex items-baseline justify-between gap-3 px-4 pt-3.5">
        <p className="text-[13px] font-semibold">
          Wanneer ontvang ik mijn bestelling?
        </p>
      </div>

      {buyable ? (
        <>
          <p className="px-4 pt-1.5 text-[12px] text-muted">
            {preorder ? (
              <>
                Deze maat bestellen we voor je in. Je hebt hem binnen{" "}
                <span className="num text-foreground">10 tot 15</span> werkdagen
                in huis.
              </>
            ) : beforeCutoff && nextDay ? (
              <>
                Bestel vóór{" "}
                <span className="num text-foreground">{CUTOFF_LABEL}</span> en
                ontvang je bestelling morgen.
              </>
            ) : beforeCutoff ? (
              <>
                Vandaag vóór{" "}
                <span className="num text-foreground">{CUTOFF_LABEL}</span>{" "}
                besteld gaat vandaag nog de deur uit.
              </>
            ) : (
              <>
                De cutoff van{" "}
                <span className="num text-foreground">{CUTOFF_LABEL}</span> is
                voorbij. Je bestelling gaat op de eerstvolgende werkdag mee.
              </>
            )}
          </p>

          <div className="px-4 pt-4 pb-1">
            <div className="relative">
              {/* Track sits behind the nodes; the filled part stops at step 2. */}
              <div
                aria-hidden="true"
                className="absolute top-[7px] left-[12%] right-[12%] h-px bg-[var(--color-surface-2)]"
              />
              <div
                aria-hidden="true"
                className="absolute top-[7px] left-[12%] h-px bg-foreground"
                style={{ width: "38%" }}
              />

              <ol className="relative grid grid-cols-3">
                {steps.map((s) => (
                  <li
                    key={s.label}
                    className="flex flex-col items-center text-center"
                  >
                    <span
                      className={[
                        "w-[15px] h-[15px] rounded-full flex items-center justify-center",
                        s.state === "done"
                          ? "bg-foreground text-background"
                          : s.state === "active"
                            ? "bg-[var(--color-accent)] text-white"
                            : "bg-background border border-[var(--color-surface-2)]",
                      ].join(" ")}
                    >
                      {s.state === "done" && (
                        <svg
                          width="8"
                          height="8"
                          viewBox="0 0 24 24"
                          fill="none"
                          stroke="currentColor"
                          strokeWidth="4"
                          strokeLinecap="round"
                          strokeLinejoin="round"
                        >
                          <polyline points="20 6 9 17 4 12" />
                        </svg>
                      )}
                      {s.state === "active" && (
                        <span className="w-[5px] h-[5px] rounded-full bg-white" />
                      )}
                    </span>
                    <span className="mt-2 text-[12px] font-semibold leading-tight">
                      {s.label}
                    </span>
                    <span className="label-mono text-[11px] text-muted mt-0.5 leading-tight">
                      {s.date}
                    </span>
                  </li>
                ))}
              </ol>
            </div>
          </div>

          {/* The carrier belongs exactly here — beside the date it delivers
              on, not in a row of unrelated marks further up the page. */}
          <div className="flex items-start gap-2.5 border-t border-[var(--color-border-custom)] px-4 py-3">
            <CarrierMark className="mt-[1px] flex-shrink-0" height={18} />
            <p className="text-[12px] leading-relaxed text-muted">
              {preorder ? (
                <>
                  Verwacht tussen{" "}
                  <span className="text-foreground">{preorder.minLabel}</span>{" "}
                  en{" "}
                  <span className="text-foreground">{preorder.maxLabel}</span>.
                  Gratis verzonden met {CARRIER}, met track &amp; trace per
                  e-mail.
                </>
              ) : (
                <>
                  Gratis verzonden met {CARRIER}. Zodra je pakket onderweg is,
                  ontvang je een track &amp; trace per e-mail.
                </>
              )}
            </p>
          </div>
        </>
      ) : (
        <p className="px-4 pb-3.5 pt-1.5 text-[12px] text-muted leading-relaxed">
          Dit product is momenteel uitverkocht, dus we kunnen er nog geen
          bezorgdatum aan hangen. Stuur ons een WhatsApp als je wilt weten
          wanneer het terugkomt.
        </p>
      )}
    </div>
  );
}
