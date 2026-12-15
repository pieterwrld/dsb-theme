"use client";

import { useEffect, useRef, useState } from "react";
import { Photo } from "./Photo";

interface StickyCartBarProps {
  brand: string;
  productName: string;
  price: string;
  original: string | null;
  imageUrl?: string;
  selectedSize: string | null;
  /** The chosen size has to be ordered in. */
  preorder?: boolean;
  /** "In winkelwagen" / "Pre-order plaatsen" / "Niet beschikbaar". */
  label: string;
  disabled?: boolean;
  onAdd: () => void;
}

/**
 * Appears once the real add-to-cart button has scrolled out of view, so the
 * action is never more than a thumb away. It watches that button rather than a
 * pixel offset, which keeps it correct on every viewport and product length.
 */
export function StickyCartBar({
  brand,
  productName,
  price,
  original,
  imageUrl,
  selectedSize,
  preorder = false,
  label,
  disabled = false,
  onAdd,
}: StickyCartBarProps) {
  const [visible, setVisible] = useState(false);
  const barRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const anchor = document.getElementById("add-to-cart-section");
    if (!anchor) return;

    const io = new IntersectionObserver(
      ([entry]) => {
        // Show only when the button is above the viewport, never when it is
        // still below the fold on first paint.
        setVisible(!entry.isIntersecting && entry.boundingClientRect.top < 0);
      },
      { threshold: 0 }
    );
    io.observe(anchor);
    return () => io.disconnect();
  }, []);

  /* Publish the bar's real height while it is up, so the WhatsApp button can
     ride above it instead of guessing an offset. Measured rather than typed:
     the bar is two lines tall on a phone and one on a desktop. */
  useEffect(() => {
    const root = document.documentElement;
    if (!visible) {
      root.style.removeProperty("--sticky-bar-h");
      return;
    }
    const set = () => {
      const h = barRef.current?.offsetHeight ?? 0;
      root.style.setProperty("--sticky-bar-h", `${h}px`);
    };
    set();
    const ro = new ResizeObserver(set);
    if (barRef.current) ro.observe(barRef.current);
    return () => {
      ro.disconnect();
      root.style.removeProperty("--sticky-bar-h");
    };
  }, [visible]);

  return (
    <div
      ref={barRef}
      aria-hidden={!visible}
      className={`fixed bottom-0 inset-x-0 z-[80] bg-background/95 backdrop-blur-md border-t border-[var(--color-border-custom)] transition-[transform,opacity] duration-300 ease-out ${
        visible
          ? "translate-y-0 opacity-100"
          : "translate-y-full opacity-0 pointer-events-none"
      }`}
    >
      <div className="shell flex items-center gap-3 py-2.5">
        {imageUrl && (
          <div className="relative w-11 h-11 flex-shrink-0 rounded-[3px] overflow-hidden bg-surface hidden sm:block">
            <Photo src={imageUrl} alt="" sizes="44px" className="object-cover" />
          </div>
        )}

        <div className="min-w-0 flex-1">
          <p className="eyebrow text-muted text-[10px] leading-none">{brand}</p>
          <p className="text-[13px] font-semibold truncate leading-tight mt-1">
            {productName}
          </p>
          {/* On a phone the price column is hidden, so it belongs here —
              the button needs its label back. */}
          <p className="mt-0.5 flex items-baseline gap-2 sm:hidden">
            <span className="num text-[12.5px] font-semibold">
              &euro;&nbsp;{price}
            </span>
            {original && (
              <span className="num text-[11px] text-muted line-through">
                &euro;&nbsp;{original}
              </span>
            )}
          </p>
        </div>

        <div className="hidden sm:flex flex-col items-end flex-shrink-0 leading-tight">
          <span className="num text-[14px] font-semibold">
            &euro;&nbsp;{price}
          </span>
          {original && (
            <span className="num text-[11px] text-muted line-through">
              &euro;&nbsp;{original}
            </span>
          )}
        </div>

        <button
          type="button"
          onClick={onAdd}
          disabled={disabled}
          tabIndex={visible ? 0 : -1}
          className="flex h-11 flex-shrink-0 items-center gap-2.5 rounded-[4px] bg-foreground px-4 text-[12px] font-bold uppercase tracking-[0.09em] text-background transition-[background-color,transform] duration-200 hover:bg-[var(--color-accent)] active:scale-[0.985] disabled:cursor-not-allowed disabled:bg-[var(--color-surface-2)] disabled:text-[var(--color-muted)] disabled:hover:bg-[var(--color-surface-2)]"
        >
          <span>{label}</span>
          {selectedSize && (
            <span
              aria-hidden="true"
              className={`num flex-shrink-0 rounded-[2px] px-1.5 py-0.5 text-[11px] font-semibold tracking-normal ${
                preorder
                  ? "bg-[var(--color-preorder)] text-white"
                  : "bg-background/15"
              }`}
            >
              {selectedSize}
            </span>
          )}
        </button>
      </div>
    </div>
  );
}
