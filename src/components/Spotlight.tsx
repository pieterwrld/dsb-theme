"use client";

import Image from "next/image";
import Link from "next/link";
import { useEffect, useRef } from "react";
import { CUTOFF_LABEL, RETURN_DAYS } from "@/lib/commerce";

export interface SpotlightProduct {
  image: string;
  brand: string;
  name: string;
  href: string;
  price: string;
  original: string | null;
  discount: number | null;
  /** Sizes the API reports as in stock. Null when the model has no sizes. */
  sizeCount: number | null;
  inStock: boolean;
}

export function Spotlight({ product }: { product: SpotlightProduct }) {
  const track = useRef<HTMLDivElement>(null);
  const stage = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const t = track.current;
    const s = stage.current;
    if (!t || !s) return;

    /* Reduced motion gets the finished frame, not the journey. */
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      s.style.setProperty("--p", "1");
      return;
    }

    let raf = 0;
    const measure = () => {
      raf = 0;
      const r = t.getBoundingClientRect();
      const span = r.height - window.innerHeight;
      const p = span > 0 ? Math.min(1, Math.max(0, -r.top / span)) : 0;
      s.style.setProperty("--p", p.toFixed(4));
    };
    const onScroll = () => {
      if (!raf) raf = requestAnimationFrame(measure);
    };

    measure();
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll);

    /* Parallax belongs to a mouse, not a thumb: on touch the same handler
       would fight the scroll it is riding on. */
    const fine = window.matchMedia("(pointer: fine)").matches;
    const onMove = (e: PointerEvent) => {
      const r = s.getBoundingClientRect();
      s.style.setProperty(
        "--px",
        ((e.clientX - r.left) / r.width - 0.5).toFixed(3)
      );
      s.style.setProperty(
        "--py",
        ((e.clientY - r.top) / r.height - 0.5).toFixed(3)
      );
    };
    if (fine) s.addEventListener("pointermove", onMove);

    return () => {
      window.removeEventListener("scroll", onScroll);
      window.removeEventListener("resize", onScroll);
      if (fine) s.removeEventListener("pointermove", onMove);
      if (raf) cancelAnimationFrame(raf);
    };
  }, []);

  /* Four facts arranged around the model, each read off the API or stated
     everywhere else on the site. Nothing invented to fill the layout. */
  const calls = [
    {
      label: "Op voorraad",
      sub:
        product.sizeCount && product.sizeCount > 0
          ? `${product.sizeCount} ${product.sizeCount === 1 ? "maat" : "maten"} direct leverbaar`
          : "Klaar voor verzending",
      dot: product.inStock,
    },
    { label: "Gratis verzending", sub: "Geen minimumbedrag", dot: false },
    {
      label: "Morgen in huis",
      sub: `Besteld voor ${CUTOFF_LABEL}`,
      dot: false,
    },
    {
      label: `${RETURN_DAYS} dagen bedenktijd`,
      sub: "Ruilen of retourneren",
      dot: false,
    },
  ];

  return (
    <section className="relative bg-gradient-to-b from-white via-[var(--color-bg-off)] to-white">
      <div ref={track} className="h-[175vh] md:h-[205vh]">
        <div
          ref={stage}
          className="sticky top-0 flex h-[100svh] items-center overflow-hidden pt-16 md:pt-20"
        >
          {/* Depth without a second image: a soft warm pool behind the
              plate that opens as the sequence runs. A giant brand wordmark
              was tried here first — at four letters it ran clean off the
              stage and the photo covered what was left, so it read as a grey
              rectangle rather than a word. */}
          <span
            aria-hidden
            className="spot__glow pointer-events-none absolute right-[-10%] top-1/2 z-0 hidden h-[80vh] w-[70vw] -translate-y-1/2 rounded-[50%] lg:block"
          />

          {/* The plate is taller than the two text rows, and the leftover
              height is shared between them — so the rows must hug the middle
              line (self-end, self-start) instead of each centring in its own
              row, which opened a gap the size of a paragraph. */}
          <div className="shell relative z-10 grid w-full gap-6 lg:grid-cols-2 lg:grid-rows-[auto_auto] lg:items-stretch lg:gap-x-14 lg:gap-y-7">
            {/* Title */}
            <div className="lg:col-start-1 lg:row-start-1 lg:self-end">
              <p className="eyebrow eyebrow-rule mb-3 text-[var(--color-muted)]">
                Uitgelicht
              </p>
              <p className="label-mono mb-2 text-[var(--color-muted)]">
                {product.brand}
              </p>
              <h2 className="display display-md text-[#0a0a0a]">
                {product.name}
              </h2>
            </div>

            {/* Plate. A framed photograph, not a cut-out: the catalogue's
                shots are real packing-table photos, so presenting them as
                floating objects would only expose their backgrounds. */}
            <div className="spot__plate relative lg:col-start-2 lg:row-span-2 lg:row-start-1">
              <div className="relative h-[clamp(200px,34vh,360px)] w-full overflow-hidden rounded-[20px] bg-[var(--color-surface)] shadow-[0_26px_60px_-28px_rgba(10,10,10,0.45)] lg:h-[clamp(360px,54vh,520px)]">
                <Image
                  src={product.image}
                  alt={`${product.brand} ${product.name}`}
                  fill
                  sizes="(max-width: 1024px) 92vw, 44vw"
                  className="object-cover"
                />
              </div>
              {product.discount !== null && (
                <span className="num absolute -top-2.5 left-4 rounded-full bg-[var(--color-accent)] px-2.5 py-1 text-[11px] font-bold text-white">
                  −{product.discount}%
                </span>
              )}
            </div>

            {/* Facts + payoff */}
            <div className="lg:col-start-1 lg:row-start-2 lg:self-start">
              <div className="grid grid-cols-2 gap-x-5 gap-y-4 border-t border-[var(--color-border-custom)] pt-5">
                {calls.map((c, i) => (
                  <div
                    key={c.label}
                    className="spot__call"
                    style={{ "--i": i } as React.CSSProperties}
                  >
                    <span
                      aria-hidden
                      className="spot__rule mb-2 block h-px w-8 bg-[#0a0a0a]"
                    />
                    <p className="flex items-center gap-1.5 text-[12px] font-bold uppercase tracking-[0.07em] text-[#0a0a0a]">
                      {c.dot && (
                        <span className="pulse-dot h-1.5 w-1.5 shrink-0 rounded-full bg-[var(--color-success)]" />
                      )}
                      {c.label}
                    </p>
                    <p className="mt-0.5 text-[11.5px] leading-snug text-[var(--color-muted)]">
                      {c.sub}
                    </p>
                  </div>
                ))}
              </div>

              <div className="spot__buy mt-7 flex flex-wrap items-center gap-x-5 gap-y-3">
                <p className="flex items-baseline gap-2.5">
                  <span className="price-xl text-[28px] font-bold text-[#0a0a0a]">
                    {product.price}
                  </span>
                  {product.original && (
                    <span className="price-xl text-[15px] text-[var(--color-muted)] line-through">
                      {product.original}
                    </span>
                  )}
                </p>

                <Link href={product.href} className="btn btn--lg btn-accent">
                  Bekijk dit model
                  <span className="btn__badge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                      <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                    </svg>
                  </span>
                </Link>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
