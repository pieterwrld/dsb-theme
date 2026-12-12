"use client";

import { useEffect, useState } from "react";
import Image from "next/image";

interface StickyCartBarProps {
  productName: string;
  price: string;
  imageUrl?: string;
  selectedSize: string | null;
}

export function StickyCartBar({
  productName,
  price,
  imageUrl,
  selectedSize,
}: StickyCartBarProps) {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const sentinel = document.getElementById("add-to-cart-section");
    if (!sentinel) return;

    const observer = new IntersectionObserver(
      ([entry]) => {
        setVisible(!entry.isIntersecting);
      },
      { threshold: 0 }
    );

    observer.observe(sentinel);
    return () => observer.disconnect();
  }, []);

  if (!visible) return null;

  return (
    <div className="fixed bottom-0 left-0 right-0 z-50 bg-background border-t border-border-custom shadow-lg">
      <div className="max-w-7xl mx-auto px-4 py-3 flex items-center gap-3">
        {imageUrl && (
          <div className="w-12 h-12 rounded-[var(--radius-sm)] overflow-hidden bg-surface flex-shrink-0">
            <Image
              src={imageUrl}
              alt={productName}
              width={48}
              height={48}
              className="w-full h-full object-cover"
            />
          </div>
        )}
        <div className="flex-1 min-w-0">
          <p className="text-sm font-medium truncate">{productName}</p>
          <div className="flex items-center gap-2 text-xs text-muted">
            {selectedSize && <span>Maat {selectedSize}</span>}
            <span className="font-mono font-semibold text-foreground">
              &euro;{price}
            </span>
          </div>
        </div>
        <button className="gold-accent px-6 py-2.5 rounded-[var(--radius-sm)] text-sm font-semibold text-foreground flex-shrink-0">
          In winkelwagen &#10148;
        </button>
      </div>
    </div>
  );
}
