/**
 * The search overlay (parts/search-overlay.php). The header's search button
 * ([data-search-open]) drops a mega-menu from the top: the brands as pills and
 * a grid of products. Typing filters the pills and fetches live results from
 * dsb-theme/v1/search, which returns the same product cards the grid uses — so
 * a result reads exactly like a product on a collection page, sale badge,
 * price and sold-out state included.
 *
 * Open/close, scroll lock and the focus trap mirror the cart drawer
 * (assets/js/cart.js). Plain ES2020, no dependencies.
 */
(() => {
  "use strict";

  const root = document.querySelector("[data-search-root]");
  if (!root) return;

  const DSB = window.DSB || {};
  const ENDPOINT = DSB.search || "";

  const $ = (sel, r = root) => r.querySelector(sel);
  const $$ = (sel, r = root) => [...r.querySelectorAll(sel)];

  const panel = $("[data-search-panel]");
  const input = $("[data-search-input]");
  const clearBtn = $("[data-search-clear]");
  const form = $("[data-search-form]");
  const pills = $$("[data-search-pill]");
  const brandsEmpty = $("[data-search-brands-empty]");
  const defaultBlock = $("[data-search-default]");
  const resultsBlock = $("[data-search-results]");
  const resultsGrid = $("[data-search-results-grid]");
  const resultsHead = $("[data-search-results-head]");
  const emptyBox = $("[data-search-empty]");
  const echo = $("[data-search-echo]");
  const loading = $("[data-search-loading]");

  /* Fold a string for matching: lowercase and strip diacritics, so "hermes"
     finds "Hermès" and "loro" finds "Loro Piana". */
  const fold = (s) =>
    (s || "")
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .toLowerCase()
      .trim();

  pills.forEach((p) => (p._f = fold(p.getAttribute("data-brand"))));

  let isOpen = false;
  let restoreTo = null;

  /* ---- scroll lock (as cart.js) ---- */
  let savedBody = null;
  function lockScroll() {
    const s = document.body.style;
    savedBody = { overflow: s.overflow, paddingRight: s.paddingRight };
    const gap = window.innerWidth - document.documentElement.clientWidth;
    s.overflow = "hidden";
    if (gap > 0) s.paddingRight = `${gap}px`;
  }
  function unlockScroll() {
    if (!savedBody) return;
    document.body.style.overflow = savedBody.overflow;
    document.body.style.paddingRight = savedBody.paddingRight;
    savedBody = null;
  }

  const focusables = () =>
    [...panel.querySelectorAll('a[href], button:not([disabled]), input, [tabindex]:not([tabindex="-1"])')].filter(
      (el) => !el.closest("[hidden]") && el.getClientRects().length > 0
    );

  function onKey(e) {
    if (e.key === "Escape") {
      e.preventDefault();
      close();
      return;
    }
    if (e.key !== "Tab" || !panel) return;
    /* Keep Tab inside the panel: the page behind it is inert. */
    const list = focusables();
    if (!list.length) return;
    const first = list[0];
    const last = list[list.length - 1];
    if (e.shiftKey && (document.activeElement === first || !panel.contains(document.activeElement))) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && (document.activeElement === last || !panel.contains(document.activeElement))) {
      e.preventDefault();
      first.focus();
    }
  }

  const openers = () => document.querySelectorAll("[data-search-open]");

  function open(opener) {
    if (isOpen) return;
    isOpen = true;
    restoreTo =
      opener instanceof HTMLElement ? opener : document.activeElement instanceof HTMLElement ? document.activeElement : null;
    root.removeAttribute("inert");
    root.setAttribute("aria-hidden", "false");
    root.classList.add("is-open");
    openers().forEach((b) => b.setAttribute("aria-expanded", "true"));
    lockScroll();
    document.addEventListener("keydown", onKey);
    window.requestAnimationFrame(() => input && input.focus({ preventScroll: true }));
  }

  function close() {
    if (!isOpen) return;
    isOpen = false;
    root.classList.remove("is-open");
    root.setAttribute("aria-hidden", "true");
    root.setAttribute("inert", "");
    openers().forEach((b) => b.setAttribute("aria-expanded", "false"));
    unlockScroll();
    document.removeEventListener("keydown", onKey);
    const back = restoreTo;
    restoreTo = null;
    if (back && document.contains(back) && typeof back.focus === "function") back.focus({ preventScroll: true });
  }

  /* ---- brand pills ---- */
  function filterPills(q) {
    const f = fold(q);
    let shown = 0;
    pills.forEach((p) => {
      const match = f === "" || p._f.indexOf(f) !== -1 || (f.length >= 3 && f.indexOf(p._f) !== -1);
      p.hidden = !match;
      p.classList.toggle("is-match", match && f !== "");
      if (match) shown += 1;
    });
    if (brandsEmpty) brandsEmpty.hidden = !(f !== "" && shown === 0);
  }

  /* ---- live results ---- */
  let token = 0;
  let controller = null;

  function showDefault() {
    if (resultsBlock) resultsBlock.hidden = true;
    if (defaultBlock) defaultBlock.hidden = false;
    if (loading) loading.hidden = true;
    if (emptyBox) emptyBox.hidden = true;
  }

  async function runSearch(q) {
    if (!ENDPOINT) {
      showDefault();
      return;
    }
    const mine = ++token;
    if (controller) controller.abort();
    controller = new AbortController();
    if (defaultBlock) defaultBlock.hidden = true;
    if (resultsBlock) resultsBlock.hidden = false;
    if (emptyBox) emptyBox.hidden = true;
    if (resultsGrid) resultsGrid.innerHTML = "";
    if (loading) loading.hidden = false;
    if (resultsHead) resultsHead.textContent = "Resultaten";
    try {
      const url = ENDPOINT + (ENDPOINT.indexOf("?") === -1 ? "?" : "&") + "q=" + encodeURIComponent(q);
      const res = await fetch(url, { signal: controller.signal, headers: { Accept: "application/json" } });
      if (!res.ok) throw new Error("search failed");
      const data = await res.json();
      if (mine !== token) return; // a newer keystroke won the race
      const cards = Array.isArray(data.cards) ? data.cards : [];
      if (loading) loading.hidden = true;
      if (cards.length) {
        if (resultsGrid) {
          resultsGrid.innerHTML = cards.join("");
          /* These cards are injected on an explicit search, so load their
             images at once instead of lazily — results should not flash in. */
          resultsGrid.querySelectorAll('img[loading="lazy"]').forEach((img) => {
            img.loading = "eager";
            if (img.dataset && img.dataset.src && !img.src) img.src = img.dataset.src;
          });
        }
        if (emptyBox) emptyBox.hidden = true;
      } else {
        if (resultsGrid) resultsGrid.innerHTML = "";
        if (echo) echo.textContent = q;
        if (emptyBox) emptyBox.hidden = false;
      }
    } catch (err) {
      if (mine !== token || (err && err.name === "AbortError")) return;
      if (loading) loading.hidden = true;
      showDefault(); // a real failure: fall back to the popular grid
    }
  }

  /* ---- the field ---- */
  let debounce = 0;
  function onInput() {
    const q = input.value.trim();
    if (clearBtn) clearBtn.hidden = q === "";
    filterPills(q);
    window.clearTimeout(debounce);
    if (q.length < 2) {
      token += 1; // cancel any pending result
      if (controller) controller.abort();
      showDefault();
      return;
    }
    debounce = window.setTimeout(() => runSearch(q), 220);
  }

  /* ---- wiring ---- */
  document.addEventListener("click", (e) => {
    const opener = e.target.closest ? e.target.closest("[data-search-open]") : null;
    if (!opener) return;
    e.preventDefault();
    if (isOpen) close();
    else open(opener);
  });

  root.addEventListener("click", (e) => {
    if (e.target.closest("[data-search-close]")) close();
  });

  if (input) {
    input.addEventListener("input", onInput);
    input.addEventListener("search", onInput);
  }
  if (clearBtn)
    clearBtn.addEventListener("click", () => {
      input.value = "";
      onInput();
      input.focus();
    });
  if (form)
    form.addEventListener("submit", (e) => {
      e.preventDefault();
      const q = input.value.trim();
      if (q.length >= 2) runSearch(q);
    });

  window.addEventListener("pageshow", (e) => e.persisted && close());
})();
