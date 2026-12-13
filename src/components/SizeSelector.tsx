"use client";

import { useState } from "react";

interface SizeSelectorProps {
  sizes: { name: string; available: boolean }[];
  onSelect: (size: string) => void;
  selectedSize: string | null;
}

export function SizeSelector({
  sizes,
  onSelect,
  selectedSize,
}: SizeSelectorProps) {
  return (
    <div>
      <div className="flex items-center justify-between mb-3">
        <span className="text-sm font-semibold">
          Maat:{" "}
          {selectedSize && (
            <span className="font-normal text-muted">{selectedSize}</span>
          )}
        </span>
        <button className="text-xs text-[var(--color-accent)] hover:text-[var(--color-accent-deep)] font-medium underline underline-offset-2">
          Maattabel
        </button>
      </div>
      <div className="grid grid-cols-5 sm:grid-cols-6 md:grid-cols-8 gap-2">
        {sizes.map((size) => (
          <button
            key={size.name}
            disabled={!size.available}
            onClick={() => onSelect(size.name)}
            className={`py-2.5 text-sm font-medium rounded-[var(--radius-sm)] border transition-colors ${
              selectedSize === size.name
                ? "bg-foreground text-background border-foreground"
                : size.available
                  ? "border-border-custom hover:border-foreground bg-background"
                  : "border-border-custom bg-surface text-muted line-through cursor-not-allowed opacity-50"
            }`}
          >
            {size.name}
          </button>
        ))}
      </div>
    </div>
  );
}
