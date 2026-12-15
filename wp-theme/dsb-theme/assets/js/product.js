/**
 * The product page: the buy column's behaviour (ProductPageClient), the
 * gallery (ProductGallery), the size chart (SizeChartModal), the detail panels
 * (ProductAccordion), the sticky bar (StickyCartBar) and the delivery date
 * engine (src/lib/commerce.ts), so the timeline stays live on a cached page.
 *
 * The PHP renders the first paint for the default selection; this script owns
 * every change after it. It reads the product from the JSON block next to the
 * markup and every sentence from window.DSB.cfg — nothing commercial is typed
 * here. Plain ES2020, no dependencies.
 */
(() => {
  "use strict";

  const root = document.querySelector("[data-pdp]");
  if (!root) return;

  const U = window.DSBUtil || {};
  const cfg = (window.DSB && window.DSB.cfg) || {};
  const copy = cfg.copy || {};
  const commerce = cfg.commerce || {};
  const fill = U.fill || ((t) => String(t || ""));
  const esc =
    U.esc ||
    ((s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]));
  const reducedMotion = () =>
    U.reducedMotion ? U.reducedMotion() : window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  let data;
  try {
    data = JSON.parse(root.querySelector("script[data-pdp-data]").textContent);
  } catch (e) {
    return;
  }

  /* ====================================================================== */
  /* Delivery date engine — src/lib/commerce.ts, line for line              */
  /* Civil dates held at UTC midnight so a DST change never moves a date.    */
  /* ====================================================================== */

  const DAYS_NL = ["zo", "ma", "di", "wo", "do", "vr", "za"];
  const MONTHS_NL = ["jan", "feb", "mrt", "apr", "mei", "jun", "jul", "aug", "sep", "okt", "nov", "dec"];

  function amsterdamNow(now, timeZone) {
    const opts = { year: "numeric", month: "2-digit", day: "2-digit", hour: "2-digit", minute: "2-digit", hour12: false };
    let parts;
    try {
      parts = new Intl.DateTimeFormat("en-GB", { ...opts, timeZone }).formatToParts(now);
    } catch (e) {
      parts = new Intl.DateTimeFormat("en-GB", { ...opts, timeZone: "Europe/Amsterdam" }).formatToParts(now);
    }
    const get = (type) => Number((parts.find((p) => p.type === type) || {}).value || "0");
    // "24" at midnight in some engines; fold it back to 0.
    return { year: get("year"), month: get("month"), day: get("day"), hour: get("hour") % 24, minute: get("minute") };
  }

  const civil = (year, month, day) => new Date(Date.UTC(year, month - 1, day));
  const addDays = (date, days) => {
    const next = new Date(date);
    next.setUTCDate(next.getUTCDate() + days);
    return next;
  };
  const key = (date) => date.toISOString().slice(0, 10);
  /** ISO weekday: 1 = Monday … 7 = Sunday. */
  const isoDay = (date) => ((date.getUTCDay() + 6) % 7) + 1;

  /** Anonymous Gregorian computus. */
  function easterSunday(year) {
    const a = year % 19;
    const b = Math.floor(year / 100);
    const c = year % 100;
    const d = Math.floor(b / 4);
    const e = b % 4;
    const f = Math.floor((b + 8) / 25);
    const g = Math.floor((b - f + 1) / 3);
    const h = (19 * a + b - d - g + 15) % 30;
    const i = Math.floor(c / 4);
    const k = c % 4;
    const l = (32 + 2 * e + 2 * i - h - k) % 7;
    const m = Math.floor((a + 11 * h + 22 * l) / 451);
    const month = Math.floor((h + l - 7 * m + 114) / 31);
    const day = ((h + l - 7 * m + 114) % 31) + 1;
    return civil(year, month, day);
  }

  const holidayCache = new Map();
  /** Dutch public holidays: no parcels leave and none are delivered. */
  function dutchHolidays(year) {
    if (holidayCache.has(year)) return holidayCache.get(year);
    const easter = easterSunday(year);
    const kingsDay = civil(year, 4, 27);
    // Koningsdag moves to the Saturday when the 27th falls on a Sunday.
    const kings = kingsDay.getUTCDay() === 0 ? civil(year, 4, 26) : kingsDay;
    const set = new Set(
      [civil(year, 1, 1), addDays(easter, 1), kings, addDays(easter, 39), addDays(easter, 50), civil(year, 12, 25), civil(year, 12, 26)].map(key)
    );
    holidayCache.set(year, set);
    return set;
  }

  function calendar(c) {
    const closed = new Set((c.closed_dates || []).filter((s) => /^\d{4}-\d{2}-\d{2}$/.test(s)));
    const holiday = (d) => Boolean(c.dutch_holidays) && dutchHolidays(d.getUTCFullYear()).has(key(d));
    const ship = (c.shipping_days || []).map(Number);
    const deliver = (c.delivery_days || []).map(Number);
    const shipDays = new Set(ship.length ? ship : [1, 2, 3, 4, 5]);
    const deliveryDays = new Set(deliver.length ? deliver : [1, 2, 3, 4, 5, 6]);
    return {
      isShippingDay: (d) => shipDays.has(isoDay(d)) && !holiday(d) && !closed.has(key(d)),
      isDeliveryDay: (d) => deliveryDays.has(isoDay(d)) && !holiday(d),
    };
  }

  function next(from, ok) {
    let d = addDays(from, 1);
    for (let i = 0; i < 60 && !ok(d); i++) d = addDays(d, 1);
    return d;
  }

  /** "Vandaag" / "Morgen" / "di 16 dec". */
  function formatDateNL(date, today) {
    const diff = Math.round((+date - +today) / 86400000);
    if (diff === 0) return "Vandaag";
    if (diff === 1) return "Morgen";
    return `${DAYS_NL[date.getUTCDay()]} ${date.getUTCDate()} ${MONTHS_NL[date.getUTCMonth()]}`;
  }

  /** "wo 17 dec" or "wo 17 – do 18 dec" or "Morgen – do 18 dec". */
  function formatRange(from, to, today) {
    if (+from === +to) return formatDateNL(from, today);
    const a = formatDateNL(from, today);
    const b = formatDateNL(to, today);
    if (/^\w\w \d+ \w+$/.test(a) && /^\w\w \d+ \w+$/.test(b) && from.getUTCMonth() === to.getUTCMonth()) {
      return `${a.replace(/ \w+$/, "")} – ${b}`;
    }
    return `${a} – ${b}`;
  }

  function parseCutoff(cutoff) {
    const m = /^(\d{1,2}):(\d{2})$/.exec(String(cutoff || "").trim());
    if (!m) return 17 * 60 + 30;
    return Math.min(23, Number(m[1])) * 60 + Math.min(59, Number(m[2]));
  }

  /** When an in-stock order placed now leaves, and when it is expected. */
  function getDeliveryPlan(c, now = new Date()) {
    const cal = calendar(c);
    const { year, month, day, hour, minute } = amsterdamNow(now, c.timezone || "Europe/Amsterdam");
    const today = civil(year, month, day);
    const minutesNow = hour * 60 + minute;
    const cutoff = parseCutoff(c.cutoff);
    const beforeCutoff = cal.isShippingDay(today) && minutesNow < cutoff;
    const ship = beforeCutoff ? today : next(today, cal.isShippingDay);

    const minDays = Math.max(1, Number(c.delivery_min_days) || 0);
    const maxDays = Math.max(minDays, Number(c.delivery_max_days) || 0);
    let d = ship;
    let from = ship;
    for (let i = 1; i <= maxDays; i++) {
      d = next(d, cal.isDeliveryDay);
      if (i === minDays) from = d;
    }
    return {
      beforeCutoff,
      minutesLeft: beforeCutoff ? cutoff - minutesNow : null,
      shipsToday: +ship === +today,
      shipLabel: formatDateNL(ship, today),
      deliveryLabel: formatRange(from, d, today),
    };
  }

  /** The expected window of a pre-order: its lead time in working days. */
  function getPreorderPlan(c, lead, now = new Date()) {
    const cal = calendar(c);
    const { year, month, day } = amsterdamNow(now, c.timezone || "Europe/Amsterdam");
    const today = civil(year, month, day);
    const advance = (workingDays) => {
      let d = today;
      for (let i = 0; i < workingDays; i++) d = next(d, cal.isShippingDay);
      for (let i = 0; i < 60 && !cal.isDeliveryDay(d); i++) d = addDays(d, 1);
      return d;
    };
    const from = advance(Math.max(1, lead.min));
    const to = advance(Math.max(lead.min, lead.max, 1));
    return { label: formatRange(from, to, today) };
  }

  /** "7–10 werkdagen", or "" when no lead time is set (formatLeadTime). */
  function formatLeadTime(lead) {
    if (!lead) return "";
    let min = Number(lead.min) || 0;
    let max = Number(lead.max) || 0;
    if (min <= 0 && max <= 0) return "";
    if (min <= 0) min = max;
    if (max < min) max = min;
    return `${min === max ? min : `${min}–${max}`} werkdagen`;
  }

  /** "Morgen" -> "morgen", "ma 21 dec" -> "op ma 21 dec". */
  const shipDay = (label) => {
    const lower = label.toLowerCase();
    return lower === "morgen" || lower === "vandaag" ? lower : `op ${label}`;
  };
  const shipLine = (plan) =>
    plan.beforeCutoff && plan.shipsToday ? fill(copy.ship_today) : fill(copy.ship_later, { ship_day: shipDay(plan.shipLabel) });

  /* dsb_whatsapp_url(): RFC 3986 encoding like PHP's rawurlencode, so the
     link the script writes is the one the server wrote. */
  const whatsappUrl = (message) => {
    const digits = String((cfg.contact && cfg.contact.whatsapp) || "").replace(/\D/g, "");
    const text = encodeURIComponent(message || "").replace(/[!'()*]/g, (c) => `%${c.charCodeAt(0).toString(16).toUpperCase()}`);
    return `https://wa.me/${digits}${message ? `?text=${text}` : ""}`;
  };

  /* ====================================================================== */
  /* State                                                                   */
  /* ====================================================================== */

  const sizes = Array.isArray(data.sizes) ? data.sizes : [];
  const orderable = sizes.filter((s) => s.status !== "sold_out");
  const needsSize = sizes.length > 0;
  const state = {
    selected: data.selected || null,
    quantity: 1,
    error: false,
    added: false,
    busy: false,
    plan: getDeliveryPlan(commerce),
  };
  /* Expected window per lead time, keyed "min-max" (preorderWindows). */
  const windows = new Map();

  function derive() {
    const selected = sizes.find((s) => s.name === state.selected) || null;
    const isPreorder = Boolean(selected) && selected.status === "preorder";
    /* A product without sizes answers for itself: a simple product that is
       sold out must not be orderable. */
    const unavailable =
      (Boolean(selected) && selected.status === "sold_out") ||
      (needsSize && orderable.length === 0) ||
      (!needsSize && data.inStock === false);
    const leadText = isPreorder ? formatLeadTime(selected.lead_time) : "";
    let expected = null;
    if (isPreorder && selected.lead_time) {
      const k = `${selected.lead_time.min}-${selected.lead_time.max}`;
      if (!windows.has(k)) windows.set(k, getPreorderPlan(commerce, selected.lead_time).label);
      expected = windows.get(k);
    }
    /* The stepper stops at what the shop reports for the size. A pre-order
       has no shelf count, so it gets a sober ceiling; the shop checks it
       again at checkout either way. */
    const stock = selected && selected.stock !== null && selected.stock !== undefined ? Number(selected.stock) : 9;
    const maxQty = isPreorder ? 2 : Math.max(1, Math.min(9, stock));
    const label = isPreorder ? copy.button_preorder : unavailable ? copy.button_unavailable : copy.button_add;
    return { selected, isPreorder, unavailable, leadText, expected, maxQty, label };
  }

  /* ====================================================================== */
  /* Rendering                                                               */
  /* ====================================================================== */

  const $ = (sel, scope = root) => scope.querySelector(sel);
  const sizeGrid = $("[data-pdp-size-grid]");
  const sizeLabel = $("[data-pdp-size-label]");
  const statusEl = $("[data-pdp-status]");
  const qtyBox = $("[data-pdp-qty]");
  const qtyDec = $("[data-pdp-qty-dec]");
  const qtyInc = $("[data-pdp-qty-inc]");
  const qtyValue = $("[data-pdp-qty-value]");
  const addBtn = $("[data-pdp-add]");
  const trust = $("[data-pdp-trust]");
  const timeline = $("[data-pdp-timeline]");
  const sticky = document.querySelector("[data-pdp-sticky]");
  const stickyBtn = sticky && sticky.querySelector("[data-pdp-sticky-add]");
  const stickyLabel = sticky && sticky.querySelector("[data-pdp-sticky-label]");
  const stickySize = sticky && sticky.querySelector("[data-pdp-sticky-size]");
  const tpl = (name) => {
    const t = document.querySelector(`template[data-pdp-tpl="${name}"]`);
    return t ? t.content.firstElementChild.cloneNode(true) : null;
  };

  /** Replaces an element's content only when it really changed, so a live
      region does not re-announce the same sentence. */
  function patch(el, html) {
    if (!el) return;
    const probe = document.createElement(el.tagName);
    probe.innerHTML = html;
    if (probe.innerHTML !== el.innerHTML) el.innerHTML = html;
  }
  const setText = (el, text) => {
    if (el && el.textContent !== text) el.textContent = text;
  };
  const setClass = (el, cls) => {
    if (el && el.className !== cls) el.className = cls;
  };

  /* -- SizeSelector -------------------------------------------------------- */

  const SIZE_BASE =
    "num relative h-11 rounded-[3px] border text-[13px] font-medium transition-[background-color,border-color,color] duration-150";
  function sizeTone(status, on) {
    if (status === "in_stock") {
      return on
        ? "border-foreground bg-foreground text-background"
        : "border-[var(--color-border-custom)] bg-background hover:border-foreground";
    }
    if (status === "preorder") {
      return on
        ? "border-[var(--color-preorder)] bg-[var(--color-preorder)] text-white"
        : "border-[var(--color-preorder-line)] bg-[var(--color-preorder-bg)] text-[var(--color-preorder)] hover:border-[var(--color-preorder)]";
    }
    return on
      ? "border-[var(--color-muted-dark)] bg-[var(--color-surface)] text-[var(--color-muted-dark)]"
      : "border-[var(--color-border-custom)] bg-[var(--color-bg-off)] text-[var(--color-muted)] hover:border-[var(--color-muted)]";
  }
  const SIZE_ERROR = "shadow-[0_0_0_3px_var(--color-accent-bg),0_0_0_4px_var(--color-accent)]";

  function renderSizes() {
    if (!sizeGrid) return;
    sizeGrid.querySelectorAll("button[data-size]").forEach((b) => {
      const on = state.selected === b.dataset.size;
      setClass(b, `${SIZE_BASE} ${sizeTone(b.dataset.status, on)}`);
      b.setAttribute("aria-pressed", on ? "true" : "false");
      const dot = b.querySelector("[data-pdp-dot]");
      setClass(dot, `absolute right-1.5 top-1.5 h-1 w-1 rounded-full ${on ? "bg-white/75" : "bg-[var(--color-preorder)]"}`);
    });
    if (sizeLabel) {
      sizeLabel.hidden = !state.selected;
      setText(sizeLabel, state.selected ? ` · ${state.selected}` : "");
    }
    sizeGrid.classList.toggle(SIZE_ERROR, state.error);
    const wrap = sizeGrid.parentElement;
    const alert = wrap.querySelector(":scope > [role=alert]");
    if (state.error && !alert) {
      const node = tpl("size-error");
      if (node) sizeGrid.after(node);
    } else if (!state.error && alert) {
      alert.remove();
    }
  }

  /* -- BuyStatus ----------------------------------------------------------- */

  function statusHtml(d) {
    const sel = d.selected;
    const anyStock = sizes.some((s) => s.status === "in_stock") || (sizes.length === 0 && data.inStock !== false);
    const anyPreorder = sizes.some((s) => s.status === "preorder");
    const st = sel ? sel.status : anyStock ? "in_stock" : anyPreorder ? "preorder" : "sold_out";
    const low =
      st === "in_stock" && sel && sel.stock !== null && sel.stock !== undefined && sel.stock <= 2
        ? fill(copy.low_stock, { stock: String(sel.stock), size: sel.name })
        : null;

    const tone =
      st === "in_stock"
        ? low
          ? { text: "text-[var(--color-accent)]", dot: "bg-[var(--color-accent)]" }
          : { text: "text-[var(--color-success)]", dot: "bg-[var(--color-success)]" }
        : st === "preorder"
          ? { text: "text-[var(--color-preorder)]", dot: "bg-[var(--color-preorder)]" }
          : { text: "text-muted", dot: "bg-[var(--color-muted-dark)]" };
    const label = st === "in_stock" ? low || copy.stock_in : st === "preorder" ? copy.stock_preorder : copy.stock_soldout;

    let line;
    if (st === "in_stock") {
      line = `<span class="font-medium text-foreground">${esc(shipLine(state.plan))}</span> ${esc(fill(copy.delivery_window))}`;
    } else if (st === "preorder") {
      line = esc(sel && d.leadText ? fill(copy.preorder_note, { lead_time: d.leadText }) : copy.preorder_choose);
    } else {
      const ask = whatsappUrl(
        sel ? `Hoi! Komt de ${data.name} in maat ${sel.name} nog terug?` : `Hoi! Komt de ${data.name} nog terug?`
      );
      line =
        `${esc(sel ? copy.soldout_note : copy.soldout_product)} ` +
        `<a href="${esc(ask)}" target="_blank" rel="noopener noreferrer" class="link-draw font-semibold text-foreground">${esc(copy.soldout_ask)} →</a>`;
    }

    return (
      `<p class="flex items-center gap-2 text-[13px] font-semibold ${tone.text}">` +
      `<span aria-hidden="true" class="h-[7px] w-[7px] flex-shrink-0 rounded-full ${tone.dot}"></span>${esc(label)}</p>` +
      `<p class="pl-[15px] text-[12.5px] leading-relaxed text-muted">${line}</p>`
    );
  }

  /* -- The button and the stepper ------------------------------------------ */

  const BTN_BASE =
    "relative flex h-[58px] min-w-0 flex-1 items-center justify-center rounded-[4px] gap-2 px-3 sm:gap-3 sm:px-4 text-[12px] tracking-[0.05em] sm:text-[13px] sm:tracking-[0.1em] font-bold uppercase transition-[background-color,transform] duration-200 enabled:active:scale-[0.985]";
  const CHECK =
    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';

  function renderCart(d) {
    if (qtyBox) qtyBox.hidden = d.unavailable;
    setText(qtyValue, String(state.quantity));
    if (qtyDec) qtyDec.disabled = state.quantity <= 1;
    if (qtyInc) qtyInc.disabled = state.quantity >= d.maxQty;
    if (!addBtn) return;
    addBtn.disabled = d.unavailable;
    const tone = d.unavailable
      ? "cursor-not-allowed bg-[var(--color-surface-2)] text-[var(--color-muted)]"
      : state.added
        ? "bg-[var(--color-accent)] text-white"
        : d.isPreorder
          ? "bg-[var(--color-preorder)] text-white hover:bg-[var(--color-accent)]"
          : "bg-foreground text-background hover:bg-[var(--color-accent)]";
    setClass(addBtn, `${BTN_BASE} ${tone}`);
    patch(
      addBtn,
      state.added
        ? `${CHECK}Toegevoegd`
        : `<span class="truncate">${esc(d.label)}</span>` +
            (d.unavailable
              ? ""
              : `<span aria-hidden="true" class="h-3.5 w-px flex-shrink-0 bg-current opacity-25"></span>` +
                `<span class="num flex-shrink-0 font-semibold tracking-normal">€&nbsp;${esc(data.price)}</span>`)
    );
  }

  /* -- TrustBlock ---------------------------------------------------------- */

  function renderTrust(d) {
    if (!trust) return;
    const hasPre = Boolean(trust.querySelector('[data-pdp-trust-list="preorder"]'));
    const active = d.leadText && hasPre ? "preorder" : "stock";
    trust.querySelectorAll("[data-pdp-trust-list]").forEach((ul) => {
      ul.hidden = ul.dataset.pdpTrustList !== active;
    });
    trust.querySelectorAll("[data-pdp-lead]").forEach((s) => setText(s, d.leadText || ""));
  }

  /* -- DeliveryTimeline ---------------------------------------------------- */

  function renderTimeline(d) {
    if (!timeline) return;
    timeline.hidden = d.unavailable;
    const pre = d.isPreorder && d.leadText && d.expected;
    const plan = state.plan;
    setText(
      timeline.querySelector("[data-tl-lead]"),
      pre ? fill(copy.preorder_note, { lead_time: d.leadText }) : `${shipLine(plan)} ${fill(copy.delivery_window)}`
    );
    setText(timeline.querySelector("[data-tl-ship]"), pre ? "Zodra binnen" : plan.shipLabel);
    setText(timeline.querySelector("[data-tl-deliver]"), pre ? d.expected : plan.deliveryLabel);
    setClass(
      timeline.querySelector("[data-tl-active]"),
      `flex h-[15px] w-[15px] items-center justify-center rounded-full ${
        pre ? "bg-[var(--color-preorder)] text-white" : "bg-[var(--color-accent)] text-white"
      }`
    );
  }

  /* -- StickyCartBar (content) --------------------------------------------- */

  function renderSticky(d) {
    if (!sticky) return;
    if (stickyBtn) stickyBtn.disabled = d.unavailable;
    setText(stickyLabel, d.label);
    if (stickySize) {
      stickySize.hidden = !state.selected;
      setText(stickySize, state.selected || "");
      setClass(
        stickySize,
        `num flex-shrink-0 rounded-[2px] px-1.5 py-0.5 text-[11px] font-semibold tracking-normal ${
          d.isPreorder ? "bg-[var(--color-preorder)] text-white" : "bg-background/15"
        }`
      );
    }
  }

  function render() {
    const d = derive();
    renderSizes();
    if (statusEl) patch(statusEl, statusHtml(d));
    renderCart(d);
    renderTrust(d);
    renderTimeline(d);
    renderSticky(d);
  }

  /* ====================================================================== */
  /* Actions                                                                 */
  /* ====================================================================== */

  const cartSection = document.getElementById("add-to-cart-section");

  function clearCartError() {
    const old = root.querySelector("[data-pdp-cart-error]");
    if (old) old.remove();
  }

  /** Only when no cart answered at all: the drawer reports its own errors.
      The sentence is the cart drawer's own (cart.js), one voice for both. */
  function showCartError() {
    clearCartError();
    const node = tpl("cart-error");
    if (!node || !cartSection) return;
    node.querySelector("[data-pdp-cart-error-text]").textContent = "Er ging iets mis met je winkelwagen. Probeer het opnieuw.";
    cartSection.after(node);
  }

  /** window.DSBCart, now or once cart.js announces itself. */
  function cartApi() {
    if (window.DSBCart && typeof window.DSBCart.add === "function") return Promise.resolve(window.DSBCart);
    return new Promise((resolve, reject) => {
      const fail = () => {
        const e = new Error("cart-unavailable");
        e.dsbLocal = true;
        reject(e);
      };
      const timer = window.setTimeout(fail, 10000);
      document.addEventListener(
        "dsb:cart-ready",
        () => {
          window.clearTimeout(timer);
          if (window.DSBCart && typeof window.DSBCart.add === "function") resolve(window.DSBCart);
          else fail();
        },
        { once: true }
      );
    });
  }

  let addedTimer = 0;

  async function addToCart() {
    const d = derive();
    if (needsSize && !d.selected) {
      /* Scroll first, then draw the alert: the demo centres the grid as it
         stood when the button was pressed. */
      const target = document.getElementById("size-selector");
      if (target) target.scrollIntoView({ behavior: reducedMotion() ? "auto" : "smooth", block: "center" });
      state.error = true;
      render();
      return;
    }
    if (d.unavailable || state.busy) return;

    clearCartError();
    const id = d.selected ? d.selected.variation_id : data.id;
    if (!id) {
      showCartError();
      return;
    }
    /* The cart contract (wp-theme/PORTING.md): the variation id and the
       quantity within the stepper's ceiling, plus the display hints the
       demo's cart line carried (brand, name, size and, for a pre-order size,
       its lead time). No `variation` array: the Store API fills a
       variation's attributes from its id, and a wrong guess there is an
       error. Whether a size is a pre-order is the shop's call, server-side. */
    const meta = { brand: data.brand, name: data.name };
    if (d.selected) meta.size = d.selected.name;
    if (d.isPreorder) {
      meta.preorder = true;
      if (d.selected.lead_time) meta.lead_time = d.selected.lead_time;
    }
    const payload = { id, quantity: Math.min(state.quantity, d.maxQty), meta };

    state.busy = true;
    [addBtn, stickyBtn].forEach((b) => b && b.setAttribute("aria-busy", "true"));
    let cart = null;
    try {
      cart = await cartApi();
      await cart.add(payload);
      state.added = true;
      render();
      window.clearTimeout(addedTimer);
      addedTimer = window.setTimeout(() => {
        state.added = false;
        render();
      }, 2200);
    } catch (err) {
      /* The drawer opens with the add and says what went wrong itself (the
         shop's own reason). Only when there is no cart at all does the page
         have to say it. Never a "Toegevoegd" that did not happen. */
      if (!cart) showCartError();
    } finally {
      state.busy = false;
      [addBtn, stickyBtn].forEach((b) => b && b.removeAttribute("aria-busy"));
    }
  }

  function chooseSize(name) {
    state.selected = name;
    state.error = false;
    state.quantity = 1;
    clearCartError();
    render();
  }

  if (sizeGrid) {
    sizeGrid.addEventListener("click", (e) => {
      const b = e.target.closest("button[data-size]");
      if (b) chooseSize(b.dataset.size);
    });
  }
  if (qtyDec) {
    qtyDec.addEventListener("click", () => {
      state.quantity = Math.max(1, state.quantity - 1);
      render();
    });
  }
  if (qtyInc) {
    qtyInc.addEventListener("click", () => {
      state.quantity = Math.min(derive().maxQty, state.quantity + 1);
      render();
    });
  }
  if (addBtn) addBtn.addEventListener("click", addToCart);
  if (stickyBtn) stickyBtn.addEventListener("click", addToCart);

  /* ====================================================================== */
  /* Gallery                                                                 */
  /* ====================================================================== */

  function initGallery(el) {
    const stage = el.querySelector("[data-gallery-stage]");
    const strip = el.querySelector("[data-gallery-thumbs]");
    const counter = el.querySelector("[data-gallery-count]");
    if (!stage) return;
    const count = stage.children.length;
    if (count < 2) return;
    const thumbs = strip ? Array.from(strip.children) : [];
    let current = 0;
    const THUMB = "relative aspect-square w-[58px] flex-shrink-0 overflow-hidden rounded-[3px] bg-surface transition-[opacity,box-shadow] duration-200 sm:w-[66px]";
    const smooth = () => (reducedMotion() ? "auto" : "smooth");

    const show = (i) => {
      if (i === current) return;
      current = i;
      setText(counter, `${i + 1}/${count}`);
      thumbs.forEach((t, j) => {
        t.setAttribute("aria-selected", j === i ? "true" : "false");
        setClass(t, `${THUMB} ${j === i ? "opacity-100 shadow-[inset_0_0_0_1.5px_var(--color-foreground)]" : "opacity-55 hover:opacity-100"}`);
      });
      // Drag the strip along so the active thumbnail is never off-screen.
      const thumb = thumbs[i];
      if (strip && thumb) {
        const left = thumb.offsetLeft - (strip.clientWidth - thumb.offsetWidth) / 2;
        strip.scrollTo({ left: Math.max(0, left), behavior: smooth() });
      }
    };

    const go = (target) => {
      const i = (target + count) % count;
      stage.scrollTo({ left: i * stage.clientWidth, behavior: smooth() });
      show(i);
    };

    // Keep the counter and the active thumbnail honest while someone swipes.
    let frame = 0;
    stage.addEventListener(
      "scroll",
      () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
          const w = stage.clientWidth;
          if (w) show(Math.min(count - 1, Math.max(0, Math.round(stage.scrollLeft / w))));
        });
      },
      { passive: true }
    );

    const prev = el.querySelector("[data-gallery-prev]");
    const nextBtn = el.querySelector("[data-gallery-next]");
    if (prev) prev.addEventListener("click", () => go(current - 1));
    if (nextBtn) nextBtn.addEventListener("click", () => go(current + 1));
    thumbs.forEach((t, j) => t.addEventListener("click", () => go(j)));
  }

  /* ====================================================================== */
  /* Detail panels                                                           */
  /* ====================================================================== */

  function initAccordion(el) {
    const rows = Array.from(el.children).map((row) => ({
      button: row.querySelector("[data-acc-toggle]"),
      icon: row.querySelector("[data-acc-icon]"),
      panel: row.querySelector(".acc-panel"),
    }));
    let open = null;
    const ICON = "flex-shrink-0 text-muted transition-transform duration-300 group-hover:text-foreground";
    const set = (i) => {
      open = i;
      rows.forEach((r, j) => {
        const on = j === i;
        r.button.setAttribute("aria-expanded", on ? "true" : "false");
        setClass(r.icon, on ? `${ICON} rotate-45` : ICON);
        r.panel.dataset.open = on ? "true" : "false";
        r.panel.inert = !on;
      });
    };
    rows.forEach((r, i) => r.button && r.button.addEventListener("click", () => set(open === i ? null : i)));
  }

  /* ====================================================================== */
  /* Size chart                                                              */
  /* ====================================================================== */

  function initChart(chart) {
    const panel = chart.querySelector("[data-chart-panel]");
    let opener = null;
    let prevOverflow = "";

    const focusables = () =>
      Array.from(chart.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')).filter(
        (n) => n.tabIndex >= 0 && !n.disabled && !n.closest("[hidden]") && n.getClientRects().length > 0
      );

    const onKey = (e) => {
      if (e.key === "Escape") {
        e.preventDefault();
        close();
        return;
      }
      if (e.key !== "Tab") return;
      const list = focusables();
      if (!list.length) return;
      const first = list[0];
      const last = list[list.length - 1];
      if (e.shiftKey && (document.activeElement === first || document.activeElement === panel)) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    };

    function open(from) {
      if (!chart.hidden) return;
      opener = from || document.activeElement;
      chart.hidden = false;
      prevOverflow = document.body.style.overflow;
      document.body.style.overflow = "hidden";
      document.addEventListener("keydown", onKey);
      if (panel) panel.focus({ preventScroll: true });
    }

    function close() {
      if (chart.hidden) return;
      chart.hidden = true;
      document.body.style.overflow = prevOverflow;
      document.removeEventListener("keydown", onKey);
      if (opener && typeof opener.focus === "function" && document.contains(opener)) opener.focus({ preventScroll: true });
      opener = null;
    }

    document.addEventListener("click", (e) => {
      const trigger = e.target.closest("[data-pdp-chart-open]");
      if (trigger) open(trigger);
    });
    chart.querySelectorAll("[data-chart-close]").forEach((b) => b.addEventListener("click", close));

    /* Tabs */
    const TAB = "relative pb-2.5 text-[13px] font-semibold transition-colors";
    const LINE = "absolute left-0 right-0 -bottom-px h-[2px] transition-transform duration-200 origin-left";
    const tabs = Array.from(chart.querySelectorAll("[data-chart-tab]"));
    const setTab = (name) => {
      tabs.forEach((t) => {
        const on = t.dataset.chartTab === name;
        t.setAttribute("aria-current", on ? "true" : "false");
        setClass(t, `${TAB} ${on ? "text-foreground" : "text-muted hover:text-foreground"}`);
        setClass(t.querySelector("span"), `${LINE} ${on ? "bg-foreground scale-x-100" : "scale-x-0"}`);
      });
      chart.querySelectorAll("[data-chart-pane]").forEach((p) => {
        p.hidden = p.dataset.chartPane !== name;
      });
    };
    tabs.forEach((t) => t.addEventListener("click", () => setTab(t.dataset.chartTab)));

    /* Calculators */
    const input = (k) => chart.querySelector(`[data-chart-input="${k}"]`);
    const value = (k) => {
      const el = input(k);
      return el ? parseFloat(String(el.value).replace(",", ".")) : NaN;
    };
    const rowsOf = (tab) => Array.from(chart.querySelectorAll(`[data-chart-table="${tab}"] tbody tr`));

    const result = (tab, big, note) => {
      const box = chart.querySelector(`[data-chart-result="${tab}"]`);
      if (!box) return;
      box.hidden = !big;
      setText(box.querySelector("[data-chart-big]"), big || "");
      setText(box.querySelector("[data-chart-note]"), note || "");
    };
    const highlight = (tab, hit) => {
      rowsOf(tab).forEach((tr) => {
        const on = hit !== null && tr.dataset.row === hit;
        if (on) tr.className = "bg-[var(--color-accent-bg)]";
        else tr.removeAttribute("class");
        Array.from(tr.children).forEach((td, i) =>
          setClass(
            td,
            `py-2 border-b border-[var(--color-border-custom)] num ${i === 0 ? "font-semibold" : "text-muted"}${on ? " text-[var(--color-accent)]" : ""}`
          )
        );
      });
    };

    function recommendSneaker(cm) {
      if (!cm || cm < 19 || cm > 34) return null;
      const rows = rowsOf("sneakers").map((tr) => ({ eu: tr.dataset.row, cm: parseFloat(tr.dataset.cm) }));
      if (!rows.length) return null;
      // Round up: a shoe that is a touch long beats one that pinches.
      const hit = rows.find((r) => cm <= r.cm + 0.35) || rows[rows.length - 1];
      const exact = Math.abs(hit.cm - cm) <= 0.2;
      return {
        eu: hit.eu,
        note: exact
          ? "Dit is jouw maat."
          : cm > hit.cm
            ? "Zit aan de krappe kant — bij een brede voet een halve maat groter."
            : "Iets ruimte over, precies goed met een sok.",
      };
    }

    function recommendTop(lengthCm, weightKg) {
      if (!lengthCm || !weightKg) return null;
      if (lengthCm < 120 || lengthCm > 230 || weightKg < 35 || weightKg > 200) return null;
      const rows = rowsOf("tops").map((tr) => tr.dataset.row);
      if (rows.length < 5) return null;
      // Weight drives the chest; length only nudges it at the extremes.
      let i = weightKg < 65 ? 0 : weightKg < 78 ? 1 : weightKg < 92 ? 2 : weightKg < 108 ? 3 : 4;
      if (lengthCm >= 190 && i < 4) i += 1;
      if (lengthCm <= 170 && i > 0) i -= 1;
      return rows[i];
    }

    function recommendPant(waistCm) {
      if (!waistCm || waistCm < 60 || waistCm > 130) return null;
      const rows = rowsOf("broeken").map((tr) => ({ size: tr.dataset.row, lo: Number(tr.dataset.lo), hi: Number(tr.dataset.hi) }));
      if (!rows.length) return null;
      const hit = rows.find((r) => waistCm >= r.lo && waistCm <= r.hi);
      return hit ? hit.size : waistCm < rows[0].lo ? rows[0].size : rows[rows.length - 1].size;
    }

    const update = {
      sneakers() {
        const r = recommendSneaker(value("foot"));
        result("sneakers", r ? `EU ${r.eu}` : "", r ? r.note : "");
        highlight("sneakers", r ? r.eu : null);
      },
      tops() {
        const size = recommendTop(value("length"), value("weight"));
        result("tops", size || "", size ? "Op basis van lengte en gewicht." : "");
        highlight("tops", size);
      },
      broeken() {
        const size = recommendPant(value("waist"));
        result("broeken", size || "", size ? "Op basis van je taille." : "");
        highlight("broeken", size);
      },
    };
    [
      ["foot", "sneakers"],
      ["length", "tops"],
      ["weight", "tops"],
      ["waist", "broeken"],
    ].forEach(([k, tab]) => {
      const el = input(k);
      if (el) el.addEventListener("input", update[tab]);
    });
  }

  /* ====================================================================== */
  /* Sticky bar (visibility)                                                 */
  /* ====================================================================== */

  /* It watches the real button rather than a pixel offset: shown only once
     the button is above the viewport, never while it is still below the fold
     on first paint. While up it publishes its measured height, so the
     WhatsApp button rides above it instead of guessing an offset. */
  function initSticky() {
    if (!sticky || !cartSection || !("IntersectionObserver" in window)) return;
    const html = document.documentElement;
    let visible = false;
    let ro = null;
    const publish = () => html.style.setProperty("--sticky-bar-h", `${sticky.offsetHeight}px`);
    const setVisible = (v) => {
      if (v === visible) return;
      visible = v;
      sticky.classList.toggle("translate-y-0", v);
      sticky.classList.toggle("opacity-100", v);
      sticky.classList.toggle("translate-y-full", !v);
      sticky.classList.toggle("opacity-0", !v);
      sticky.classList.toggle("pointer-events-none", !v);
      sticky.setAttribute("aria-hidden", v ? "false" : "true");
      if (stickyBtn) stickyBtn.tabIndex = v ? 0 : -1;
      if (v) {
        publish();
        if ("ResizeObserver" in window) {
          ro = new ResizeObserver(publish);
          ro.observe(sticky);
        }
      } else {
        if (ro) ro.disconnect();
        ro = null;
        html.style.removeProperty("--sticky-bar-h");
      }
    };
    new IntersectionObserver(
      ([entry]) => setVisible(!entry.isIntersecting && entry.boundingClientRect.top < 0),
      { threshold: 0 }
    ).observe(cartSection);
  }

  /* ====================================================================== */
  /* Boot                                                                    */
  /* ====================================================================== */

  const gallery = root.querySelector("[data-pdp-gallery]");
  if (gallery) initGallery(gallery);
  const accordion = root.querySelector("[data-pdp-accordion]");
  if (accordion) initAccordion(accordion);
  const chart = document.querySelector("[data-pdp-chart]");
  if (chart) initChart(chart);
  initSticky();
  render();

  /* The dates are live: past the cutoff, or after a night on a cached page,
     the promise moves with the clock. */
  const refresh = () => {
    state.plan = getDeliveryPlan(commerce);
    windows.clear();
    render();
  };
  window.setInterval(refresh, 60000);
  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "visible") refresh();
  });
})();
