"use client";

import { useEffect, useRef } from "react";

export interface Facet {
  value: string;
  label: string;
  count: number;
}

interface FilterDrawerProps {
  open: boolean;
  onClose: () => void;
  sizes: Facet[];
  brands: Facet[];
  prices: Facet[];
  selectedSizes: string[];
  selectedBrands: string[];
  selectedPrice: string | null;
  inStockOnly: boolean;
  onToggleSize: (v: string) => void;
  onToggleBrand: (v: string) => void;
  onSetPrice: (v: string | null) => void;
  onToggleInStock: () => void;
  onClear: () => void;
  resultCount: number;
  activeCount: number;
}

/**
 * The filter surface, slid in from the right.
 *
 * It is a panel, not a modal that swallows the page: the grid behind it stays
 * visible and recounts live, so someone ticking a size watches the number on
 * the footer button move. Every count is cross-filtered — "DIOR 22" means 22
 * products that match everything you have chosen except brand — which is the
 * only way a count tells the truth about what a click will do.
 */
export function FilterDrawer({
  open,
  onClose,
  sizes,
  brands,
  prices,
  selectedSizes,
  selectedBrands,
  selectedPrice,
  inStockOnly,
  onToggleSize,
  onToggleBrand,
  onSetPrice,
  onToggleInStock,
  onClear,
  resultCount,
  activeCount,
}: FilterDrawerProps) {
  const panel = useRef<HTMLDivElement>(null);
  const closeBtn = useRef<HTMLButtonElement>(null);

  // Escape closes, and the scroll position behind the panel is held so the
  // grid does not jump to the top when the panel is dismissed.
  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
    };
    document.addEventListener("keydown", onKey);
    const y = window.scrollY;
    document.body.style.overflow = "hidden";
    closeBtn.current?.focus();
    return () => {
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = "";
      window.scrollTo(0, y);
    };
  }, [open, onClose]);

  return (
    <>
      <div
        className="drawer-veil fixed inset-0 z-[60] bg-[rgba(10,10,10,0.42)] backdrop-blur-[2px]"
        data-open={open}
        onClick={onClose}
        aria-hidden="true"
      />

      <div
        ref={panel}
        className="drawer-panel fixed right-0 top-0 z-[61] flex h-[100dvh] w-full max-w-[380px] flex-col bg-background shadow-[-18px_0_60px_-24px_rgba(10,10,10,0.5)]"
        data-open={open}
        role="dialog"
        aria-modal="true"
        aria-label="Filters"
        aria-hidden={!open}
        inert={!open}
      >
        <header className="flex flex-shrink-0 items-center justify-between border-b border-[var(--color-border-custom)] px-5 py-4">
          <p className="eyebrow text-foreground">
            Filters
            {activeCount > 0 && (
              <span className="num ml-2 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-[var(--color-accent)] px-1 text-[10px] font-semibold tracking-normal text-white">
                {activeCount}
              </span>
            )}
          </p>
          <button
            ref={closeBtn}
            type="button"
            onClick={onClose}
            aria-label="Filters sluiten"
            className="-mr-1.5 grid h-9 w-9 place-items-center rounded-full text-muted transition-colors hover:bg-[var(--color-bg-off)] hover:text-foreground"
          >
            <svg
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="1.8"
              strokeLinecap="round"
            >
              <path d="M18 6L6 18M6 6l12 12" />
            </svg>
          </button>
        </header>

        <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pb-6">
          {sizes.length > 0 && (
            <Group title="Maat" hint="Alleen maten die er liggen">
              <div className="grid grid-cols-5 gap-1.5">
                {sizes.map((s) => {
                  const on = selectedSizes.includes(s.value);
                  const empty = s.count === 0 && !on;
                  return (
                    <button
                      key={s.value}
                      type="button"
                      disabled={empty}
                      aria-pressed={on}
                      onClick={() => onToggleSize(s.value)}
                      className={[
                        "num relative h-11 rounded-[3px] border text-[13px] font-medium",
                        "transition-[background-color,border-color,color] duration-150",
                        on
                          ? "border-foreground bg-foreground text-background"
                          : empty
                            ? "cursor-not-allowed border-[var(--color-border-custom)] bg-[var(--color-bg-off)] text-[var(--color-muted-dark)]"
                            : "border-[var(--color-border-custom)] bg-background hover:border-foreground",
                      ].join(" ")}
                    >
                      {s.label}
                    </button>
                  );
                })}
              </div>
            </Group>
          )}

          {brands.length > 1 && (
            <Group title="Merk">
              <ul className="-mx-1">
                {brands.map((b) => (
                  <li key={b.value}>
                    <Row
                      label={b.label}
                      count={b.count}
                      checked={selectedBrands.includes(b.value)}
                      onChange={() => onToggleBrand(b.value)}
                    />
                  </li>
                ))}
              </ul>
            </Group>
          )}

          {prices.length > 1 && (
            <Group title="Prijs">
              <ul className="-mx-1">
                {prices.map((p) => (
                  <li key={p.value}>
                    <Row
                      label={p.label}
                      count={p.count}
                      checked={selectedPrice === p.value}
                      onChange={() =>
                        onSetPrice(selectedPrice === p.value ? null : p.value)
                      }
                      radio
                    />
                  </li>
                ))}
              </ul>
            </Group>
          )}

          <Group title="Beschikbaarheid">
            <div className="-mx-1">
              <Row
                label="Alleen op voorraad"
                checked={inStockOnly}
                onChange={onToggleInStock}
              />
            </div>
          </Group>

          <p className="mt-6 rounded-[4px] bg-[var(--color-bg-off)] px-4 py-3.5 text-[12px] leading-relaxed text-muted">
            Staat jouw maat er niet tussen? Stuur ons even een{" "}
            <a
              href="https://wa.me/31685609553"
              target="_blank"
              rel="noopener noreferrer"
              className="link-draw font-semibold text-foreground"
            >
              WhatsApp
            </a>{" "}
            &mdash; vaak krijgen we hem alsnog binnen.
          </p>
        </div>

        <footer className="flex flex-shrink-0 items-center gap-3 border-t border-[var(--color-border-custom)] bg-background px-5 py-4">
          <button
            type="button"
            onClick={onClear}
            disabled={activeCount === 0}
            className="text-[12px] font-semibold uppercase tracking-[0.1em] text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted"
          >
            Wis filters
          </button>
          <button
            type="button"
            onClick={onClose}
            className="btn btn--md btn-dark ml-auto flex-1 justify-center"
          >
            {resultCount === 0
              ? "Geen resultaten"
              : `Toon ${resultCount} ${resultCount === 1 ? "model" : "modellen"}`}
          </button>
        </footer>
      </div>
    </>
  );
}

function Group({
  title,
  hint,
  children,
}: {
  title: string;
  hint?: string;
  children: React.ReactNode;
}) {
  return (
    <section className="border-b border-[var(--color-border-custom)] py-5 last:border-b-0">
      <div className="mb-3 flex items-baseline justify-between gap-3">
        <h3 className="eyebrow text-foreground">{title}</h3>
        {hint && <span className="text-[11px] text-muted">{hint}</span>}
      </div>
      {children}
    </section>
  );
}

function Row({
  label,
  count,
  checked,
  onChange,
  radio = false,
}: {
  label: string;
  count?: number;
  checked: boolean;
  onChange: () => void;
  radio?: boolean;
}) {
  const empty = count === 0 && !checked;
  return (
    <button
      type="button"
      disabled={empty}
      onClick={onChange}
      aria-pressed={checked}
      className={`group flex w-full items-center gap-3 rounded-[3px] px-1 py-2.5 text-left transition-colors ${
        empty ? "cursor-not-allowed opacity-40" : "hover:bg-[var(--color-bg-off)]"
      }`}
    >
      <span
        aria-hidden="true"
        className={[
          "grid h-[17px] w-[17px] flex-shrink-0 place-items-center border transition-colors duration-150",
          radio ? "rounded-full" : "rounded-[2px]",
          checked
            ? "border-foreground bg-foreground text-background"
            : "border-[var(--color-border-custom)] bg-background group-hover:border-foreground",
        ].join(" ")}
      >
        {checked &&
          (radio ? (
            <span className="h-[6px] w-[6px] rounded-full bg-background" />
          ) : (
            <svg
              width="10"
              height="10"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="3.5"
              strokeLinecap="round"
              strokeLinejoin="round"
            >
              <polyline points="20 6 9 17 4 12" />
            </svg>
          ))}
      </span>
      <span className="min-w-0 flex-1 truncate text-[13px] font-medium">
        {label}
      </span>
      {typeof count === "number" && (
        <span className="num flex-shrink-0 text-[12px] text-muted">{count}</span>
      )}
    </button>
  );
}
