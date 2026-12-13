"use client";

import { useCallback, useEffect, useRef, useState, type ReactNode } from "react";

interface CarouselProps {
  children: ReactNode;
  /** tailwind classes for each slide wrapper */
  slideClass?: string;
  dark?: boolean;
  className?: string;
}

export function Carousel({
  children,
  slideClass = "w-[72%] sm:w-[46%] lg:w-[25%]",
  dark = false,
  className = "",
}: CarouselProps) {
  const ref = useRef<HTMLDivElement>(null);
  const [progress, setProgress] = useState(0);
  const [atStart, setAtStart] = useState(true);
  const [atEnd, setAtEnd] = useState(false);

  const update = useCallback(() => {
    const el = ref.current;
    if (!el) return;
    const max = el.scrollWidth - el.clientWidth;
    const p = max > 2 ? el.scrollLeft / max : 0;
    setProgress(p);
    setAtStart(el.scrollLeft < 4);
    setAtEnd(max - el.scrollLeft < 4);
  }, []);

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    update();
    el.addEventListener("scroll", update, { passive: true });
    const ro = new ResizeObserver(update);
    ro.observe(el);
    return () => {
      el.removeEventListener("scroll", update);
      ro.disconnect();
    };
  }, [update]);

  const scrollBy = (dir: 1 | -1) => {
    const el = ref.current;
    if (!el) return;
    const first = el.firstElementChild as HTMLElement | null;
    const step = first ? first.offsetWidth + 14 : el.clientWidth * 0.8;
    el.scrollBy({ left: dir * step * (window.innerWidth >= 1024 ? 2 : 1), behavior: "smooth" });
  };

  const arrowBase = `grid h-11 w-11 place-items-center rounded-full border transition-all duration-300 disabled:opacity-25 disabled:cursor-not-allowed`;
  const arrowTheme = dark
    ? "border-white/25 text-white hover:enabled:bg-white hover:enabled:text-[#0a0a0a] hover:enabled:border-transparent"
    : "border-[var(--color-border-custom)] text-[#0a0a0a] hover:enabled:bg-[#0a0a0a] hover:enabled:text-white hover:enabled:border-transparent";

  return (
    <div className={className}>
      <div
        ref={ref}
        className="scrollbar-hide -mx-5 flex snap-x snap-mandatory gap-3.5 overflow-x-auto scroll-smooth px-5 md:-mx-8 md:px-8"
      >
        {Array.isArray(children)
          ? children.map((child, i) => (
              <div key={i} className={`shrink-0 snap-start ${slideClass}`}>
                {child}
              </div>
            ))
          : children}
      </div>

      {/* Controls */}
      <div className="mt-8 flex items-center gap-5">
        <div className="flex gap-2.5">
          <button
            onClick={() => scrollBy(-1)}
            disabled={atStart}
            aria-label="Vorige"
            className={`${arrowBase} ${arrowTheme}`}
          >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M19 12H5M11 18l-6-6 6-6" strokeLinecap="round" strokeLinejoin="round" />
            </svg>
          </button>
          <button
            onClick={() => scrollBy(1)}
            disabled={atEnd}
            aria-label="Volgende"
            className={`${arrowBase} ${arrowTheme}`}
          >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
            </svg>
          </button>
        </div>

        <div
          className={`relative h-[2px] flex-1 overflow-hidden rounded-full ${
            dark ? "bg-white/15" : "bg-[var(--color-surface-2)]"
          }`}
        >
          <span
            className="absolute inset-y-0 left-0 rounded-full bg-[var(--color-accent)] transition-[width,transform] duration-200"
            style={{
              width: "28%",
              transform: `translateX(${progress * (100 / 0.28 - 100)}%)`,
            }}
          />
        </div>
      </div>
    </div>
  );
}
