"use client";

import Image from "next/image";
import { useState } from "react";
import type { ProductImage } from "@/lib/woocommerce";

export function ProductGallery({
  images,
  discount,
}: {
  images: ProductImage[];
  discount: number | null;
}) {
  const [current, setCurrent] = useState(0);

  if (images.length === 0) {
    return (
      <div className="aspect-square bg-surface rounded-[var(--radius-lg)]" />
    );
  }

  return (
    <div>
      <div className="relative aspect-square rounded-[var(--radius-lg)] overflow-hidden bg-surface mb-3">
        <Image
          src={images[current].src}
          alt={images[current].alt || "Product"}
          fill
          sizes="(max-width: 768px) 100vw, 50vw"
          className="object-cover"
          priority
        />
        {discount && (
          <span className="absolute top-4 left-4 bg-urgency text-white text-sm font-semibold px-3 py-1.5 rounded-[var(--radius-full)]">
            -{discount}%
          </span>
        )}
        {images.length > 1 && (
          <>
            <button
              onClick={() =>
                setCurrent((p) => (p === 0 ? images.length - 1 : p - 1))
              }
              className="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/80 backdrop-blur-sm flex items-center justify-center hover:bg-white transition-colors"
              aria-label="Vorige afbeelding"
            >
              <svg
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
              >
                <path d="M15 18l-6-6 6-6" />
              </svg>
            </button>
            <button
              onClick={() =>
                setCurrent((p) => (p === images.length - 1 ? 0 : p + 1))
              }
              className="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/80 backdrop-blur-sm flex items-center justify-center hover:bg-white transition-colors"
              aria-label="Volgende afbeelding"
            >
              <svg
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
              >
                <path d="M9 18l6-6-6-6" />
              </svg>
            </button>
          </>
        )}
      </div>

      {images.length > 1 && (
        <div className="flex gap-2 overflow-x-auto scrollbar-hide">
          {images.map((img, i) => (
            <button
              key={img.id}
              onClick={() => setCurrent(i)}
              className={`flex-shrink-0 w-16 h-16 md:w-20 md:h-20 rounded-[var(--radius-sm)] overflow-hidden border-2 transition-colors ${
                i === current
                  ? "border-foreground"
                  : "border-transparent hover:border-border-custom"
              }`}
            >
              <Image
                src={img.thumbnail}
                alt={img.alt || `Thumbnail ${i + 1}`}
                width={80}
                height={80}
                className="w-full h-full object-cover"
              />
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
