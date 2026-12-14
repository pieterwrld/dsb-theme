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
 * Sizes come from live variations, so a struck-through button means genuinely
 * sold out — not a guess. The count of remaining sizes is the honest scarcity
 * signal on this catalogue: most variations carry one or two pairs.
 */
export function SizeSelector({
  sizes,
  selectedSize,
  onSelect,
  onOpenChart,
  error,
}: SizeSelectorProps) {
  const inStock = sizes.filter((s) => s.available);

  return (
    <div>
      <div className="flex items-baseline justify-between gap-3 mb-2.5">
        <p className="text-[13px] font-semibold">
          Maat
          {selectedSize ? (
            <span className="num font-normal text-muted">
              {" "}
              · {selectedSize}
            </span>
          ) : (
            <span className="font-normal text-muted"> · kies je maat</span>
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
          const selected = selectedSize === size.name;
          return (
            <button
              key={size.name}
              type="button"
              disabled={!size.available}
              aria-pressed={selected}
              onClick={() => onSelect(size.name)}
              className={[
                "relative h-11 text-[13px] font-medium rounded-[3px] border num",
                "transition-[background-color,border-color,color] duration-150",
                selected
                  ? "bg-foreground text-background border-foreground"
                  : size.available
                    ? "bg-background border-[var(--color-border-custom)] hover:border-foreground"
                    : "bg-[var(--color-bg-off)] border-[var(--color-border-custom)] text-[var(--color-muted-dark)] cursor-not-allowed",
              ].join(" ")}
            >
              {size.name}
              {!size.available && (
                <span
                  aria-hidden="true"
                  className="absolute inset-x-1.5 top-1/2 h-px bg-[var(--color-muted-dark)] rotate-[-18deg]"
                />
              )}
            </button>
          );
        })}
      </div>

      <div className="mt-2.5 min-h-[18px]">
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
                Dan zetten we het juiste paar voor je klaar.
              </span>
            </span>
          </p>
        ) : inStock.length > 0 && inStock.length <= 3 ? (
          <p className="text-[12px] text-muted">
            Nog{" "}
            <span className="num text-foreground">{inStock.length}</span>{" "}
            {inStock.length === 1 ? "maat" : "maten"} op voorraad
            {inStock.length <= 2 ? " — deze gaan snel." : "."}
          </p>
        ) : sizes.length > inStock.length ? (
          <p className="text-[12px] text-muted">
            Doorgestreepte maten zijn uitverkocht.
          </p>
        ) : null}
      </div>
    </div>
  );
}
