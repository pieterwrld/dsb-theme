/**
 * Homepage behaviour: the turntable (ShoeStage.tsx). Everything else on the
 * homepage moves in CSS (hero entrance and shimmer, the lifestyle deal,
 * reveals) or in core.js / sections.js (rails, brand filter, FAQ).
 *
 * The clip carries preload="none": nothing is fetched until the section is
 * about to come into view. Safari needs `muted` and `playsInline` set as
 * properties and an explicit load() at readyState 0; iOS in Low Power Mode
 * refuses inline autoplay outright, so a refused play() reveals the
 * "Tik om te draaien" button — a tap is a user gesture, which always works.
 * Reduced motion keeps the poster frame and never plays.
 */
(() => {
  "use strict";

  function initShoeStage(host) {
    const video = host.querySelector("[data-shoe-clip]");
    if (!video) return;
    const tap = host.parentElement && host.parentElement.querySelector("[data-shoe-tap]");
    let inView = false;

    const needsTap = (on) => {
      if (tap) tap.hidden = !on;
    };

    const start = (force = false) => {
      if (!inView && !force) return;
      video.muted = true;
      video.playsInline = true;
      if (video.readyState === 0) video.load();
      const p = video.play();
      if (p && typeof p.then === "function") {
        p.then(
          () => needsTap(false),
          () => needsTap(true)
        );
      }
    };

    if (tap) tap.addEventListener("click", () => start(true));

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    if (!("IntersectionObserver" in window)) return;

    const retry = () => start();
    video.addEventListener("canplay", retry);
    video.addEventListener("loadeddata", retry);

    const io = new IntersectionObserver(
      ([entry]) => {
        inView = entry.isIntersecting;
        if (entry.isIntersecting) start();
        else video.pause();
      },
      { rootMargin: "200px 0px", threshold: 0.15 }
    );
    io.observe(host);
  }

  const boot = () => document.querySelectorAll("[data-shoe-host]").forEach(initShoeStage);
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();
})();
