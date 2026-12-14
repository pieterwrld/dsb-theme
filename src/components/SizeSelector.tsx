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

      <div className="grid grid-cols-5 sm:grid-cols-6 gap-1.5">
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

      <div className="mt-2 min-h-[18px]">
        {error ? (
          <p className="text-[12px] font-medium text-[var(--color-accent)]">
            Kies eerst een maat.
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
