"use client";

import Image from "next/image";
import { useCallback, useEffect, useRef, useState } from "react";
import type { ProductImage } from "@/lib/woocommerce";

/**
 * Gallery: one scroll-snap stage with the thumbnails underneath it.
 *
 * The stage is the same strip at every width — a phone swipes it, a desktop
 * arrow scrolls it — so there is one source of truth for "which image am I
 * looking at" instead of a mobile strip and a desktop stage that can disagree.
 * Thumbnails sit below the photo rather than beside it: a side rail steals
 * width from the image on the one device where the image matters most, and on
 * a phone it has nowhere to go at all.
 *
 * The stage never changes height between images, so the buy column beside it
 * never jumps while someone is reading the price.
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
  const stageRef = useRef<HTMLDivElement>(null);
  const thumbsRef = useRef<HTMLDivElement>(null);
  const count = images.length;

  const go = useCallback(
    (next: number) => {
      if (count === 0) return;
      const i = (next + count) % count;
      const stage = stageRef.current;
      if (stage) {
        stage.scrollTo({ left: i * stage.clientWidth, behavior: "smooth" });
      }
      setCurrent(i);
    },
    [count]
  );

  // Keep the counter and the active thumbnail honest while someone swipes.
  useEffect(() => {
    const stage = stageRef.current;
    if (!stage) return;
    let frame = 0;
    const onScroll = () => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const w = stage.clientWidth;
        if (w) setCurrent(Math.round(stage.scrollLeft / w));
      });
    };
    stage.addEventListener("scroll", onScroll, { passive: true });
    return () => {
      stage.removeEventListener("scroll", onScroll);
      cancelAnimationFrame(frame);
    };
  }, []);

  // Drag the thumbnail strip along so the active one is never off-screen.
  useEffect(() => {
    const strip = thumbsRef.current;
    const thumb = strip?.children[current] as HTMLElement | undefined;
    if (!strip || !thumb) return;
    const left = thumb.offsetLeft - (strip.clientWidth - thumb.offsetWidth) / 2;
    strip.scrollTo({ left: Math.max(0, left), behavior: "smooth" });
  }, [current]);

  if (count === 0) {
    return <div className="aspect-[4/5] rounded-[4px] bg-surface" />;
  }

  return (
    <div className="flex flex-col gap-2.5">
      <div className="relative">
        <div
          ref={stageRef}
          className="scrollbar-hide flex snap-x snap-mandatory overflow-x-auto rounded-[4px] bg-surface lg:h-[clamp(440px,66vh,680px)]"
        >
          {images.map((img, i) => (
            <div
              key={img.id}
              className="media-zoom relative aspect-[4/5] w-full flex-shrink-0 snap-center lg:aspect-auto lg:h-full"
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

        {/* Bordeaux is the sale voice across the whole site. */}
        {discount !== null && (
          <span className="accent-fill label-mono absolute left-3 top-3 z-10 rounded-[2px] px-2 py-1 text-[11px]">
            &minus;{discount}%
          </span>
        )}

        {count > 1 && (
          <>
            <span className="label-mono absolute bottom-3 right-3 z-10 rounded-[2px] bg-white/90 px-2 py-1 text-[11px] tabular-nums backdrop-blur-sm">
              {current + 1}/{count}
            </span>

            <button
              onClick={() => go(current - 1)}
              aria-label="Vorige afbeelding"
              className="absolute left-3 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-foreground shadow-[0_1px_8px_rgba(0,0,0,0.08)] backdrop-blur-sm transition-transform duration-200 hover:scale-[1.06] active:scale-95 lg:flex"
            >
              <Arrow dir="left" />
            </button>
            <button
              onClick={() => go(current + 1)}
              aria-label="Volgende afbeelding"
              className="absolute right-3 top-1/2 z-10 hidden h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-foreground shadow-[0_1px_8px_rgba(0,0,0,0.08)] backdrop-blur-sm transition-transform duration-200 hover:scale-[1.06] active:scale-95 lg:flex"
            >
              <Arrow dir="right" />
            </button>
          </>
        )}
      </div>

      {/* Thumbnails, under the photo. */}
      {count > 1 && (
        <div
          ref={thumbsRef}
          className="scrollbar-hide flex gap-2 overflow-x-auto"
          role="tablist"
          aria-label="Afbeeldingen"
        >
          {images.map((img, i) => (
            <button
              key={img.id}
              type="button"
              role="tab"
              onClick={() => go(i)}
              aria-label={`Afbeelding ${i + 1} van ${count}`}
              aria-selected={i === current}
              className={`relative aspect-square w-[58px] flex-shrink-0 overflow-hidden rounded-[3px] bg-surface transition-[opacity,box-shadow] duration-200 sm:w-[66px] ${
                i === current
                  ? "opacity-100 shadow-[inset_0_0_0_1.5px_var(--color-foreground)]"
                  : "opacity-55 hover:opacity-100"
              }`}
            >
              <Image
                src={img.thumbnail}
                alt=""
                fill
                sizes="66px"
                className="object-cover"
              />
            </button>
          ))}
        </div>
      )}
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
