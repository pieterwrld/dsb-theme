/**
 * The site header (Header.tsx): ink at the top of the page and white once
 * scrolled, Heren | Dames, the mobile drawer with its accordion groups, and
 * Escape for the desktop menu panels. Plain ES2020, no dependencies.
 *
 * Like the React component, one state object drives everything and render()
 * writes it to the markup, swapping the same class strings the component
 * swaps (they are spelled out below so Tailwind generates them).
 *
 * Talks to the rest of the site through two events:
 *  - "dsb:gender" on window: sent when the visitor picks a department here,
 *    followed when another part of the page (the collection filter) sends it;
 *  - "dsb:cart" on document (cart.js): keeps the cart button's label in step
 *    with the count cart.js writes into [data-cart-count].
 */
(() => {
  "use strict";

  const header = document.querySelector("[data-header]");
  if (!header) return;

  const GENDER_KEY = "dsb-gender";

  /* The class strings each state swaps, exactly as Header.tsx spells them. */
  const V = {
    header: {
      solid: "border-[var(--color-border-custom)] bg-white/95 shadow-[0_1px_30px_-10px_rgba(0,0,0,0.18)] backdrop-blur-xl",
      dark: "border-white/[0.07] bg-[#0a0a0a]",
    },
    ink: { solid: "text-[#0a0a0a]", dark: "text-white" },
    row: { scrolled: "h-[4.5rem]", top: "h-24" },
    logo: { scrolled: "h-12", top: "h-16" },
    nav: { scrolled: "pointer-events-none h-0 overflow-hidden opacity-0", top: "h-11 opacity-100" },
    link: {
      "solid-hi": "text-[var(--color-accent)] hover:text-[var(--color-accent-deep)]",
      "dark-hi": "text-[var(--color-accent-lift)] hover:text-white",
      solid: "text-[#0a0a0a] hover:text-[var(--color-muted)]",
      dark: "text-white/80 hover:text-white",
    },
    switchBox: {
      light: "bg-[var(--color-surface)] ring-1 ring-[var(--color-border-custom)]",
      dark: "bg-white/[0.08] ring-1 ring-white/15",
    },
    switchPill: { light: "bg-[#0a0a0a]", dark: "bg-white" },
    switchOption: {
      "on-dark": "text-[#0a0a0a]",
      "on-light": "text-white",
      "off-dark": "text-white/70 hover:text-white",
      "off-light": "text-[#0a0a0a]/60 hover:text-[#0a0a0a]",
    },
    drawer: { open: "pointer-events-auto", closed: "pointer-events-none" },
    scrim: { open: "opacity-100", closed: "opacity-0" },
    panel: { open: "translate-x-0", closed: "-translate-x-full" },
    plus: { open: "rotate-45", closed: "" },
  };

  const words = (s) => s.split(/\s+/).filter(Boolean);
  /** Puts the element in one variant: drops every other variant's classes, adds this one's. */
  const pick = (el, variants, key) => {
    if (!el) return;
    for (const k of Object.keys(variants)) if (k !== key) el.classList.remove(...words(variants[k]));
    el.classList.add(...words(variants[key]));
  };

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

  const row = $("[data-header-row]", header);
  const logo = $("[data-header-logo]", header);
  const logoBody = $("[data-logo-body]", header);
  const opener = $("[data-nav-open]", header);
  const wordmark = $("[data-header-wordmark]", header);
  const tools = $("[data-header-tools]", header);
  const desktopNav = $("[data-header-nav]", header);
  const topLinks = $$("[data-nav-top]", header);
  const menus = $$("[data-nav-menu]", header);
  const cartButton = $("[data-header-cart]", header);

  const drawer = $("[data-nav-drawer]");
  const scrim = drawer && $("[data-nav-scrim]", drawer);
  const panel = drawer && $("[data-nav-panel]", drawer);
  const closer = drawer && $("[data-nav-close]", drawer);

  const switches = $$("[data-gender-switch]");
  const lists = $$("[data-gender-list]");
  const genders = [...new Set(lists.map((l) => l.dataset.genderList))];
  const valid = (g) => typeof g === "string" && genders.includes(g);
  const visible = lists.find((l) => !l.hidden);

  const state = {
    scrolled: false,
    open: false,
    group: null,
    gender: visible ? visible.dataset.genderList : genders[0],
  };

  /* ---------------------------------------------------------------------- */
  /* Render                                                                  */
  /* ---------------------------------------------------------------------- */

  function renderGender(solid) {
    for (const list of lists) list.hidden = list.dataset.genderList !== state.gender;
    for (const sw of switches) {
      const tone = sw.hasAttribute("data-gender-follow") ? (solid ? "light" : "dark") : sw.dataset.genderTone || "dark";
      const options = $$("[data-gender-option]", sw);
      const at = Math.max(0, options.findIndex((b) => b.dataset.genderOption === state.gender));
      const pill = $("[data-gender-pill]", sw);
      pick(sw, V.switchBox, tone);
      pick(pill, V.switchPill, tone);
      if (pill) pill.style.transform = `translateX(${at * 100}%)`;
      options.forEach((b, i) => {
        b.setAttribute("aria-checked", String(i === at));
        pick(b, V.switchOption, `${i === at ? "on" : "off"}-${tone}`);
      });
    }
  }

  function renderGroups() {
    if (!drawer) return;
    for (const toggle of $$("[data-nav-toggle]", drawer)) {
      const key = toggle.dataset.navToggle;
      const open = key === state.group;
      const acc = drawer.querySelector(`[data-nav-acc="${CSS.escape(key)}"]`);
      toggle.setAttribute("aria-expanded", String(open));
      pick($("[data-nav-plus]", toggle), V.plus, open ? "open" : "closed");
      if (acc) {
        acc.dataset.open = String(open);
        // A folded group's tiles are out of reach, for the keyboard as for the eye.
        if (acc.firstElementChild) acc.firstElementChild.inert = !open;
      }
    }
  }

  function render() {
    const solid = state.scrolled || state.open;
    pick(header, V.header, solid ? "solid" : "dark");
    pick(row, V.row, state.scrolled ? "scrolled" : "top");
    pick(logo, V.logo, state.scrolled ? "scrolled" : "top");
    if (logoBody) logoBody.toggleAttribute("hidden", !solid);
    for (const el of [opener, wordmark, tools]) pick(el, V.ink, solid ? "solid" : "dark");
    pick(desktopNav, V.nav, state.scrolled ? "scrolled" : "top");
    for (const a of topLinks) pick(a, V.link, (solid ? "solid" : "dark") + (a.hasAttribute("data-highlight") ? "-hi" : ""));
    renderGender(solid);

    if (opener) opener.setAttribute("aria-expanded", String(state.open));
    if (!drawer) return;
    pick(drawer, V.drawer, state.open ? "open" : "closed");
    drawer.setAttribute("aria-hidden", String(!state.open));
    pick(scrim, V.scrim, state.open ? "open" : "closed");
    pick(panel, V.panel, state.open ? "open" : "closed");
    // Opening staggers the items in one after another; closing fades them together.
    for (const list of lists) {
      if (!drawer.contains(list)) continue;
      $$(":scope > [data-nav-item]", list).forEach((item, i) => {
        item.style.transitionDelay = `${state.open ? 90 + i * 40 : 0}ms`;
        item.style.opacity = state.open ? "1" : "0";
        item.style.transform = state.open ? "translateX(0)" : "translateX(-18px)";
      });
    }
    renderGroups();
  }

  /* ---------------------------------------------------------------------- */
  /* Scroll                                                                  */
  /* ---------------------------------------------------------------------- */

  const onScroll = () => {
    const scrolled = window.scrollY > 24;
    if (scrolled === state.scrolled) return;
    state.scrolled = scrolled;
    render();
  };

  /* ---------------------------------------------------------------------- */
  /* Department                                                              */
  /* ---------------------------------------------------------------------- */

  /** Heren | Dames: remembered for the visit (sessionStorage), announced to the page. */
  function chooseGender(g) {
    if (!valid(g)) return;
    state.gender = g;
    try {
      window.sessionStorage.setItem(GENDER_KEY, g);
    } catch {
      /* private mode: the choice simply lasts until the next page */
    }
    window.dispatchEvent(new CustomEvent("dsb:gender", { detail: g }));
    render();
  }

  for (const sw of switches) {
    sw.addEventListener("click", (e) => {
      const b = e.target.closest("[data-gender-option]");
      if (b) chooseGender(b.dataset.genderOption);
    });
  }

  // Another part of the page picked a department (the collection filter): follow it.
  window.addEventListener("dsb:gender", (e) => {
    const g = e.detail;
    if (valid(g) && g !== state.gender) {
      state.gender = g;
      render();
    }
  });

  /* ---------------------------------------------------------------------- */
  /* Drawer                                                                  */
  /* ---------------------------------------------------------------------- */

  let returnTo = null;

  /* The WordPress admin bar sits above everything; the drawer starts below it. */
  const adminBarBottom = () => {
    const bar = document.getElementById("wpadminbar");
    const bottom = bar ? Math.round(bar.getBoundingClientRect().bottom) : 0;
    return bottom > 0 ? `${bottom}px` : "";
  };

  function setOpen(open, { restoreFocus = true } = {}) {
    if (!drawer || state.open === open) return;
    state.open = open;
    if (open) {
      returnTo = document.activeElement instanceof HTMLElement ? document.activeElement : opener;
      drawer.style.top = adminBarBottom();
      drawer.inert = false;
    }
    document.body.style.overflow = open ? "hidden" : "";
    render();
    if (open) {
      if (closer) closer.focus({ preventScroll: true });
      return;
    }
    const inside = drawer.contains(document.activeElement);
    if (restoreFocus && (inside || document.activeElement === document.body)) {
      const target = returnTo && returnTo.isConnected ? returnTo : opener;
      if (target) target.focus({ preventScroll: true });
    }
    drawer.inert = true;
    returnTo = null;
  }

  /** Tab and Shift+Tab stay inside the open drawer (it is a modal dialog). */
  function trapFocus(e) {
    const focusables = $$("a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex='-1'])", panel).filter(
      (el) => !el.closest("[inert], [hidden]") && el.getClientRects().length > 0
    );
    if (!focusables.length) return;
    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const at = document.activeElement;
    if (e.shiftKey && (at === first || !panel.contains(at))) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && (at === last || !panel.contains(at))) {
      e.preventDefault();
      first.focus();
    }
  }

  if (drawer && opener) {
    opener.addEventListener("click", () => setOpen(true));
    closer && closer.addEventListener("click", () => setOpen(false));
    scrim && scrim.addEventListener("click", () => setOpen(false));
    drawer.addEventListener("click", (e) => {
      const toggle = e.target.closest("[data-nav-toggle]");
      if (toggle) {
        const key = toggle.dataset.navToggle;
        state.group = state.group === key ? null : key;
        renderGroups();
        return;
      }
      // Following a link closes the drawer, as on the storefront.
      if (e.target.closest("a[href]")) setOpen(false, { restoreFocus: false });
    });
    drawer.addEventListener("keydown", (e) => {
      if (e.key === "Tab" && state.open) trapFocus(e);
    });
    // The drawer only exists below 1024px; growing past it must not leave the page locked.
    const wide = window.matchMedia("(min-width: 1024px)");
    const onWide = (e) => e.matches && setOpen(false, { restoreFocus: false });
    if (wide.addEventListener) wide.addEventListener("change", onWide);
    // Back from the next page (bfcache): the drawer was closed on the way out.
    window.addEventListener("pageshow", (e) => e.persisted && setOpen(false, { restoreFocus: false }));
  }

  /* ---------------------------------------------------------------------- */
  /* Desktop menu panels: Escape                                             */
  /* ---------------------------------------------------------------------- */

  /* A panel opens on hover or focus (CSS). Escape folds it away until the
     pointer or the focus leaves its item, and puts focus on the item. */
  for (const menu of menus) {
    menu.addEventListener("mouseleave", () => menu.classList.remove("is-dismissed"));
    menu.addEventListener("focusout", (e) => {
      if (!menu.contains(e.relatedTarget)) menu.classList.remove("is-dismissed");
    });
  }

  window.addEventListener("keydown", (e) => {
    if (e.key !== "Escape") return;
    if (state.open) {
      setOpen(false);
      return;
    }
    const menu = menus.find((m) => m.contains(document.activeElement) || m.matches(":hover"));
    if (!menu) return;
    menu.classList.add("is-dismissed");
    const top = $("[data-nav-top]", menu);
    if (top && menu.contains(document.activeElement) && document.activeElement !== top) top.focus();
  });

  /* ---------------------------------------------------------------------- */
  /* Cart button label                                                       */
  /* ---------------------------------------------------------------------- */

  const cartLabel = (n) => (n > 0 ? `Winkelwagen openen, ${n} artikel${n === 1 ? "" : "en"}` : "Winkelwagen openen");
  document.addEventListener("dsb:cart", (e) => {
    const n = Number((e.detail && e.detail.items_count) || 0);
    if (cartButton) cartButton.setAttribute("aria-label", cartLabel(n));
  });

  /* ---------------------------------------------------------------------- */
  /* Boot                                                                    */
  /* ---------------------------------------------------------------------- */

  // A URL that carries ?g= wins (a shared link opens its department), then
  // the choice remembered for this visit.
  if (header.hasAttribute("data-gender-switchable")) {
    let stored = null;
    try {
      stored = window.sessionStorage.getItem(GENDER_KEY);
    } catch {
      /* private mode */
    }
    const chosen = [new URLSearchParams(window.location.search).get("g"), stored].find(valid);
    if (chosen) state.gender = chosen;
  }

  onScroll();
  render();
  window.addEventListener("scroll", onScroll, { passive: true });
})();
