/**
 * The cart drawer on the real WooCommerce cart — CartDrawer.tsx and
 * lib/cart.tsx, with the browser-only basket replaced by the Store API.
 *
 * window.DSBCart = {
 *   add({ id, quantity = 1, variation = [], meta = {} }) → Promise<cart>  (opens the drawer)
 *   open(), close(), get() → cart|null, refresh() → Promise<cart>
 * }
 * "dsb:cart" on document after every cart the API returns (detail = the
 * Store API cart), "dsb:cart-ready" once (detail = cart|null). Any
 * [data-cart-open] opens the drawer; every [data-cart-count] shows the item
 * count and is hidden at 0.
 *
 * Transport: same-origin fetch on window.DSB.storeApi with the session cookie
 * (no Cart-Token: the checkout must see this very cart). Writes carry the
 * Store API nonce, taken from the headers of a GET made on this page — the
 * page itself may come from a cache — and renewed from every response. Every
 * read carries a cache-buster, because a page cache in front of WordPress
 * (LiteSpeed on the live shop) may otherwise answer GET /cart with somebody
 * else's cart and a stale nonce. A write refused for its nonce gets a fresh
 * one and is retried once. Writes run one at a time, so two quick presses can
 * never race each other.
 *
 * Nothing is shown that the API did not say. A change appears once WooCommerce
 * has accepted it; when it refuses, the drawer says why in Dutch and shows the
 * cart as it really is.
 */
(() => {
  "use strict";

  const D = window.DSB || {};
  const U = window.DSBUtil || {};
  const cfg = D.cfg || {};
  const commerce = cfg.commerce || {};
  const copy = cfg.copy || {};
  const API = String(D.storeApi || "/wp-json/wc/store/v1/").replace(/\/?$/, "/");

  const esc =
    U.esc ||
    ((s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]));
  const fill = U.fill || ((t) => String(t || ""));
  const formatMinor =
    U.money ||
    ((minor, unit = 2) =>
      (Number(minor || 0) / Math.pow(10, unit)).toLocaleString("nl-NL", { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

  /* ---------------------------------------------------------------------- */
  /* DOM                                                                     */
  /* ---------------------------------------------------------------------- */

  const root = document.querySelector("[data-cart-root]");
  const $ = (sel) => (root ? root.querySelector(sel) : null);
  const panel = $("[data-cart-panel]");
  const body = $("[data-cart-body]");
  const itemsLabel = $("[data-cart-items]");
  const strip = $("[data-cart-strip]");
  const promiseSlot = $("[data-cart-promise]");
  const alertBox = $("[data-cart-alert]");
  const alertText = $("[data-cart-alert-text]");
  const footer = $("[data-cart-footer]");
  const totalsList = $("[data-cart-totals]");
  const checkoutLink = $("[data-cart-checkout]");
  const checkoutTotal = $("[data-cart-checkout-total]");
  const busyBar = $("[data-cart-busy]");
  const statusEl = $("[data-cart-status]");
  const closeButton = $("[data-cart-close-button]");
  const emptyTpl = document.querySelector("template[data-cart-empty]");

  const data = (() => {
    const el = document.querySelector("script[data-cart-data]");
    try {
      return (el && JSON.parse(el.textContent || "{}")) || {};
    } catch (e) {
      return {};
    }
  })();
  const suggestions = Array.isArray(data.suggestions) ? data.suggestions : [];

  if (checkoutLink && D.urls && D.urls.checkout) checkoutLink.href = D.urls.checkout;

  /* ---------------------------------------------------------------------- */
  /* State                                                                   */
  /* ---------------------------------------------------------------------- */

  let cart = null; // the last cart the Store API returned
  let nonce = "";
  let isOpen = false;
  let pending = 0; // requests in flight
  let adding = 0; // add() calls on their way
  const busyKeys = new Set(); // lines with a change on its way
  let actionAlert = null; // the last refusal, in Dutch
  let loadFailed = false;
  let changedHere = false; // the drawer changed the cart on this page
  let readyFired = false;
  let restoreTo = null;
  let clock = 0;
  let queue = Promise.resolve();
  let queuedRefresh = null;

  const cookie = (name) => {
    const m = document.cookie.match(new RegExp(`(?:^|;\\s*)${name}=([^;]*)`));
    return m ? m[1] : null;
  };
  /* WooCommerce sets these two (readable by scripts) whenever the cart has
     something in it, and removes them when it is emptied. */
  const hasCartCookie = () => cookie("woocommerce_items_in_cart") !== null;
  const cookieHash = () => `${cookie("woocommerce_items_in_cart") || ""}|${cookie("woocommerce_cart_hash") || ""}`;
  let lastHash = cookieHash();

  /* ---------------------------------------------------------------------- */
  /* Display hints passed to add() (meta)                                    */
  /* ---------------------------------------------------------------------- */

  /* What the product page knew when it added a line: brand, name, size and —
     only for a size the product's own `extensions.dsb` marked as a pre-order —
     preorder + lead_time. Used where the cart API is silent; the server's
     own pre-order data (items[].extensions.dsb) always wins. Kept per cart
     line key, pruned with the cart. */
  const META_KEY = "dsb-cart-meta";
  let metaMap = (() => {
    try {
      const v = JSON.parse(localStorage.getItem(META_KEY) || "{}");
      return v && typeof v === "object" ? v : {};
    } catch (e) {
      return {};
    }
  })();
  const saveMeta = () => {
    try {
      localStorage.setItem(META_KEY, JSON.stringify(metaMap));
    } catch (e) {
      /* private mode or quota: the hints are a nicety */
    }
  };
  const validLead = (raw) => {
    if (!raw || typeof raw !== "object") return null;
    const min = Number(raw.min);
    const max = Number(raw.max);
    if (!Number.isFinite(min) || !Number.isFinite(max) || min < 1 || max < min || max > 365) return null;
    return { min: Math.round(min), max: Math.round(max) };
  };
  function cleanMeta(meta) {
    const m = meta && typeof meta === "object" ? meta : {};
    const out = {};
    for (const k of ["brand", "name", "size"]) if (typeof m[k] === "string" && m[k].trim()) out[k] = m[k].trim().slice(0, 200);
    if (m.preorder === true) {
      out.preorder = true;
      const lead = validLead(m.lead_time || m.leadTime);
      if (lead) out.lead_time = lead;
    }
    return out;
  }
  function pruneMeta() {
    if (!cart) return;
    const keys = new Set(cart.items.map((i) => i.key));
    let dirty = false;
    for (const k of Object.keys(metaMap)) {
      if (!keys.has(k)) {
        delete metaMap[k];
        dirty = true;
      }
    }
    if (dirty) saveMeta();
  }

  /* ---------------------------------------------------------------------- */
  /* Errors, in Dutch                                                        */
  /* ---------------------------------------------------------------------- */

  class CartError extends Error {
    constructor(message, code, status) {
      super(message);
      this.name = "CartError";
      this.code = code;
      this.status = status;
    }
  }

  const decoder = document.createElement("textarea");
  const decode = (s) => {
    decoder.innerHTML = String(s ?? "");
    return decoder.value;
  };

  const NETWORK = "Geen verbinding met de winkel. Controleer je internetverbinding en probeer het opnieuw.";
  const GENERIC = "Er ging iets mis met je winkelwagen. Probeer het opnieuw.";

  /** WooCommerce puts the product in quotes in its messages, in any language. */
  const quoted = (message) => {
    const m = /["“„]([^"“”„]{2,120})["”“]/.exec(decode(message));
    return m ? m[1].trim() : "";
  };

  function dutch(code, message, status) {
    const name = quoted(message);
    const it = name ? `“${name}”` : "";
    switch (code) {
      case "network":
        return NETWORK;
      case "woocommerce_rest_product_out_of_stock":
        return `${it || "Dit artikel"} is uitverkocht en kan niet in je winkelwagen.`;
      case "woocommerce_rest_product_partially_out_of_stock":
        return `Van ${it || "dit artikel"} hebben we niet genoeg op voorraad voor dit aantal.`;
      case "woocommerce_rest_product_not_purchasable":
      case "woocommerce_rest_cart_product_is_not_purchasable":
      case "woocommerce_rest_cart_product_not_purchasable":
        return `${it || "Dit artikel"} kan op dit moment niet besteld worden.`;
      case "invalid_quantity":
      case "woocommerce_rest_cart_invalid_quantity":
      case "woocommerce_rest_invalid_quantity":
        return `Dit aantal is niet mogelijk${it ? ` voor ${it}` : ""}.`;
      case "woocommerce_rest_cart_invalid_product":
      case "woocommerce_rest_invalid_product":
      case "woocommerce_rest_cart_invalid_parent_product":
        return "Dit artikel is niet (meer) beschikbaar.";
      case "woocommerce_rest_missing_attributes":
      case "woocommerce_rest_invalid_variation_data":
      case "woocommerce_rest_variation_id_from_variation_data":
      case "woocommerce_rest_invalid_variation":
        return "Kies eerst een maat.";
      case "woocommerce_rest_cart_invalid_key":
      case "woocommerce_rest_cart_item_not_found":
        return "Dit artikel stond al niet meer in je winkelwagen.";
      case "woocommerce_rest_missing_nonce":
      case "woocommerce_rest_invalid_nonce":
        return "Je sessie is verlopen. Vernieuw de pagina en probeer het opnieuw.";
      case "woocommerce_rest_cart_empty":
        return "Je winkelwagen is leeg.";
      case "rate_limit_exceeded":
        return "Even rustig aan: probeer het over een paar seconden opnieuw.";
      default:
        /* The DSB Store Manager writes its refusals (pre-orders) in Dutch. */
        if (String(code || "").startsWith("dsb_") && message) return decode(message);
        return status === 0 ? NETWORK : GENERIC;
    }
  }

  /* ---------------------------------------------------------------------- */
  /* Transport                                                               */
  /* ---------------------------------------------------------------------- */

  /** The Store API URL for a route, with any query (also with ?rest_route=). */
  const endpoint = (path, query) => {
    const url = API + path;
    return query ? `${url}${url.includes("?") ? "&" : "?"}${query}` : url;
  };

  async function request(method, path, payload) {
    const headers = { Accept: "application/json" };
    if (payload) headers["Content-Type"] = "application/json";
    if (method !== "GET" && nonce) headers.Nonce = nonce;
    let res;
    try {
      res = await fetch(endpoint(path, method === "GET" ? `_=${Date.now()}` : ""), {
        method,
        headers,
        credentials: "same-origin",
        cache: "no-store",
        body: payload ? JSON.stringify(payload) : undefined,
      });
    } catch (e) {
      throw new CartError(NETWORK, "network", 0);
    }
    const fresh = res.headers.get("Nonce");
    if (fresh) nonce = fresh;
    let json = null;
    try {
      json = await res.json();
    } catch (e) {
      json = null;
    }
    if (!res.ok || !json || typeof json !== "object") {
      const code = (json && json.code) || `http_${res.status}`;
      throw new CartError(dutch(code, json && json.message, res.status), code, res.status);
    }
    return json;
  }

  /** One request at a time, in order: a read never overtakes a write. */
  const enqueue = (fn) => {
    const p = queue.then(fn, fn);
    queue = p.catch(() => {});
    return p;
  };

  const getNow = () => request("GET", "cart").then(setCart);

  function refresh() {
    if (queuedRefresh) return queuedRefresh;
    pending++;
    paintBusy();
    queuedRefresh = enqueue(() => {
      queuedRefresh = null;
      return getNow();
    })
      .then(
        (c) => {
          loadFailed = false;
          return c;
        },
        (err) => {
          if (!cart) loadFailed = true;
          throw err;
        }
      )
      .finally(() => {
        pending--;
        render();
      });
    return queuedRefresh;
  }

  const isNonceError = (err) => err && (err.code === "woocommerce_rest_missing_nonce" || err.code === "woocommerce_rest_invalid_nonce");

  /** A write: nonce from a fresh GET first; refused for its nonce (expired,
      or one a cache handed out), it gets a new one and is retried once. */
  function mutate(path, payload) {
    pending++;
    paintBusy();
    return enqueue(async () => {
      if (!nonce) await getNow();
      let next;
      try {
        next = await request("POST", path, payload);
      } catch (err) {
        if (!isNonceError(err)) throw err;
        nonce = "";
        await getNow();
        next = await request("POST", path, payload);
      }
      changedHere = true;
      return setCart(next);
    }).finally(() => {
      pending--;
      render();
    });
  }

  function setCart(next) {
    if (!next || !Array.isArray(next.items)) throw new CartError(GENERIC, "invalid_response", 200);
    cart = next;
    loadFailed = false;
    lastHash = cookieHash();
    pruneMeta();
    paintCounts();
    render();
    document.dispatchEvent(new CustomEvent("dsb:cart", { detail: cart }));
    fireReady();
    return cart;
  }

  /* Ready once every deferred script has had the chance to listen. */
  function fireReady() {
    if (readyFired) return;
    readyFired = true;
    const go = () => document.dispatchEvent(new CustomEvent("dsb:cart-ready", { detail: cart }));
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", () => setTimeout(go, 0), { once: true });
    else setTimeout(go, 0);
  }

  /* ---------------------------------------------------------------------- */
  /* Delivery plan — src/lib/commerce.ts, on the shop's own calendar          */
  /* ---------------------------------------------------------------------- */

  const DAYS_NL = ["zo", "ma", "di", "wo", "do", "vr", "za"];
  const MONTHS_NL = ["jan", "feb", "mrt", "apr", "mei", "jun", "jul", "aug", "sep", "okt", "nov", "dec"];

  function zonedNow(now, timeZone) {
    const opts = { year: "numeric", month: "2-digit", day: "2-digit", hour: "2-digit", minute: "2-digit", hour12: false };
    let parts;
    try {
      parts = new Intl.DateTimeFormat("en-GB", { ...opts, timeZone }).formatToParts(now);
    } catch (e) {
      parts = new Intl.DateTimeFormat("en-GB", { ...opts, timeZone: "Europe/Amsterdam" }).formatToParts(now);
    }
    const get = (type) => Number((parts.find((p) => p.type === type) || {}).value || 0);
    return { year: get("year"), month: get("month"), day: get("day"), hour: get("hour") % 24, minute: get("minute") };
  }
  const civil = (y, m, d) => new Date(Date.UTC(y, m - 1, d));
  const addDays = (date, n) => {
    const x = new Date(date);
    x.setUTCDate(x.getUTCDate() + n);
    return x;
  };
  const dayKey = (d) => d.toISOString().slice(0, 10);
  const isoDay = (d) => ((d.getUTCDay() + 6) % 7) + 1;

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
  function dutchHolidays(year) {
    if (holidayCache.has(year)) return holidayCache.get(year);
    const easter = easterSunday(year);
    const kingsDay = civil(year, 4, 27);
    const kings = kingsDay.getUTCDay() === 0 ? civil(year, 4, 26) : kingsDay;
    const set = new Set(
      [civil(year, 1, 1), addDays(easter, 1), kings, addDays(easter, 39), addDays(easter, 50), civil(year, 12, 25), civil(year, 12, 26)].map(dayKey)
    );
    holidayCache.set(year, set);
    return set;
  }

  function calendar(c) {
    const closed = new Set((Array.isArray(c.closed_dates) ? c.closed_dates : []).filter((s) => /^\d{4}-\d{2}-\d{2}$/.test(s)));
    const holiday = (d) => !!c.dutch_holidays && dutchHolidays(d.getUTCFullYear()).has(dayKey(d));
    const list = (v, fallback) => new Set(Array.isArray(v) && v.length ? v.map(Number) : fallback);
    const shipDays = list(c.shipping_days, [1, 2, 3, 4, 5]);
    const deliveryDays = list(c.delivery_days, [1, 2, 3, 4, 5, 6]);
    return {
      isShippingDay: (d) => shipDays.has(isoDay(d)) && !holiday(d) && !closed.has(dayKey(d)),
      isDeliveryDay: (d) => deliveryDays.has(isoDay(d)) && !holiday(d),
    };
  }

  const nextDay = (from, ok) => {
    let d = addDays(from, 1);
    for (let i = 0; i < 60 && !ok(d); i++) d = addDays(d, 1);
    return d;
  };

  function formatDateNL(date, today) {
    const diff = Math.round((+date - +today) / 86400000);
    if (diff === 0) return "Vandaag";
    if (diff === 1) return "Morgen";
    return `${DAYS_NL[date.getUTCDay()]} ${date.getUTCDate()} ${MONTHS_NL[date.getUTCMonth()]}`;
  }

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

  function deliveryPlan(c, now = new Date()) {
    const cal = calendar(c);
    const { year, month, day, hour, minute } = zonedNow(now, c.timezone || "Europe/Amsterdam");
    const today = civil(year, month, day);
    const minutesNow = hour * 60 + minute;
    const cutoff = parseCutoff(c.cutoff);
    const beforeCutoff = cal.isShippingDay(today) && minutesNow < cutoff;
    const ship = beforeCutoff ? today : nextDay(today, cal.isShippingDay);
    const minDays = Math.max(1, Number(c.delivery_min_days) || 1);
    const maxDays = Math.max(minDays, Number(c.delivery_max_days) || minDays);
    let d = ship;
    let from = ship;
    for (let i = 1; i <= maxDays; i++) {
      d = nextDay(d, cal.isDeliveryDay);
      if (i === minDays) from = d;
    }
    return {
      beforeCutoff,
      minutesLeft: beforeCutoff ? cutoff - minutesNow : null,
      deliveryLabel: formatRange(from, d, today),
    };
  }

  const formatCountdown = (minutes) => {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return h > 0 ? `${h} u ${m} m` : `${m} m`;
  };

  /** "7–10 werkdagen" (formatLeadTime). */
  function formatLeadTime(lead) {
    if (!lead) return "";
    let min = Number(lead.min) || 0;
    let max = Number(lead.max) || 0;
    if (min <= 0 && max <= 0) return "";
    if (min <= 0) min = max;
    if (max < min) max = min;
    return `${min === max ? min : `${min}–${max}`} werkdagen`;
  }

  /* ---------------------------------------------------------------------- */
  /* Lines                                                                   */
  /* ---------------------------------------------------------------------- */

  const toInt = (v) => {
    const n = parseInt(v, 10);
    return Number.isFinite(n) ? n : 0;
  };
  const cleanName = (raw) => decode(raw).replace(/^\d+\.\s*/, "").trim();

  function sizeOf(item) {
    const attrs = Array.isArray(item.variation) ? item.variation : [];
    const hit = attrs.find((a) => /^(pa_)?(maat|maten|size)$/i.test(String(a.attribute || "").trim())) || attrs[0];
    const value = hit ? decode(hit.value).trim() : "";
    return value || null;
  }

  function toLine(item) {
    const ext = (item.extensions && item.extensions.dsb_theme) || {};
    const plugin = item.extensions && item.extensions.dsb;
    const meta = metaMap[item.key] || {};
    const prices = item.prices || {};
    const price = toInt(prices.price);
    const regular = toInt(prices.regular_price);
    const limits = item.quantity_limits || {};
    const maxRaw = Number(limits.maximum);
    let preorder = false;
    let lead = null;
    let label = null;
    if (plugin && typeof plugin === "object" && "preorder" in plugin) {
      preorder = plugin.preorder === true;
      lead = preorder ? validLead(plugin.lead_time) : null;
      label = preorder && typeof plugin.label === "string" && plugin.label ? plugin.label : null;
    } else if (meta.preorder === true) {
      preorder = true;
      lead = validLead(meta.lead_time);
    }
    const img = Array.isArray(item.images) ? item.images[0] : null;
    return {
      key: String(item.key),
      slug: ext.slug || "",
      href: item.permalink || "",
      brand: decode(ext.brand || meta.brand || ""),
      name: ext.name ? decode(ext.name) : meta.name || cleanName(item.name),
      size: sizeOf(item) || meta.size || null,
      qty: toInt(item.quantity),
      price,
      regular: regular > price ? regular : null,
      max: Number.isFinite(maxRaw) && maxRaw > 0 ? maxRaw : Infinity,
      min: Math.max(1, Number(limits.minimum) || 1),
      step: Math.max(1, Number(limits.multiple_of) || 1),
      editable: limits.editable !== false,
      single: item.sold_individually === true,
      preorder,
      lead,
      label,
      image: img ? { src: img.thumbnail || img.src || "", srcset: img.thumbnail_srcset || "" } : null,
    };
  }

  /* ---------------------------------------------------------------------- */
  /* Markup — the same classes as the React components                        */
  /* ---------------------------------------------------------------------- */

  const X_ICON = (size, stroke) =>
    `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${stroke}" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>`;

  function rowHtml(l, money) {
    const capped = l.qty >= l.max;
    const busy = busyKeys.has(l.key);
    const lead = formatLeadTime(l.lead);
    const badge = l.preorder ? (lead ? fill(copy.preorder_cart, { lead_time: lead }) : l.label || copy.stock_preorder || "") : "";
    const href = esc(l.href);
    const link = l.href ? `href="${href}"` : "";
    let capNote = "";
    if (capped && l.max !== Infinity && !l.single) {
      capNote = l.preorder
        ? `Je kunt maximaal ${l.max} ${l.max === 1 ? "stuk" : "stuks"}${l.size ? ` van maat ${esc(l.size)}` : ""} als pre-order bestellen.`
        : l.size
          ? `Dit is alles wat we van maat ${esc(l.size)} op voorraad hebben.`
          : "Dit is alles wat we hiervan op voorraad hebben.";
    }
    const k = esc(l.key);
    return `<li class="flex gap-3.5 py-4 transition-opacity duration-200${busy ? " opacity-60" : ""}" data-key="${k}"${busy ? ' aria-busy="true"' : ""}>
  <a ${link} data-cart-nav tabindex="-1" aria-hidden="true" class="relative block h-[88px] w-[72px] flex-shrink-0 overflow-hidden rounded-[3px] bg-[var(--color-surface)]">${
    l.image && l.image.src
      ? `<img src="${esc(l.image.src)}"${l.image.srcset ? ` srcset="${esc(l.image.srcset)}" sizes="72px"` : ""} alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover">`
      : ""
  }</a>
  <div class="flex min-w-0 flex-1 flex-col">
    <div class="flex items-start justify-between gap-2">
      <div class="min-w-0">${
        l.brand ? `<p class="truncate text-[10px] font-bold uppercase tracking-[0.07em] text-[var(--color-muted)]">${esc(l.brand)}</p>` : ""
      }<a ${link} data-cart-nav data-focus="name:${k}" class="mt-0.5 block truncate text-[13px] font-semibold leading-snug hover:underline">${esc(l.name)}</a></div>
      <button type="button" data-action="remove" data-focus="rm:${k}" aria-label="${esc(l.name)} verwijderen"${busy ? ' aria-disabled="true"' : ""} class="-mr-1 -mt-1 flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full text-[var(--color-muted-dark)] transition-colors hover:bg-[var(--color-surface)] hover:text-[var(--color-accent)]">${X_ICON(14, 1.9)}</button>
    </div>
    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">${
      l.size ? `<span class="num rounded-[3px] border border-[var(--color-border-custom)] px-1.5 py-[3px] text-[11px] font-medium">Maat ${esc(l.size)}</span>` : ""
    }${
      badge
        ? `<span class="rounded-[3px] border border-[var(--color-preorder-line)] bg-[var(--color-preorder-bg)] px-1.5 py-[3px] text-[10.5px] font-semibold text-[var(--color-preorder)]">${esc(badge)}</span>`
        : ""
    }</div>
    <div class="mt-auto flex items-end justify-between gap-3 pt-2.5">
      <div class="flex items-center rounded-[3px] border border-[var(--color-border-custom)]">
        <button type="button" data-action="dec" data-focus="dec:${k}" aria-label="Aantal verlagen"${!l.editable ? " disabled" : ""}${busy ? ' aria-disabled="true"' : ""} class="flex h-8 w-8 items-center justify-center text-[var(--color-muted)] transition-colors hover:text-foreground disabled:opacity-30 disabled:hover:text-[var(--color-muted)]"><svg width="12" height="12" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg></button>
        <span class="num w-6 text-center text-[12.5px] font-semibold" aria-live="polite">${l.qty}</span>
        <button type="button" data-action="inc" data-focus="inc:${k}" aria-label="Aantal verhogen"${capped || !l.editable ? " disabled" : ""}${busy ? ' aria-disabled="true"' : ""} class="flex h-8 w-8 items-center justify-center text-[var(--color-muted)] transition-colors hover:text-foreground disabled:opacity-30 disabled:hover:text-[var(--color-muted)]"><svg width="12" height="12" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
      </div>
      <div class="text-right">${
        l.regular ? `<p class="num text-[11px] leading-none text-[var(--color-muted)] line-through">${money(l.regular * l.qty)}</p>` : ""
      }<p class="num mt-0.5 text-[14px] font-bold leading-none">${money(l.price * l.qty)}</p></div>
    </div>${capNote ? `\n    <p class="mt-1.5 text-[11px] text-[var(--color-muted)]">${capNote}</p>` : ""}
  </div>
</li>`;
  }

  /** The drawer's product rail (Suggestions), shared by both states. */
  function railHtml(picks) {
    return `<div class="rail scrollbar-hide mt-3" style="--rail-gutter:1.25rem;--cols:3.1">${picks
      .map(
        (p) => `<a href="${esc(p.href)}" data-cart-nav class="group block">
  <span class="relative block aspect-square overflow-hidden rounded-[3px] bg-white">${
    p.image
      ? `<img src="${esc(p.image)}"${p.srcset ? ` srcset="${esc(p.srcset)}" sizes="110px"` : ""} alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.05]">`
      : ""
  }</span>
  <span class="mt-1.5 block truncate text-[10.5px] font-semibold uppercase tracking-[0.05em] text-[var(--color-muted)]">${esc(p.brand)}</span>
  <span class="sr-only">${esc(p.name)}</span>
  <span class="num block text-[11.5px] font-semibold">${esc(p.price)}</span>
</a>`
      )
      .join("")}</div>`;
  }

  function promiseHtml(lines) {
    const hasPreorder = lines.some((l) => l.preorder);
    const hasStock = lines.some((l) => !l.preorder);
    const policy = commerce.preorder_mixed_cart;
    /* Mixed baskets say how they ship only once the owner has chosen. */
    const preorderCopy = !hasPreorder
      ? null
      : hasStock && policy === "together"
        ? copy.mixed_cart_together
        : hasStock && policy === "separate"
          ? copy.mixed_cart_separate
          : copy.mixed_cart_unset;
    if (preorderCopy) return `<span class="text-white/90">${esc(fill(preorderCopy))}</span>`;
    const plan = deliveryPlan(commerce);
    if (plan.beforeCutoff && plan.minutesLeft !== null) {
      return `<span class="flex items-center gap-1.5 text-white/90"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="flex-shrink-0"><circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 1.8"/></svg>Nog <span class="num font-semibold text-white">${esc(
        formatCountdown(plan.minutesLeft)
      )}</span> voor verzending vandaag</span>`;
    }
    return `<span class="text-white/90">Verwachte bezorging: <span class="text-white">${esc(plan.deliveryLabel.toLowerCase())}</span></span>`;
  }

  function totalsHtml(lines, money) {
    const t = cart.totals || {};
    const taxIncl = data.tax_incl !== false;
    const now = lines.reduce((n, l) => n + l.price * l.qty, 0);
    const was = lines.reduce((n, l) => n + (l.regular || l.price) * l.qty, 0);
    const coupon = toInt(t.total_discount) + (taxIncl ? toInt(t.total_discount_tax) : 0);
    const discount = was - now + coupon;
    /* WooCommerce's own shipping figure once it has one; until then the
       shop's promise from the configuration, as on the storefront. */
    const shipping =
      cart.needs_shipping && cart.has_calculated_shipping && t.total_shipping !== null && t.total_shipping !== undefined
        ? toInt(t.total_shipping) + (taxIncl ? toInt(t.total_shipping_tax) : 0)
        : null;
    const row = (dt, dd, extra = "") => `<div class="flex items-baseline justify-between gap-3${extra}">${dt}${dd}</div>`;
    let ship;
    if (shipping === 0 || (shipping === null && commerce.free_shipping)) {
      ship = '<dd class="text-[12.5px] font-semibold text-[var(--color-success)]">Gratis</dd>';
    } else if (shipping !== null) {
      ship = `<dd class="num text-[12.5px] font-medium">${money(shipping)}</dd>`;
    } else {
      ship = '<dd class="text-[12.5px] text-[var(--color-muted)]">Bij afrekenen</dd>';
    }
    return [
      row('<dt class="text-[var(--color-muted)]">Subtotaal</dt>', `<dd class="num font-medium">${money(was)}</dd>`),
      discount > 0
        ? row(
            '<dt class="text-[var(--color-accent)]">Korting</dt>',
            `<dd class="num font-semibold text-[var(--color-accent)]">&minus;${money(discount)}</dd>`
          )
        : "",
      row('<dt class="text-[var(--color-muted)]">Verzending</dt>', ship),
      row(
        '<dt class="text-[13.5px] font-bold">Totaal</dt>',
        `<dd class="price-xl text-[20px] font-bold leading-none">${money(toInt(t.total_price))}</dd>`,
        " border-t border-[var(--color-border-custom)] pt-2.5"
      ),
    ].join("");
  }

  /* ---------------------------------------------------------------------- */
  /* Render                                                                  */
  /* ---------------------------------------------------------------------- */

  const rowCache = new WeakMap();
  let bodyState = "";
  let railKey = null;
  let lastPromise = null;
  let lastTotals = null;

  function moneyFor(c) {
    const t = (c && c.totals) || {};
    const unit = Number.isFinite(Number(t.currency_minor_unit)) ? Number(t.currency_minor_unit) : 2;
    const symbol = t.currency_symbol ? decode(t.currency_symbol) : "€";
    return (minor) => `${esc(symbol)} ${formatMinor(minor, unit)}`;
  }

  function paintCounts() {
    const n = cart ? toInt(cart.items_count) : 0;
    document.querySelectorAll("[data-cart-count]").forEach((el) => {
      el.textContent = n > 0 ? String(n) : "";
      el.hidden = n === 0;
    });
    document.querySelectorAll('[data-cart-open][aria-label^="Winkelwagen openen"]').forEach((el) => {
      el.setAttribute("aria-label", n > 0 ? `Winkelwagen openen, ${n} artikel${n === 1 ? "" : "en"}` : "Winkelwagen openen");
    });
  }

  function paintBusy() {
    if (busyBar) busyBar.hidden = pending === 0;
    if (panel) panel.setAttribute("aria-busy", pending > 0 ? "true" : "false");
  }

  function alerts() {
    const list = [];
    if (actionAlert) list.push(actionAlert);
    if (cart && Array.isArray(cart.errors)) {
      for (const e of cart.errors) {
        const msg = dutch(e && e.code, e && e.message, 400);
        if (!list.includes(msg)) list.push(msg);
      }
    }
    return list;
  }

  function paintAlert() {
    if (!alertBox || !alertText) return;
    const list = alerts();
    alertBox.hidden = list.length === 0;
    alertText.innerHTML =
      list.length > 1 ? `<ul class="space-y-1">${list.map((m) => `<li>${esc(m)}</li>`).join("")}</ul>` : list.length ? `<p>${esc(list[0])}</p>` : "";
  }

  function paintStrip(lines, count) {
    if (!strip || !promiseSlot) return;
    const html = count > 0 ? promiseHtml(lines) : "";
    if (html !== lastPromise) {
      lastPromise = html;
      promiseSlot.innerHTML = html;
    }
    strip.hidden = count === 0 || (!commerce.free_shipping && !html);
  }

  function setBody(state, html) {
    if (bodyState === state && state !== "filled") return;
    bodyState = state;
    railKey = null;
    body.innerHTML = html;
  }

  const loadingHtml = (text) =>
    `<div class="flex min-h-full items-center justify-center gap-2.5 px-8 py-12 text-[12.5px] text-[var(--color-muted)]"><span class="cart-spinner" aria-hidden="true"></span>${esc(text)}</div>`;

  function paintBody(lines, count, money) {
    if (!body) return;
    /* An empty basket is not "empty" while the first thing is on its way in. */
    if (adding > 0 && count === 0) {
      setBody("adding", loadingHtml("Toevoegen aan je winkelwagen…"));
      return;
    }
    if (!cart) {
      if (loadFailed) {
        setBody(
          "failed",
          `<div class="flex min-h-full flex-col items-center justify-center px-8 py-12 text-center"><p class="max-w-[30ch] text-[12.5px] leading-relaxed text-[var(--color-muted)]">Je winkelwagen kon niet worden geladen.</p><button type="button" data-action="retry" class="btn btn-dark btn--flat mt-5">Opnieuw proberen</button></div>`
        );
      } else if (!hasCartCookie()) {
        paintEmpty(lines);
      } else {
        setBody("loading", loadingHtml("Winkelwagen laden…"));
      }
      return;
    }
    if (count === 0) {
      paintEmpty(lines);
      return;
    }

    if (bodyState !== "filled") {
      setBody(
        "filled",
        `<ul class="divide-y divide-[var(--color-border-custom)] px-5" data-cart-lines></ul><section class="mt-1 border-t border-[var(--color-border-custom)] bg-[var(--color-bg-off)] px-5 py-4" data-cart-picks hidden><h3 class="text-[12px] font-bold tracking-[0.01em]">Maak je look compleet</h3></section>`
      );
    }
    const ul = body.querySelector("[data-cart-lines]");
    const existing = new Map([...ul.children].map((li) => [li.dataset.key, li]));
    let prev = null;
    for (const l of lines) {
      const html = rowHtml(l, money);
      let li = existing.get(l.key);
      if (!li || rowCache.get(li) !== html) {
        const tpl = document.createElement("template");
        tpl.innerHTML = html.trim();
        const fresh = tpl.content.firstElementChild;
        rowCache.set(fresh, html);
        if (li) li.replaceWith(fresh);
        li = fresh;
      }
      existing.delete(l.key);
      const ref = prev ? prev.nextElementSibling : ul.firstElementChild;
      if (li !== ref) ul.insertBefore(li, ref);
      prev = li;
    }
    existing.forEach((li) => li.remove());
    paintPicks(lines);
  }

  function paintEmpty(lines) {
    if (bodyState !== "empty") {
      const html = emptyTpl ? emptyTpl.innerHTML : '<p class="px-8 py-12 text-center text-[15.5px] font-semibold">Je winkelwagen is leeg</p>';
      setBody("empty", html);
    }
    paintPicks(lines);
  }

  /** Nothing already in the basket is worth suggesting back. */
  function paintPicks(lines) {
    const section = body.querySelector("[data-cart-picks]");
    if (!section) return;
    const inCart = new Set(lines.map((l) => l.slug).filter(Boolean));
    const picks = suggestions.filter((s) => s && s.slug && !inCart.has(s.slug)).slice(0, 8);
    const key = picks.map((p) => p.slug).join(",");
    if (key === railKey) return;
    railKey = key;
    const old = section.querySelector(".rail");
    if (old) old.remove();
    section.hidden = picks.length === 0;
    if (picks.length) section.insertAdjacentHTML("beforeend", railHtml(picks));
  }

  function paintFooter(lines, count, money) {
    if (!footer) return;
    footer.hidden = !cart || count === 0;
    if (footer.hidden) return;
    const totals = totalsHtml(lines, money);
    if (totalsList && totals !== lastTotals) {
      lastTotals = totals;
      totalsList.innerHTML = totals;
    }
    if (checkoutTotal) checkoutTotal.innerHTML = money(toInt((cart.totals || {}).total_price));
  }

  function render() {
    paintBusy();
    if (!root) return;
    const lines = cart ? cart.items.map(toLine) : [];
    const count = cart ? toInt(cart.items_count) : 0;
    const money = moneyFor(cart);

    /* Keep the keyboard where it was across a re-render. */
    const active = document.activeElement;
    const focusKey = active && panel && panel.contains(active) && active.dataset ? active.dataset.focus || null : null;
    const scroll = body ? body.scrollTop : 0;

    if (itemsLabel) {
      itemsLabel.hidden = count === 0;
      itemsLabel.textContent = count > 0 ? `${count} ${count === 1 ? "artikel" : "artikelen"}` : "";
    }
    paintStrip(lines, count);
    paintAlert();
    paintBody(lines, count, money);
    paintFooter(lines, count, money);

    if (body && body.scrollTop !== scroll) body.scrollTop = scroll;
    if (isOpen && panel && !panel.contains(document.activeElement)) {
      (focusTarget(focusKey) || closeButton)?.focus({ preventScroll: true });
    }
  }

  /* Where the keyboard goes when the control it was on was redrawn, or is now
     disabled (+ at the stock limit), or went away with its line. */
  const FALLBACK = { inc: ["dec", "rm"], dec: ["inc", "rm"], name: ["rm"], rm: [] };
  function focusTarget(focusKey) {
    if (!focusKey || !panel) return null;
    const at = focusKey.indexOf(":");
    const kind = focusKey.slice(0, at);
    const key = focusKey.slice(at + 1);
    for (const k of [kind, ...(FALLBACK[kind] || [])]) {
      const el = panel.querySelector(`[data-focus="${CSS.escape(`${k}:${key}`)}"]:not([disabled])`);
      if (el) return el;
    }
    return null;
  }

  function announce(text) {
    if (!statusEl) return;
    statusEl.textContent = "";
    setTimeout(() => (statusEl.textContent = text), 40);
  }

  function showError(err) {
    actionAlert = (err && err.message) || GENERIC;
    render();
    if (isOpen && alertBox && !alertBox.hidden) alertBox.scrollIntoView({ block: "nearest" });
  }

  /* ---------------------------------------------------------------------- */
  /* Open and close                                                          */
  /* ---------------------------------------------------------------------- */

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
    /* Keep Tab inside the drawer: the page behind it is inert to a mouse, so
       it is inert to a keyboard too. */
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

  function open(opener) {
    if (!root || isOpen) return;
    isOpen = true;
    restoreTo = opener instanceof HTMLElement ? opener : document.activeElement instanceof HTMLElement ? document.activeElement : null;
    root.removeAttribute("inert");
    root.setAttribute("aria-hidden", "false");
    root.classList.add("is-open");
    lockScroll();
    render();
    /* The cutoff is clock-dependent: refreshed while the drawer is open. */
    clock = window.setInterval(() => {
      if (!cart) return;
      paintStrip(cart.items.map(toLine), toInt(cart.items_count));
    }, 30000);
    document.addEventListener("keydown", onKey);
    if (closeButton) closeButton.focus({ preventScroll: true });
    if (!cart || cookieHash() !== lastHash) refresh().catch(() => {});
  }

  function close({ navigating = false } = {}) {
    if (!root || !isOpen) return;
    isOpen = false;
    root.classList.remove("is-open");
    root.setAttribute("aria-hidden", "true");
    root.setAttribute("inert", "");
    unlockScroll();
    window.clearInterval(clock);
    document.removeEventListener("keydown", onKey);
    actionAlert = null;
    paintAlert();
    const back = restoreTo;
    restoreTo = null;
    if (back && document.contains(back) && typeof back.focus === "function") back.focus({ preventScroll: true });
    /* WooCommerce's own cart and checkout pages render the cart themselves:
       after a change made here, show them the cart as it now is. */
    if (!navigating && changedHere && data.wc_page) window.location.reload();
  }

  /* ---------------------------------------------------------------------- */
  /* Actions                                                                 */
  /* ---------------------------------------------------------------------- */

  function lineByKey(key) {
    const item = cart && cart.items.find((i) => String(i.key) === key);
    return item ? toLine(item) : null;
  }

  function change(key, run, done) {
    busyKeys.add(key);
    actionAlert = null;
    render();
    return run()
      .then(
        (c) => {
          if (done) announce(done);
          return c;
        },
        (err) => {
          showError(err);
          return refresh().catch(() => {});
        }
      )
      .finally(() => {
        busyKeys.delete(key);
        render();
      });
  }

  function setQty(key, qty) {
    const line = lineByKey(key);
    if (!line || busyKeys.has(key) || !line.editable) return;
    if (qty < line.min) return removeLine(key);
    const next = Math.min(qty, line.max);
    if (next === line.qty) return;
    change(key, () => mutate("cart/update-item", { key, quantity: next }), `Aantal aangepast naar ${next}`);
  }

  function removeLine(key) {
    const line = lineByKey(key);
    if (!line || busyKeys.has(key)) return;
    change(key, () => mutate("cart/remove-item", { key }), `${line.name} verwijderd uit je winkelwagen`);
  }

  if (panel) {
    panel.addEventListener("click", (e) => {
      const nav = e.target.closest("[data-cart-nav]");
      if (nav) {
        close({ navigating: true });
        return;
      }
      if (e.target.closest("[data-cart-checkout]")) {
        close({ navigating: true });
        return;
      }
      if (e.target.closest("[data-cart-alert-close]")) {
        actionAlert = null;
        paintAlert();
        if (closeButton && alertBox && alertBox.hidden) closeButton.focus({ preventScroll: true });
        return;
      }
      const btn = e.target.closest("[data-action]");
      if (!btn || btn.disabled || btn.getAttribute("aria-disabled") === "true") return;
      const action = btn.dataset.action;
      if (action === "retry") {
        loadFailed = false;
        render();
        refresh().catch(showError);
        return;
      }
      const li = btn.closest("[data-key]");
      if (!li) return;
      const key = li.dataset.key;
      const line = lineByKey(key);
      if (!line) return;
      if (action === "remove") removeLine(key);
      else if (action === "dec") setQty(key, line.qty - line.step);
      else if (action === "inc") setQty(key, line.qty + line.step);
    });
  }
  root &&
    root.addEventListener("click", (e) => {
      if (e.target.closest("[data-cart-close]")) close();
    });

  /* Any [data-cart-open] on the page opens the drawer. */
  document.addEventListener("click", (e) => {
    const t = e.target && e.target.closest ? e.target.closest("[data-cart-open]") : null;
    if (!t || (root && root.contains(t))) return;
    /* A link opened in a new tab or window stays a link. */
    if (t.tagName === "A" && (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0)) return;
    e.preventDefault();
    open(t);
  });

  /* ---------------------------------------------------------------------- */
  /* The public API                                                          */
  /* ---------------------------------------------------------------------- */

  function add({ id, quantity = 1, variation = [], meta = {} } = {}) {
    const itemId = parseInt(id, 10);
    const qty = Math.max(1, parseInt(quantity, 10) || 1);
    if (!itemId) return Promise.reject(new CartError("Dit artikel is niet (meer) beschikbaar.", "dsb_invalid_item", 0));
    const payload = { id: itemId, quantity: qty };
    if (Array.isArray(variation) && variation.length) payload.variation = variation;
    const hints = cleanMeta(meta);
    actionAlert = null;
    adding++;
    open();
    return mutate("cart/add-item", payload)
      .then(
        (c) => {
          const item = addedLine(c, itemId, payload.variation);
          if (item && Object.keys(hints).length) {
            metaMap[item.key] = hints;
            saveMeta();
          }
          announce("Toegevoegd aan je winkelwagen");
          return c;
        },
        (err) => {
          showError(err);
          refresh().catch(() => {});
          throw err;
        }
      )
      .finally(() => {
        adding--;
        render();
      });
  }

  /** The line an add-item call landed on: the variation itself, or the parent
      plus the attributes that were sent. */
  const attrKey = (s) => String(s || "").toLowerCase().replace(/^attribute_/, "").replace(/^pa_/, "").trim();
  function addedLine(c, itemId, variation) {
    const items = c && Array.isArray(c.items) ? c.items : [];
    const exact = items.filter((i) => toInt(i.id) === itemId);
    if (exact.length) return exact[exact.length - 1];
    const wanted = (Array.isArray(variation) ? variation : []).map((v) => [attrKey(v && v.attribute), String((v && v.value) || "").toLowerCase()]);
    const fits = items.filter((i) => {
      const ext = (i.extensions && i.extensions.dsb_theme) || {};
      if (toInt(ext.product_id) !== itemId) return false;
      const have = Array.isArray(i.variation) ? i.variation : [];
      return wanted.every(([a, v]) =>
        have.some((h) => (attrKey(h.raw_attribute) === a || attrKey(h.attribute) === a) && String(h.value || "").toLowerCase() === v)
      );
    });
    return fits.length ? fits[fits.length - 1] : null;
  }

  window.DSBCart = {
    add,
    open: () => open(),
    close: () => close(),
    get: () => cart,
    refresh: () => refresh(),
  };

  /* ---------------------------------------------------------------------- */
  /* Boot                                                                    */
  /* ---------------------------------------------------------------------- */

  /* With a cart cookie the header's own count stands until the Store API
     answers; without one the cart is empty, whatever a cached page says. */
  if (!hasCartCookie()) paintCounts();
  render();
  if (hasCartCookie()) {
    refresh().catch(() => fireReady());
  } else {
    /* No cart cookie, no cart: nothing to ask the server until the shopper
       adds something (a write fetches its nonce first) or opens the drawer. */
    fireReady();
  }

  /* Another tab, the block cart, a classic add-to-cart: whatever changes the
     cart changes WooCommerce's cart cookies. Checking them costs nothing. */
  const checkCookie = () => {
    if (document.visibilityState === "hidden" || pending > 0) return;
    const h = cookieHash();
    if (h !== lastHash) {
      lastHash = h;
      refresh().catch(() => {});
    }
  };
  window.setInterval(checkCookie, 2500);
  document.addEventListener("visibilitychange", checkCookie);
  window.addEventListener("pageshow", (e) => {
    if (e.persisted) checkCookie();
  });

  /* My account on a phone: its menu is a row of pills that scrolls sideways
     (checkout.css). Start that row with the current page's pill in view. */
  const accountNav = document.querySelector(".woocommerce-MyAccount-navigation ul");
  const activePill = accountNav && accountNav.querySelector(".is-active");
  if (activePill && accountNav.scrollWidth > accountNav.clientWidth) {
    const navBox = accountNav.getBoundingClientRect();
    const pillBox = activePill.getBoundingClientRect();
    accountNav.scrollLeft += pillBox.left - navBox.left - (navBox.width - pillBox.width) / 2;
  }
})();
