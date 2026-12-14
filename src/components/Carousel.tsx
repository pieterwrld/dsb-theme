"use client";

import {
  useCallback,
  useEffect,
  useRef,
  useState,
  type CSSProperties,
  type PointerEvent as ReactPointerEvent,
  type ReactNode,
} from "react";

interface CarouselProps {
  children: ReactNode;
  /**
   * Columns across the shell's CONTENT width, per breakpoint — not across the
   * wider bled track. A fraction leaves that much of the next card peeking.
   */
  cols?: { base?: number; sm?: number; lg?: number };
  dark?: boolean;
  className?: string;
}

export function Carousel({
  children,
  cols,
  dark = false,
  className = "",
}: CarouselProps) {
  const ref = useRef<HTMLDivElement>(null);
  const frame = useRef(0);
  const [progress, setProgress] = useState(0);
  /** Visible fraction of the track, 0–1 — the thumb's true width. */
  const [thumb, setThumb] = useState(0);
  const [atStart, setAtStart] = useState(true);
  const [atEnd, setAtEnd] = useState(false);
  const [dragging, setDragging] = useState(false);

  const read = useCallback(() => {
    const el = ref.current;
    if (!el) return;
    const max = el.scrollWidth - el.clientWidth;
    setThumb(
      el.scrollWidth > 0 ? Math.min(1, el.clientWidth / el.scrollWidth) : 1
    );
    setProgress(max > 2 ? Math.min(1, Math.max(0, el.scrollLeft / max)) : 0);
    setAtStart(el.scrollLeft < 4);
    setAtEnd(max - el.scrollLeft < 4);
  }, []);

  /* One read per frame. Scroll fires far more often than the bar can usefully
     change, and every read touches layout. */
  const schedule = useCallback(() => {
    if (frame.current) return;
    frame.current = requestAnimationFrame(() => {
      frame.current = 0;
      read();
    });
  }, [read]);

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    read();
    el.addEventListener("scroll", schedule, { passive: true });
    const ro = new ResizeObserver(schedule);
    ro.observe(el);
    if (el.firstElementChild) ro.observe(el.firstElementChild);
    return () => {
      el.removeEventListener("scroll", schedule);
      ro.disconnect();
      if (frame.current) cancelAnimationFrame(frame.current);
    };
  }, [read, schedule]);

  /** One press moves by as many whole cards as currently fit. */
  const page = (dir: 1 | -1) => {
    const el = ref.current;
    if (!el) return;
    const a = el.children[0] as HTMLElement | undefined;
    const b = el.children[1] as HTMLElement | undefined;
    const pitch =
      a && b
        ? b.offsetLeft - a.offsetLeft
        : a
          ? a.offsetWidth + 14
          : el.clientWidth;
    const perView = Math.max(1, Math.floor(el.clientWidth / pitch));
    el.scrollBy({ left: dir * pitch * perView, behavior: "smooth" });
  };

  /* The bar is a scrollbar, not a readout: pressing or dragging it seeks, so
     the cards keep up with the thumb instead of the thumb reporting after. */
  const seekTo = (clientX: number, bar: DOMRect, smooth: boolean) => {
    const el = ref.current;
    if (!el) return;
    const free = 1 - thumb;
    if (free <= 0) return;
    const raw = (clientX - bar.left) / bar.width;
    const p = Math.min(1, Math.max(0, (raw - thumb / 2) / free));
    el.scrollTo({
      left: p * (el.scrollWidth - el.clientWidth),
      behavior: smooth ? "smooth" : "instant",
    });
  };

  const onDown = (e: ReactPointerEvent<HTMLDivElement>) => {
    e.currentTarget.setPointerCapture(e.pointerId);
    setDragging(true);
    seekTo(e.clientX, e.currentTarget.getBoundingClientRect(), true);
  };

  const onMove = (e: ReactPointerEvent<HTMLDivElement>) => {
    if (!dragging) return;
    seekTo(e.clientX, e.currentTarget.getBoundingClientRect(), false);
  };

  const onUp = (e: ReactPointerEvent<HTMLDivElement>) => {
    if (e.currentTarget.hasPointerCapture(e.pointerId)) {
      e.currentTarget.releasePointerCapture(e.pointerId);
    }
    setDragging(false);
  };

  const style: CSSProperties = {};
  const vars = style as Record<string, string>;
  if (cols?.base !== undefined) vars["--cols"] = String(cols.base);
  if (cols?.sm !== undefined) vars["--cols-sm"] = String(cols.sm);
  if (cols?.lg !== undefined) vars["--cols-lg"] = String(cols.lg);

  const scrollable = thumb < 0.999;

  const arrow = `grid h-11 w-11 place-items-center rounded-full border transition-all duration-300 disabled:opacity-25 disabled:cursor-not-allowed ${
    dark
      ? "border-white/25 text-white hover:enabled:bg-white hover:enabled:text-[#0a0a0a] hover:enabled:border-transparent"
      : "border-[var(--color-border-custom)] text-[#0a0a0a] hover:enabled:bg-[#0a0a0a] hover:enabled:text-white hover:enabled:border-transparent"
  }`;

  return (
    <div className={className}>
      <div ref={ref} className="rail scrollbar-hide" style={style}>
        {Array.isArray(children)
          ? children.map((child, i) => <div key={i}>{child}</div>)
          : children}
      </div>

      {/* Controls. The row keeps its height whether or not it has contents,
          so a rail that turns out to fit does not shift the page. */}
      <div className="mt-8 flex h-11 items-center gap-5">
        {scrollable && (
          <>
            <div className="flex gap-2.5">
              <button
                onClick={() => page(-1)}
                disabled={atStart}
                aria-label="Vorige"
                className={arrow}
              >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <path d="M19 12H5M11 18l-6-6 6-6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </button>
              <button
                onClick={() => page(1)}
                disabled={atEnd}
                aria-label="Volgende"
                className={arrow}
              >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </button>
            </div>

            <div
              className="rail-seek relative flex-1 py-3"
              onPointerDown={onDown}
              onPointerMove={onMove}
              onPointerUp={onUp}
              onPointerCancel={onUp}
            >
              <div
                className={`relative h-[2px] overflow-hidden rounded-full ${
                  dark ? "bg-white/15" : "bg-[var(--color-surface-2)]"
                }`}
              >
                <span
                  className={`absolute inset-y-0 left-0 rounded-full bg-[var(--color-accent)] ${
                    dragging ? "" : "transition-transform duration-150"
                  }`}
                  style={{
                    width: `${thumb * 100}%`,
                    transform: `translateX(${progress * (100 / Math.max(thumb, 0.001) - 100)}%)`,
                  }}
                />
              </div>
            </div>
          </>
        )}
      </div>
    </div>
  );
}
