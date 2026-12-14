"use client";

import Image from "next/image";
import { useCallback, useEffect, useRef, useState } from "react";
import type { ProductImage } from "@/lib/woocommerce";

/**
 * Gallery: a scroll-snap strip on mobile (native swipe, no library) and a
 * single framed stage with a vertical thumbnail rail on desktop. The stage
 * never changes height between images, so the buy column beside it never
 * jumps while someone is reading the price.
 */
export function ProductGallery({
  images,
  discount,
  brand,
}: {
  images: ProductImage[];
  discount: number | null;
  brand?: string;
}) {
  const [current, setCurrent] = useState(0);
  const stripRef = useRef<HTMLDivElement>(null);
  const count = images.length;

  const go = useCallback(
    (next: number) => {
      if (count === 0) return;
      const i = (next + count) % count;
      setCurrent(i);
      const strip = stripRef.current;
      if (strip) {
        strip.scrollTo({ left: i * strip.clientWidth, behavior: "smooth" });
      }
    },
    [count]
  );

  // Keep the counter honest while someone swipes the mobile strip.
  useEffect(() => {
    const strip = stripRef.current;
    if (!strip) return;
    let frame = 0;
    const onScroll = () => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const w = strip.clientWidth;
        if (w) setCurrent(Math.round(strip.scrollLeft / w));
      });
    };
    strip.addEventListener("scroll", onScroll, { passive: true });
    return () => {
      strip.removeEventListener("scroll", onScroll);
      cancelAnimationFrame(frame);
    };
  }, []);

  if (count === 0) {
    return <div className="aspect-[4/5] bg-surface rounded-[4px]" />;
  }

  return (
    <div
      className="lg:flex lg:gap-4"
      onKeyDown={(e) => {
        if (e.key === "ArrowLeft") go(current - 1);
        if (e.key === "ArrowRight") go(current + 1);
      }}
    >
      {/* Desktop thumbnail rail */}
      {count > 1 && (
        <div className="hidden lg:flex lg:flex-col lg:gap-2 lg:w-[72px] lg:flex-shrink-0">
          {images.map((img, i) => (
            <button
              key={img.id}
              onClick={() => go(i)}
              aria-label={`Afbeelding ${i + 1} van ${count}`}
              aria-current={i === current}
              className={`relative aspect-square overflow-hidden rounded-[3px] bg-surface transition-[opacity,box-shadow] duration-200 ${
                i === current
                  ? "opacity-100 shadow-[inset_0_0_0_1.5px_var(--color-foreground)]"
                  : "opacity-55 hover:opacity-100"
              }`}
            >
              <Image
                src={img.thumbnail}
                alt=""
                fill
                sizes="72px"
                className="object-cover"
              />
            </button>
          ))}
        </div>
      )}

      <div className="relative flex-1 min-w-0">
        {/* Mobile / tablet: swipeable strip. Desktop: single stage. */}
        <div
          ref={stripRef}
          className="flex lg:block overflow-x-auto lg:overflow-visible snap-x snap-mandatory scrollbar-hide rounded-[4px] bg-surface"
        >
          {images.map((img, i) => (
            <div
              key={img.id}
              className={`relative w-full flex-shrink-0 snap-center aspect-[4/5] media-zoom ${
                i === current ? "lg:block" : "lg:hidden"
              }`}
            >
              <Image
                src={img.src}
                alt={img.alt || brand || "Product"}
                fill
                sizes="(max-width: 1024px) 100vw, 46vw"
                className="object-cover"
                priority={i === 0}
              />
            </div>
          ))}
        </div>

        {/* Discount badge — bordeaux is the sale voice across the whole site. */}
        {discount !== null && (
          <span className="absolute top-3 left-3 accent-fill label-mono text-[11px] px-2 py-1 rounded-[2px] z-10">
            &minus;{discount}%
          </span>
        )}

        {count > 1 && (
          <>
            <span className="absolute bottom-3 right-3 label-mono text-[11px] bg-white/90 backdrop-blur-sm px-2 py-1 rounded-[2px] z-10 tabular-nums">
              {current + 1}/{count}
            </span>

            <button
              onClick={() => go(current - 1)}
              aria-label="Vorige afbeelding"
              className="hidden lg:flex absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 backdrop-blur-sm items-center justify-center text-foreground shadow-[0_1px_8px_rgba(0,0,0,0.08)] transition-transform duration-200 hover:scale-[1.06] active:scale-95 z-10"
            >
              <Arrow dir="left" />
            </button>
            <button
              onClick={() => go(current + 1)}
              aria-label="Volgende afbeelding"
              className="hidden lg:flex absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 backdrop-blur-sm items-center justify-center text-foreground shadow-[0_1px_8px_rgba(0,0,0,0.08)] transition-transform duration-200 hover:scale-[1.06] active:scale-95 z-10"
            >
              <Arrow dir="right" />
            </button>

            {/* Mobile progress — thin rules, not dots: reads as a filmstrip. */}
            <div className="flex lg:hidden gap-1 mt-2" aria-hidden="true">
              {images.map((img, i) => (
                <span
                  key={img.id}
                  className={`h-[2px] flex-1 transition-colors duration-300 ${
                    i === current ? "bg-foreground" : "bg-[var(--color-surface-2)]"
                  }`}
                />
              ))}
            </div>
          </>
        )}
      </div>
    </div>
  );
}

function Arrow({ dir }: { dir: "left" | "right" }) {
  return (
    <svg
      width="16"
      height="16"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
    >
      <path d={dir === "left" ? "M15 18l-6-6 6-6" : "M9 18l6-6-6-6"} />
    </svg>
  );
}
