"use client";

import { useEffect } from "react";

/**
 * Mounted once. Observes every `.reveal` / `.reveal-clip` element on the page —
 * including ones that mount later — so server components only need the class.
 *
 * The `js-reveal` flag on <html> is what arms the hidden state in CSS: without
 * this script the content simply renders, it never sits at opacity 0.
 */
export function ScrollReveal() {
  useEffect(() => {
    const root = document.documentElement;

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

    root.classList.add("js-reveal");

    const show = (el: Element) => el.classList.add("is-visible");

    const io = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          // Reveal on entry, and also rescue anything already scrolled past —
          // fast scrolling can coalesce callbacks and skip the entry event.
          if (entry.isIntersecting || entry.boundingClientRect.top < 0) {
            show(entry.target);
            io.unobserve(entry.target);
          }
        }
      },
      { rootMargin: "0px 0px -64px 0px", threshold: 0 }
    );

    const seen = new WeakSet<Element>();
    const scan = () => {
      document.querySelectorAll(".reveal, .reveal-quiet, .reveal-clip, .reveal-wipe").forEach((el) => {
        if (seen.has(el) || el.classList.contains("is-visible")) return;
        seen.add(el);
        io.observe(el);
      });
    };

    scan();
    const mo = new MutationObserver(scan);
    mo.observe(document.body, { childList: true, subtree: true });

    // Safety net: anything at or above the fold is revealed regardless.
    const sweep = () => {
      document.querySelectorAll(".reveal, .reveal-quiet, .reveal-clip, .reveal-wipe").forEach((el) => {
        if (el.classList.contains("is-visible")) return;
        if (el.getBoundingClientRect().top < window.innerHeight - 40) {
          show(el);
          io.unobserve(el);
        }
      });
    };
    window.addEventListener("scroll", sweep, { passive: true });

    return () => {
      io.disconnect();
      mo.disconnect();
      window.removeEventListener("scroll", sweep);
      root.classList.remove("js-reveal");
    };
  }, []);

  return null;
}
