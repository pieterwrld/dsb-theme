"use client";

import Link from "next/link";
import { useCallback, useEffect, useRef, useState } from "react";
import { fill } from "@/lib/config";
import { useStoreConfig } from "@/lib/config-context";

const CLIP = "/media/sneaker-turntable.mp4";
const POSTER = "/media/sneaker-turntable.webp";

/**
 * The turntable.
 *
 * 700 KB, and not a byte of it is fetched until the section is about to come
 * into view: `preload="none"` means the source sits on the element without
 * being loaded, and nothing asks for it until `start()` runs. It replaces a
 * WebGL build that cost 726 KB of JavaScript and still had to run a render
 * loop; this costs the decoder, which the device does in hardware, and stops
 * the moment the section leaves the screen.
 *
 * The clip is keyed onto pure white and composited with multiply, so the white
 * falls away against whatever the section's surface is and the shoe carries no
 * box. That is why the surface behind it must stay light: multiply over a dark
 * field would swallow the shoe.
 *
 * Three things Safari needs that Chromium does not, each learned the hard way
 * from a phone showing nothing but the poster:
 *
 *   · the source must be on the element from the start. Swapping `src` in
 *     on a later render leaves iOS with a media element that has had no
 *     resource selected, and `play()` rejects against it;
 *   · `muted` and `playsInline` have to be set as properties. React writes
 *     them as attributes, which Safari's autoplay gate does not always read;
 *   · a `preload="none"` element at readyState 0 has to be told to `load()`.
 *     Without it nothing fetches, so `canplay` never fires and the retry
 *     below has nothing to retry on.
 *
 * And one thing no site can talk its way past: iOS in Low Power Mode refuses
 * inline autoplay outright. So when `play()` is turned down the section says
 * so and offers a button — a tap is a user gesture, which is the one thing
 * that always works. Reduced motion gets the poster frame and no video.
 */
export function ShoeStage() {
  const cfg = useStoreConfig();
  const hostRef = useRef<HTMLDivElement>(null);
  const videoRef = useRef<HTMLVideoElement>(null);
  const inView = useRef(false);
  const [needsTap, setNeedsTap] = useState(false);

  const start = useCallback((force = false) => {
    const v = videoRef.current;
    if (!v || (!inView.current && !force)) return;

    v.muted = true;
    v.playsInline = true;
    if (v.readyState === 0) v.load();

    const p = v.play();
    if (p && typeof p.then === "function") {
      p.then(
        () => setNeedsTap(false),
        () => setNeedsTap(true)
      );
    }
  }, []);

  useEffect(() => {
    const host = hostRef.current;
    const v = videoRef.current;
    if (!host || !v) return;

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

    const retry = () => start();
    v.addEventListener("canplay", retry);
    v.addEventListener("loadeddata", retry);

    const io = new IntersectionObserver(
      ([entry]) => {
        inView.current = entry.isIntersecting;
        if (entry.isIntersecting) start();
        else v.pause();
      },
      { rootMargin: "200px 0px", threshold: 0.15 }
    );

    io.observe(host);
    return () => {
      io.disconnect();
      v.removeEventListener("canplay", retry);
      v.removeEventListener("loadeddata", retry);
    };
  }, [start]);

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

            {/* A catalogue size is a fact about the warehouse, not a reason
                to buy. These two are the reasons, and both are checkable
                against commerce.ts. */}
            <div className="mt-8 grid max-w-sm grid-cols-2 gap-x-5 gap-y-4 border-t border-[var(--color-border-custom)] pt-6">
              <div>
                <p className="text-[11px] font-bold uppercase tracking-[0.1em] text-[#0a0a0a]">
                  Vandaag verzonden
                </p>
                <p className="mt-1.5 text-[12.5px] leading-snug text-[var(--color-muted)]">
                  Voor {cfg.commerce.cutoff} besteld op werkdagen
                </p>
              </div>
              <div>
                <p className="text-[11px] font-bold uppercase tracking-[0.1em] text-[#0a0a0a]">
                  {fill(cfg.copy.delivery_window_short, cfg)}
                </p>
                <p className="mt-1.5 text-[12.5px] leading-snug text-[var(--color-muted)]">
                  Na verzending, met track &amp; trace
                </p>
              </div>
            </div>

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
                src={CLIP}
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

            {/* Under the stage, never over it: the shoe is the thing being
                sold, and a button across its midsole hides the part a buyer
                is looking at. */}
            {needsTap && (
              <button
                type="button"
                onClick={() => start(true)}
                className="shoe-tap mx-auto mt-4 flex w-fit items-center gap-2 rounded-full bg-[#0a0a0a] px-4 py-2.5 text-[12px] font-semibold text-white"
              >
                <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden>
                  <path d="M8 5v14l11-7z" />
                </svg>
                Tik om te draaien
              </button>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}
