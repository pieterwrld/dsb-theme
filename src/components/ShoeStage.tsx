"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";

interface ShoeStageProps {
  /** Real catalogue size, straight from the API. Omitted when unknown. */
  modelCount?: number | null;
}

const CLIP = "/media/sneaker-turntable.mp4";
const POSTER = "/media/sneaker-turntable.webp";

/**
 * The turntable.
 *
 * A 500 KB clip, and not a byte of it is fetched until the section is about
 * to come into view — no `src` is set before then, so a visitor who never
 * scrolls this far downloads nothing. It replaces a WebGL build that cost
 * 726 KB of JavaScript and still had to run a render loop; this costs the
 * decoder, which the device does in hardware, and stops the moment the
 * section leaves the screen.
 *
 * The clip was keyed onto pure white and is composited with multiply, so the
 * white falls away against whatever the section's surface is and the shoe
 * carries no box. That is why the surface behind it must stay light: multiply
 * over a dark field would swallow the shoe.
 *
 * Reduced motion gets the poster frame and no video at all.
 */
export function ShoeStage({ modelCount }: ShoeStageProps) {
  const hostRef = useRef<HTMLDivElement>(null);
  const videoRef = useRef<HTMLVideoElement>(null);
  const inView = useRef(false);
  const [armed, setArmed] = useState(false);

  useEffect(() => {
    const host = hostRef.current;
    if (!host) return;

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

    const io = new IntersectionObserver(
      ([entry]) => {
        inView.current = entry.isIntersecting;
        if (entry.isIntersecting) {
          setArmed(true);
          /* On a return visit the src is already attached, so this starts it
             again straight away. The first time through it is too early — the
             effect below picks that up. */
          videoRef.current?.play().catch(() => {});
        } else {
          videoRef.current?.pause();
        }
      },
      { rootMargin: "200px 0px", threshold: 0.15 }
    );

    io.observe(host);
    return () => io.disconnect();
  }, []);

  /* Arming only attaches the src; the element has nothing to play until the
     first frames land, and calling play() before that rejects and leaves the
     poster up for good. So it is tried once the src exists and again on
     canplay, which is the event that says there is something to show. */
  useEffect(() => {
    if (!armed) return;
    const v = videoRef.current;
    if (!v) return;

    const go = () => {
      /* play() also rejects where a browser refuses autoplay even muted. The
         poster stays up and nothing is logged at the user. */
      if (inView.current) v.play().catch(() => {});
    };

    go();
    v.addEventListener("canplay", go);
    return () => v.removeEventListener("canplay", go);
  }, [armed]);

  return (
    <section className="relative overflow-hidden bg-[var(--color-bg-off)] py-20 md:py-28">
      {/* One soft pool of light behind the object, so a shoe with no backdrop
          has something to sit against on an off-white field. */}
      <div
        aria-hidden
        className="pointer-events-none absolute left-1/2 top-1/2 h-[560px] w-[560px] -translate-x-1/2 -translate-y-1/2 rounded-full opacity-[0.7] md:left-[66%] md:h-[760px] md:w-[760px]"
        style={{
          background:
            "radial-gradient(circle, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0) 68%)",
        }}
      />

      <div className="shell relative">
        <div className="grid items-center gap-10 lg:grid-cols-[0.78fr_1.22fr] lg:gap-14">
          <div className="reveal-quiet order-2 lg:order-1">
            <h2 className="display display-lg text-[#0a0a0a]">
              Van <span className="tone-em">elke kant</span> bekeken.
            </h2>
            <p className="mt-5 max-w-sm text-[14.5px] leading-relaxed text-[var(--color-muted)]">
              Bij elk model vind je meerdere foto&rsquo;s en precies de maten die
              er zijn. Zo weet je wat je krijgt voordat je bestelt.
            </p>

            {typeof modelCount === "number" && modelCount > 0 && (
              <p className="mt-7 flex items-baseline gap-2.5">
                <span className="num text-[30px] font-bold leading-none tracking-tight text-[#0a0a0a]">
                  {modelCount}
                </span>
                <span className="text-[12.5px] text-[var(--color-muted)]">
                  modellen in de collectie
                </span>
              </p>
            )}

            <Link
              href="/collectie/alle-producten"
              className="btn btn--lg btn-dark mt-8"
            >
              Shop de collectie
              <span className="btn__badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden>
                  <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </span>
            </Link>
          </div>

          <div
            className="reveal-quiet order-1 lg:order-2"
            style={{ "--reveal-delay": "120ms" } as React.CSSProperties}
          >
            <div
              ref={hostRef}
              className="relative mx-auto w-full max-w-[660px]"
              style={{ aspectRatio: "808 / 452" }}
            >
              {/* Sits behind the clip and reaches past the sole, so the shoe
                  is grounded without a shadow crossing the midsole. */}
              <div
                aria-hidden
                className="pointer-events-none absolute bottom-[1%] left-1/2 h-[22px] w-[46%] -translate-x-1/2 rounded-[50%] blur-[13px]"
                style={{ background: "rgba(10,10,10,0.17)" }}
              />
              <video
                ref={videoRef}
                src={armed ? CLIP : undefined}
                poster={POSTER}
                muted
                loop
                playsInline
                preload="none"
                disablePictureInPicture
                aria-label="Sneaker die langzaam ronddraait"
                role="img"
                className="shoe-clip absolute inset-0 h-full w-full object-contain"
              />
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
