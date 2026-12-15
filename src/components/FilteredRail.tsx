"use client";

import { useMemo, useState } from "react";
import { Carousel } from "./Carousel";
import { ProductCard } from "./ProductCard";
import { getBrand, type CardProduct } from "@/lib/woocommerce";

interface FilteredRailProps {
  products: CardProduct[];
  /** Brands worth their own chip, in the order they should appear. */
  maxBrands?: number;
}

/**
 * Brand filter over a product rail. The chip row is the control surface;
 * changing it is a routine state change, so the feedback is fast (180ms)
 * rather than a staged entrance.
 */
export function FilteredRail({ products, maxBrands = 7 }: FilteredRailProps) {
  const brands = useMemo(() => {
    const counts = new Map<string, number>();
    for (const p of products) {
      const b = getBrand(p);
      if (b) counts.set(b, (counts.get(b) ?? 0) + 1);
    }
    return [...counts.entries()]
      .filter(([, n]) => n >= 2)
      .sort((a, b) => b[1] - a[1])
      .slice(0, maxBrands)
      .map(([name, count]) => ({ name, count }));
  }, [products, maxBrands]);

  const [active, setActive] = useState<string | null>(null);

  const shown = useMemo(
    () => (active ? products.filter((p) => getBrand(p) === active) : products),
    [products, active]
  );

  return (
    <>
      {brands.length > 1 && (
        <div className="mt-9 -mx-5 md:mx-0">
          <div
            role="group"
            aria-label="Filter op merk"
            className="scrollbar-hide flex gap-2 overflow-x-auto px-5 md:flex-wrap md:px-0"
          >
            <FilterChip
              label="Alles"
              count={products.length}
              selected={active === null}
              onSelect={() => setActive(null)}
            />
            {brands.map((b) => (
              <FilterChip
                key={b.name}
                label={b.name}
                count={b.count}
                selected={active === b.name}
                onSelect={() => setActive(b.name)}
              />
            ))}
          </div>
        </div>
      )}

      <div key={active ?? "all"} className="mt-7 animate-[fadeIn_180ms_ease-out]">
        <Carousel>
          {shown.map((p) => (
            <ProductCard key={p.id} product={p} />
          ))}
        </Carousel>
      </div>
    </>
  );
}

function FilterChip({
  label,
  count,
  selected,
  onSelect,
}: {
  label: string;
  count: number;
  selected: boolean;
  onSelect: () => void;
}) {
  return (
    <button
      type="button"
      onClick={onSelect}
      aria-pressed={selected}
      className={`shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-[11.5px] font-semibold uppercase tracking-[0.12em] transition-colors duration-200 ${
        selected
          ? "border-[#0a0a0a] bg-[#0a0a0a] text-white"
          : "border-[var(--color-border-custom)] bg-white text-[var(--color-muted)] hover:border-[#0a0a0a]/35 hover:text-[#0a0a0a]"
      }`}
    >
      {label}
      <span
        className={`ml-2 font-mono text-[10px] ${
          selected ? "text-white/45" : "text-[var(--color-muted)]/60"
        }`}
      >
        {count}
      </span>
    </button>
  );
}
