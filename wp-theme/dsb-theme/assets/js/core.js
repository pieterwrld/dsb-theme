/**
 * Core behaviour, on every page: scroll reveals (ScrollReveal.tsx) and the
 * product rails (Carousel.tsx). Plain ES2020, no dependencies.
 *
 * Also defines window.DSBUtil — tiny helpers the area scripts share
 * (money formatting, escaping, a debounced frame scheduler).
 */
(() => {
  "use strict";

  /* ---------------------------------------------------------------------- */
  /* Shared helpers                                                          */
  /* ---------------------------------------------------------------------- */

  const esc = (s) =>
    String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

  /** "1.299,95" from minor units. */
  const money = (minor, unit = 2) =>
    (Number(minor || 0) / Math.pow(10, unit)).toLocaleString("nl-NL", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });

  /** Fills {placeholders} from the configuration, like dsb_fill(). */
  const fill = (template, extra = {}) => {
    const cfg = (window.DSB && window.DSB.cfg) || {};
    const c = cfg.commerce || {};
    const min = Number(c.delivery_min_days || 1);
    const max = Math.max(Number(c.delivery_max_days || 2), min);
    const list = (c.payment_methods || []).filter(Boolean);
    const vars = {
      cutoff: c.cutoff || "17:30",
      delivery_min: String(min),
      delivery_max: String(max),
      delivery_range: min === max ? String(min) : `${min}–${max}`,
      return_days: String(c.return_days ?? 14),
      customers: String(c.customers_served ?? ""),
      email: (cfg.contact && cfg.contact.email) || "",
      payment_methods: list.length <= 1 ? list[0] || "" : `${list.slice(0, -1).join(", ")} en ${list[list.length - 1]}`,
      ...extra,
    };
    return String(template || "").replace(/\{([a-z_]+)\}/g, (m, k) => (k in vars ? String(vars[k]) : m));
  };

  const reducedMotion = () => window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  window.DSBUtil = { esc, money, fill, reducedMotion };

  /* ---------------------------------------------------------------------- */
  /* Scroll reveal                                                           */
  /* ---------------------------------------------------------------------- */

  const REVEAL = ".reveal, .reveal-quiet, .reveal-clip, .reveal-wipe";

  function initReveal() {
    if (reducedMotion() || !("IntersectionObserver" in window)) return;
    const root = document.documentElement;
    root.classList.add("js-reveal");
    const show = (el) => el.classList.add("is-visible");

    const io = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting || entry.boundingClientRect.top < 0) {
            show(entry.target);
            io.unobserve(entry.target);
          }
        }
      },
      { rootMargin: "0px 0px -64px 0px", threshold: 0 }
    );

    const seen = new WeakSet();
    const scan = () => {
      document.querySelectorAll(REVEAL).forEach((el) => {
        if (seen.has(el) || el.classList.contains("is-visible")) return;
        seen.add(el);
        io.observe(el);
      });
    };
    scan();
    new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });

    // Safety net: anything at or above the fold is revealed regardless.
    const sweep = () => {
      document.querySelectorAll(REVEAL).forEach((el) => {
        if (el.classList.contains("is-visible")) return;
        if (el.getBoundingClientRect().top < window.innerHeight - 40) {
          show(el);
          io.unobserve(el);
        }
      });
    };
    window.addEventListener("scroll", sweep, { passive: true });
  }

  /* ---------------------------------------------------------------------- */
  /* Carousel                                                                */
  /* ---------------------------------------------------------------------- */

  function initCarousel(root) {
    if (root.dataset.ready) return;
    root.dataset.ready = "1";
    const rail = root.querySelector("[data-rail]");
    const controls = root.querySelector("[data-rail-controls]");
    const prev = root.querySelector("[data-rail-prev]");
    const next = root.querySelector("[data-rail-next]");
    const seek = root.querySelector("[data-rail-seek]");
    const thumbEl = root.querySelector("[data-rail-thumb]");
    if (!rail) return;

    let thumb = 1;
    let frame = 0;
    let dragging = false;

    const read = () => {
      const max = rail.scrollWidth - rail.clientWidth;
      thumb = rail.scrollWidth > 0 ? Math.min(1, rail.clientWidth / rail.scrollWidth) : 1;
      const progress = max > 2 ? Math.min(1, Math.max(0, rail.scrollLeft / max)) : 0;
      const scrollable = thumb < 0.999;
      if (controls) controls.hidden = !scrollable;
      if (prev) prev.disabled = rail.scrollLeft < 4;
      if (next) next.disabled = max - rail.scrollLeft < 4;
      if (thumbEl) {
        thumbEl.style.width = `${thumb * 100}%`;
        thumbEl.style.transform = `translateX(${progress * (100 / Math.max(thumb, 0.001) - 100)}%)`;
      }
    };

    const schedule = () => {
      if (frame) return;
      frame = requestAnimationFrame(() => {
        frame = 0;
        read();
      });
    };

    /** One press moves by as many whole cards as currently fit. */
    const page = (dir) => {
      const a = rail.children[0];
      const b = rail.children[1];
      const pitch = a && b ? b.offsetLeft - a.offsetLeft : a ? a.offsetWidth + 14 : rail.clientWidth;
      const perView = Math.max(1, Math.floor(rail.clientWidth / pitch));
      rail.scrollBy({ left: dir * pitch * perView, behavior: "smooth" });
    };

    const seekTo = (clientX, smooth) => {
      const bar = seek.getBoundingClientRect();
      const free = 1 - thumb;
      if (free <= 0) return;
      const raw = (clientX - bar.left) / bar.width;
      const p = Math.min(1, Math.max(0, (raw - thumb / 2) / free));
      rail.scrollTo({ left: p * (rail.scrollWidth - rail.clientWidth), behavior: smooth ? "smooth" : "instant" });
    };

    prev && prev.addEventListener("click", () => page(-1));
    next && next.addEventListener("click", () => page(1));
    if (seek) {
      seek.addEventListener("pointerdown", (e) => {
        seek.setPointerCapture(e.pointerId);
        dragging = true;
        if (thumbEl) thumbEl.classList.remove("transition-transform");
        seekTo(e.clientX, true);
      });
      seek.addEventListener("pointermove", (e) => dragging && seekTo(e.clientX, false));
      const up = (e) => {
        if (seek.hasPointerCapture(e.pointerId)) seek.releasePointerCapture(e.pointerId);
        dragging = false;
        if (thumbEl) thumbEl.classList.add("transition-transform");
      };
      seek.addEventListener("pointerup", up);
      seek.addEventListener("pointercancel", up);
    }

    rail.addEventListener("scroll", schedule, { passive: true });
    if ("ResizeObserver" in window) {
      const ro = new ResizeObserver(schedule);
      ro.observe(rail);
      if (rail.firstElementChild) ro.observe(rail.firstElementChild);
    } else {
      window.addEventListener("resize", schedule);
    }
    read();
  }

  /** Area scripts call this after inserting rails (e.g. a filtered rail). */
  window.DSBUtil.initCarousels = (scope = document) => scope.querySelectorAll("[data-carousel]").forEach(initCarousel);

  /* ---------------------------------------------------------------------- */
  /* Admin bar                                                               */
  /* ---------------------------------------------------------------------- */

  /* At 600px and below WordPress lets a logged-in editor's admin bar scroll
     away with the page. Fixed drawers start under whatever part of it is on
     screen (--dsb-admin-bar-now, wp-base.css), so their close buttons are
     never hidden behind it. Guests have no admin bar: nothing runs. */
  function initAdminBar() {
    const bar = document.getElementById("wpadminbar");
    if (!bar) return;
    const root = document.documentElement;
    let queued = false;
    const set = () => {
      queued = false;
      root.style.setProperty("--dsb-admin-bar-now", `${Math.max(0, Math.round(bar.getBoundingClientRect().bottom))}px`);
    };
    const schedule = () => {
      if (!queued) {
        queued = true;
        requestAnimationFrame(set);
      }
    };
    set();
    window.addEventListener("scroll", schedule, { passive: true });
    window.addEventListener("resize", schedule);
  }

  const boot = () => {
    initReveal();
    window.DSBUtil.initCarousels();
    initAdminBar();
  };
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();
})();
