"use client";

import type { SizeOption } from "@/lib/woocommerce";

interface SizeSelectorProps {
  sizes: SizeOption[];
  selectedSize: string | null;
  onSelect: (size: string) => void;
  onOpenChart: () => void;
  /** Set once someone tries to add to cart without choosing. */
  error?: boolean;
}

/**
 * Sizes come from live variations, so "in stock" here means genuinely in
 * stock — not a guess.
 *
 * A sold-out size is still orderable: the shop brings it in, and the window
 * is 10 to 15 working days. So nothing is disabled. A size the shop does not
 * hold is washed amber and set back, and choosing one says plainly what
 * happens next, right under the grid, before the add-to-cart button rather
 * than after it. Amber is a status colour here, alongside the green of "op
 * voorraad" — it is not a second accent, and it never lands on a surface
 * bordeaux owns.
 */
export function SizeSelector({
  sizes,
  selectedSize,
  onSelect,
  onOpenChart,
  error,
}: SizeSelectorProps) {
  const selected = sizes.find((s) => s.name === selectedSize) ?? null;
  const preorder = selected !== null && !selected.available;
  const soldOut = sizes.filter((s) => !s.available).length;

  return (
    <div>
      <div className="flex items-baseline justify-between gap-3 mb-2.5">
        <p className="text-[13px] font-semibold">
          Selecteer je maat
          {selectedSize && (
            <span className="num font-normal text-muted"> · {selectedSize}</span>
          )}
        </p>
        <button
          type="button"
          onClick={onOpenChart}
          className="text-[12px] font-medium link-draw text-muted hover:text-foreground"
        >
          Maattabel
        </button>
      </div>

      <div
        className={`grid grid-cols-5 sm:grid-cols-6 gap-1.5 rounded-[4px] transition-shadow duration-200 ${
          error
            ? "shadow-[0_0_0_3px_var(--color-accent-bg),0_0_0_4px_var(--color-accent)]"
            : ""
        }`}
      >
        {sizes.map((size) => {
          const isSelected = selectedSize === size.name;
          return (
            <button
              key={size.name}
              type="button"
              aria-pressed={isSelected}
              data-size={size.name}
              data-preorder={size.available ? undefined : "true"}
              onClick={() => onSelect(size.name)}
              className={[
                "relative h-11 text-[13px] font-medium rounded-[3px] border num",
                "transition-[background-color,border-color,color,opacity] duration-150",
                isSelected
                  ? size.available
                    ? "bg-foreground text-background border-foreground"
                    : "bg-[var(--color-preorder)] text-white border-[var(--color-preorder)]"
                  : size.available
                    ? "bg-background border-[var(--color-border-custom)] hover:border-foreground"
                    : "bg-[var(--color-preorder-bg)] border-[var(--color-preorder-line)] text-[var(--color-preorder)] opacity-70 hover:opacity-100 hover:border-[var(--color-preorder)]",
              ].join(" ")}
            >
              {size.name}
              {!size.available && (
                /* A dot, not a strikethrough: the size can still be bought. */
                <span
                  aria-hidden="true"
                  className={`absolute right-1.5 top-1.5 h-1 w-1 rounded-full ${
                    isSelected ? "bg-white/70" : "bg-[var(--color-preorder)]"
                  }`}
                />
              )}
              <span className="sr-only">
                {size.available ? " — op voorraad" : " — op pre-order"}
              </span>
            </button>
          );
        })}
      </div>

      <div className="mt-2.5">
        {error ? (
          /* An alert, not a whisper: it is the one thing standing between
             someone and the thing they came for, so it gets a shape. */
          <p
            role="alert"
            className="flex items-start gap-2 rounded-[4px] border border-[var(--color-accent)] bg-[var(--color-accent-bg)] px-3 py-2.5 text-[12.5px] leading-snug"
          >
            <svg
              width="14"
              height="14"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="2"
              strokeLinecap="round"
              aria-hidden="true"
              className="mt-[1px] flex-shrink-0 text-[var(--color-accent)]"
            >
              <circle cx="12" cy="12" r="9" />
              <path d="M12 8v4.5M12 16h.01" />
            </svg>
            <span>
              <span className="font-semibold text-[var(--color-accent)]">
                Kies eerst een maat.
              </span>{" "}
              <span className="text-muted">
                Selecteer hierboven je maat om verder te gaan.
              </span>
            </span>
          </p>
        ) : preorder ? (
          <p
            className="preorder-note flex items-start gap-2 rounded-[4px] border border-[var(--color-preorder-line)] bg-[var(--color-preorder-bg)] px-3 py-2.5 text-[12.5px] leading-snug"
            aria-live="polite"
          >
            <svg
              width="14"
              height="14"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="2"
              strokeLinecap="round"
              strokeLinejoin="round"
              aria-hidden="true"
              className="mt-[1px] flex-shrink-0 text-[var(--color-preorder)]"
            >
              <circle cx="12" cy="12" r="9" />
              <path d="M12 7.5V12l2.8 1.7" />
            </svg>
            <span className="text-[var(--color-preorder)]">
              <span className="font-semibold">Maat {selectedSize} is op pre-order.</span>{" "}
              <span className="opacity-80">
                Deze heb je binnen 10 tot 15 werkdagen in huis.
              </span>
            </span>
          </p>
        ) : soldOut > 0 ? (
          <p className="text-[12px] text-muted">
            Maten met een stip zijn op pre-order — 10 tot 15 werkdagen.
          </p>
        ) : null}
      </div>
    </div>
  );
}
