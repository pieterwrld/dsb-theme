/**
 * Behaviour of the sections the homepage and the product page share:
 *
 *   · the brand filter over a product rail (FilteredRail.tsx): a chip swaps
 *     the rail for a fresh one holding that brand's cards — fast feedback
 *     (180ms fade), the scroll back at the start, like the remount on the
 *     storefront;
 *   · the FAQ (Faq.tsx): one answer open at a time, and /#faq-<id> opens its
 *     answer on arrival.
 *
 * Plain ES2020; carousels come from core.js (DSBUtil.initCarousels).
 */
(() => {
  "use strict";

  /* ---------------------------------------------------------------------- */
  /* Brand filter                                                            */
  /* ---------------------------------------------------------------------- */

  const CHIP_ON =
    "shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-[11.5px] font-semibold uppercase tracking-[0.12em] transition-colors duration-200 border-[#0a0a0a] bg-[#0a0a0a] text-white";
  const CHIP_OFF =
    "shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-[11.5px] font-semibold uppercase tracking-[0.12em] transition-colors duration-200 border-[var(--color-border-custom)] bg-white text-[var(--color-muted)] hover:border-[#0a0a0a]/35 hover:text-[#0a0a0a]";
  const COUNT_ON = "ml-2 font-mono text-[10px] text-white/45";
  const COUNT_OFF = "ml-2 font-mono text-[10px] text-[var(--color-muted)]/60";

  function initFilteredRail(group) {
    const section = group.closest("section");
    const data = section && section.querySelector("script[data-filtered-rail]");
    let body = section && section.querySelector("[data-rail-body]");
    if (!data || !body) return;

    let brands = [];
    try {
      brands = JSON.parse(data.textContent || "{}").brands || [];
    } catch {
      return;
    }

    const root = body.querySelector("[data-carousel]");
    const rail = root && root.querySelector("[data-rail]");
    if (!rail) return;

    /* Every card, once, in the rail's order; brands[i] is card i's brand. */
    const slides = Array.from(rail.children, (el) => el.cloneNode(true));

    /* The carousel as the server printed it, without its cards: each filter
       change starts from this, so the controls, the thumb and the scroll
       position are measured afresh. */
    const shell = root.cloneNode(true);
    shell.removeAttribute("data-ready");
    shell.querySelector("[data-rail]").replaceChildren();
    const controls = shell.querySelector("[data-rail-controls]");
    if (controls) controls.hidden = true;
    const prev = shell.querySelector("[data-rail-prev]");
    if (prev) prev.disabled = true;
    const next = shell.querySelector("[data-rail-next]");
    if (next) next.disabled = false;
    const thumb = shell.querySelector("[data-rail-thumb]");
    if (thumb) {
      thumb.removeAttribute("style");
      thumb.classList.add("transition-transform");
    }

    const chips = Array.from(group.querySelectorAll("[data-brand-chip]"));
    let active = "";

    const select = (brand) => {
      if (brand === active) return;
      active = brand;

      for (const chip of chips) {
        const on = (chip.dataset.brandChip || "") === active;
        chip.setAttribute("aria-pressed", on ? "true" : "false");
        chip.className = on ? CHIP_ON : CHIP_OFF;
        const count = chip.querySelector("span");
        if (count) count.className = on ? COUNT_ON : COUNT_OFF;
      }

      const fresh = shell.cloneNode(true);
      const track = fresh.querySelector("[data-rail]");
      slides.forEach((slide, i) => {
        if (!active || brands[i] === active) track.appendChild(slide.cloneNode(true));
      });

      /* A new element, so the fade-in runs again. */
      const nextBody = body.cloneNode(false);
      nextBody.appendChild(fresh);
      body.replaceWith(nextBody);
      body = nextBody;
      if (window.DSBUtil && window.DSBUtil.initCarousels) window.DSBUtil.initCarousels(nextBody);
    };

    for (const chip of chips) {
      chip.addEventListener("click", () => select(chip.dataset.brandChip || ""));
    }
  }

  /* ---------------------------------------------------------------------- */
  /* FAQ                                                                     */
  /* ---------------------------------------------------------------------- */

  const ITEM_ON =
    "overflow-hidden rounded-[14px] border transition-colors duration-400 border-[var(--color-accent)]/35 bg-[var(--color-accent-bg)]";
  const ITEM_OFF =
    "overflow-hidden rounded-[14px] border transition-colors duration-400 border-[var(--color-border-custom)] bg-white hover:border-[#0a0a0a]/20";
  const Q_ON =
    "flex-1 text-[13.5px] font-semibold leading-snug transition-colors md:text-[14.5px] text-[var(--color-accent)]";
  const Q_OFF = "flex-1 text-[13.5px] font-semibold leading-snug transition-colors md:text-[14.5px] text-[#0a0a0a]";
  const ICON_ON =
    "grid h-7 w-7 shrink-0 place-items-center rounded-full transition-all duration-400 rotate-45 bg-[var(--color-accent)] text-white";
  const ICON_OFF =
    "grid h-7 w-7 shrink-0 place-items-center rounded-full transition-all duration-400 border border-[var(--color-border-custom)] text-[#0a0a0a]";

  function initFaq(list) {
    const items = Array.from(list.querySelectorAll("[data-faq-item]"));
    if (!items.length) return;

    const paint = (item, open) => {
      item.className = open ? ITEM_ON : ITEM_OFF;
      const toggle = item.querySelector("[data-faq-toggle]");
      if (toggle) toggle.setAttribute("aria-expanded", open ? "true" : "false");
      const q = item.querySelector("[data-faq-q]");
      if (q) q.className = open ? Q_ON : Q_OFF;
      const icon = item.querySelector("[data-faq-icon]");
      if (icon) icon.className = open ? ICON_ON : ICON_OFF;
      const panel = item.querySelector(".acc-panel");
      if (panel) panel.dataset.open = open ? "true" : "false";
    };

    /* One answer open at a time; null closes them all. */
    const openOnly = (target) => items.forEach((item) => paint(item, item === target));

    for (const item of items) {
      const toggle = item.querySelector("[data-faq-toggle]");
      if (!toggle) continue;
      toggle.addEventListener("click", () => {
        openOnly(toggle.getAttribute("aria-expanded") === "true" ? null : item);
      });
    }

    /* A link from the footer lands on #faq-<id>: open that answer rather
       than leaving the visitor staring at a closed row. */
    const sync = () => {
      const id = window.location.hash.replace(/^#faq-/, "");
      if (!id || id.startsWith("#")) return;
      const item = items.find((el) => el.dataset.faqItem === id);
      if (!item) return;
      openOnly(item);
      const reduce = window.DSBUtil && window.DSBUtil.reducedMotion && window.DSBUtil.reducedMotion();
      requestAnimationFrame(() => item.scrollIntoView({ block: "center", behavior: reduce ? "auto" : "smooth" }));
    };
    sync();
    window.addEventListener("hashchange", sync);
  }

  const boot = () => {
    document.querySelectorAll("[data-brand-filter]").forEach(initFilteredRail);
    document.querySelectorAll("[data-faq]").forEach(initFaq);
  };
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();
})();
