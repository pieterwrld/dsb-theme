"use client";

import type { SizeOption } from "@/lib/woocommerce";
import { useStoreConfig } from "@/lib/config-context";

interface SizeSelectorProps {
  sizes: SizeOption[];
  selectedSize: string | null;
  onSelect: (size: string) => void;
  onOpenChart: () => void;
  /** Set once someone tries to add to cart without choosing. */
  error?: boolean;
}

/**
 * Three states, each one the cart will honour:
 *
 *   in stock  — ink outline, the default.
 *   pre-order — an amber wash and a dot. Only shown when the shop switched
 *               pre-orders on for this product AND this size, the size is
 *               really sold out, no sale is running on it, and a lead time
 *               is set. The plugin decides that; the grid just reports it.
 *   sold out  — struck through and set back. It can still be tapped, so the
 *               page can say so plainly, but nothing can be ordered in it.
 *
 * Amber is a status colour, like the green of "op voorraad". It is not a
 * second accent and never lands on a surface bordeaux owns.
 */
export function SizeSelector({
  sizes,
  selectedSize,
  onSelect,
  onOpenChart,
  error,
}: SizeSelectorProps) {
  const cfg = useStoreConfig();

  return (
    <div>
      <div className="mb-2.5 flex items-baseline justify-between gap-3">
        <p className="text-[13px] font-semibold">
          Selecteer je maat
          {selectedSize && (
            <span className="num font-normal text-muted"> · {selectedSize}</span>
          )}
        </p>
        <button
          type="button"
          onClick={onOpenChart}
          className="link-draw text-[12px] font-medium text-muted hover:text-foreground"
        >
          Maattabel
        </button>
      </div>

      <div
        role="group"
        aria-label="Maten"
        className={`grid grid-cols-5 gap-1.5 rounded-[4px] transition-shadow duration-200 sm:grid-cols-6 ${
          error
            ? "shadow-[0_0_0_3px_var(--color-accent-bg),0_0_0_4px_var(--color-accent)]"
            : ""
        }`}
      >
        {sizes.map((size) => {
          const isSelected = selectedSize === size.name;
          const tone =
            size.status === "in_stock"
              ? isSelected
                ? "border-foreground bg-foreground text-background"
                : "border-[var(--color-border-custom)] bg-background hover:border-foreground"
              : size.status === "preorder"
                ? isSelected
                  ? "border-[var(--color-preorder)] bg-[var(--color-preorder)] text-white"
                  : "border-[var(--color-preorder-line)] bg-[var(--color-preorder-bg)] text-[var(--color-preorder)] hover:border-[var(--color-preorder)]"
                : isSelected
                  ? "border-[var(--color-muted-dark)] bg-[var(--color-surface)] text-[var(--color-muted-dark)]"
                  : "border-[var(--color-border-custom)] bg-[var(--color-bg-off)] text-[var(--color-muted)] hover:border-[var(--color-muted)]";
          return (
            <button
              key={size.name}
              type="button"
              aria-pressed={isSelected}
              data-size={size.name}
              data-status={size.status}
              onClick={() => onSelect(size.name)}
              className={`num relative h-11 rounded-[3px] border text-[13px] font-medium transition-[background-color,border-color,color] duration-150 ${tone}`}
            >
              <span className={size.status === "sold_out" ? "line-through decoration-1" : undefined}>
                {size.name}
              </span>
              {size.status === "preorder" && (
                <span
                  aria-hidden="true"
                  className={`absolute right-1.5 top-1.5 h-1 w-1 rounded-full ${
                    isSelected ? "bg-white/75" : "bg-[var(--color-preorder)]"
                  }`}
                />
              )}
              <span className="sr-only">
                {size.status === "in_stock"
                  ? ` — ${cfg.copy.stock_in}`
                  : size.status === "preorder"
                    ? ` — ${cfg.copy.stock_preorder}`
                    : ` — ${cfg.copy.stock_soldout}`}
              </span>
            </button>
          );
        })}
      </div>

      {error && (
        <p
          role="alert"
          className="mt-2.5 flex items-start gap-2 rounded-[4px] border border-[var(--color-accent)] bg-[var(--color-accent-bg)] px-3 py-2.5 text-[12.5px] leading-snug"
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
            <span className="font-semibold text-[var(--color-accent)]">{cfg.copy.choose_size}</span>{" "}
            <span className="text-muted">{cfg.copy.choose_size_hint}</span>
          </span>
        </p>
      )}
    </div>
  );
}
