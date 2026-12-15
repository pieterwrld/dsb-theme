/**
 * Collection pages: quick filters, sort, the filter drawer, "Toon meer"
 * (CollectionBrowser.tsx and FilterDrawer.tsx).
 *
 * The server rendered every card and put what each product can be filtered
 * by in a JSON block next to the grid. Everything here runs on that list, so
 * a size or a brand lands instantly and every count moves with it. Each count
 * is cross-filtered — "Dior 22" means 22 products that match everything
 * chosen except brand — which is the only way a count tells the truth about
 * what a click will do.
 *
 * The filters live in the URL (?maat=42&merk=dior), written with
 * replaceState: a filtered view can be shared, and Back leaves the
 * collection instead of undoing ticks one by one.
 *
 * Rendering describes the state as markup and patches the page to match
 * (morph), so elements persist between renders as they do under React:
 * focus, a quick row's scroll position and the sort select stay put. The
 * cards themselves are the server's; they are only ordered, shown and hidden.
 */
(() => {
  "use strict";

  const dataEl = document.querySelector("script[data-col-data]");
  const grid = document.querySelector("[data-col-grid]");
  if (!dataEl || !grid) return;

  let data;
  try {
    data = JSON.parse(dataEl.textContent || "{}");
  } catch {
    return;
  }

  const util = window.DSBUtil || {};
  const esc =
    util.esc ||
    ((s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]));

  /* -------------------------------------------------------------------- */
  /* Constants                                                             */
  /* -------------------------------------------------------------------- */

  const PAGE = Number(data.page) || 24;

  const PRICE_BUCKETS = [
    { value: "tot-150", label: "Tot € 150", min: 0, max: 15000 },
    { value: "150-250", label: "€ 150 – € 250", min: 15000, max: 25000 },
    { value: "250-500", label: "€ 250 – € 500", min: 25000, max: 50000 },
    { value: "500-plus", label: "€ 500 en meer", min: 50000, max: Infinity },
  ];

  const SORTS = [
    { value: "aanbevolen", label: "Aanbevolen" },
    { value: "nieuw", label: "Nieuwste eerst" },
    { value: "prijs-laag", label: "Prijs: laag – hoog" },
    { value: "prijs-hoog", label: "Prijs: hoog – laag" },
    { value: "korting", label: "Hoogste korting" },
  ];

  const EMPTY = { g: null, maat: [], merk: [], cat: [], prijs: null, beschikbaar: null, sale: false, sort: "aanbevolen" };

  const GENDER_KEY = "dsb-gender";
  const LETTERS = /^(XXS|XS|S|M|L|XL|XXL|XXXL|\dXL)$/;
  const ONE_SIZE = /^(ONE ?SIZE|OS|TU)$/;
  const SHAPE_LABEL = { shoe: "Schoenmaten", clothing: "Kledingmaten", other: "Overige maten" };

  /* -------------------------------------------------------------------- */
  /* Sizes (src/lib/woocommerce.ts)                                        */
  /* -------------------------------------------------------------------- */

  const ENTITIES = { amp: "&", lt: "<", gt: ">", quot: '"', apos: "'", nbsp: " ", hellip: "…", ndash: "–", mdash: "—", rsquo: "’", lsquo: "‘", rdquo: "”", ldquo: "“" };
  const decode = (s) =>
    String(s)
      .replace(/&#(\d+);/g, (_, d) => String.fromCodePoint(Number(d)))
      .replace(/&#x([0-9a-f]+);/gi, (_, h) => String.fromCodePoint(parseInt(h, 16)))
      .replace(/&([a-z]+);/gi, (m, n) => ENTITIES[n.toLowerCase()] ?? m);

  const normSize = (name) => decode(name).trim().replace(",", ".").replace(/\s+/g, " ").toUpperCase();

  const LETTER_ORDER = ["XXS", "XS", "S", "M", "L", "XL", "XXL", "XXXL", "3XL", "4XL"];
  const sizeRank = (name) => {
    const n = parseFloat(String(name).replace(",", "."));
    if (!Number.isNaN(n)) return n;
    const i = LETTER_ORDER.indexOf(String(name).trim().toUpperCase());
    return i === -1 ? 1000 : 500 + i;
  };

  /** Shoe sizes and clothing sizes are offered apart, never in one grid. */
  function shapeOf(size) {
    if (ONE_SIZE.test(size)) return null;
    if (/^\d+(\.\d+)?( \d\/\d)?$/.test(size)) return "shoe";
    if (LETTERS.test(size)) return "clothing";
    return "other";
  }

  /**
   * "40 · 41 · 42 · 43 · +3" on a card — the twin of dsb_size_strip_html().
   * With a size filter on, the window slides so the shopper's size stays in
   * it, set bold.
   */
  function sizeStripHtml(inStock, preorder, highlight) {
    const stock = new Set(inStock.map(normSize));
    const all = [
      ...inStock.map((s) => ({ s: normSize(s), pre: false })),
      ...preorder.map((s) => ({ s: normSize(s), pre: true })).filter((x) => !stock.has(x.s)),
    ].sort((a, b) => sizeRank(a.s) - sizeRank(b.s));
    if (all.length === 0 || (all.length === 1 && /^(ONE ?SIZE|OS|TU)$/i.test(all[0].s))) return "";

    const wanted = new Set(highlight.map(normSize));
    const room = all.length <= 5 ? all.length : 4;
    const first = all.findIndex((x) => wanted.has(x.s));
    const start = first < 0 ? 0 : Math.max(0, Math.min(first - 1, all.length - room));
    const shown = all.slice(start, start + room);
    const rest = all.length - shown.length;

    let h =
      '<p class="num mt-1.5 flex flex-wrap items-baseline gap-x-1 text-[11px] leading-snug text-[var(--color-muted)]"><span class="sr-only">Te bestellen in maat </span>';
    shown.forEach((x, i) => {
      if (i > 0) h += '<span aria-hidden="true" class="text-[var(--color-muted-dark)]">·</span>';
      const cls = [
        wanted.has(x.s) ? "font-bold text-[#0a0a0a]" : "",
        x.pre ? "text-[var(--color-preorder)] underline decoration-dotted underline-offset-[3px]" : "",
      ]
        .filter(Boolean)
        .join(" ");
      h += `<span${x.pre ? ' title="Beschikbaar als pre-order"' : ""}${cls ? ` class="${cls}"` : ""}>${esc(x.s)}${
        x.pre ? '<span class="sr-only"> (pre-order)</span>' : ""
      }</span>`;
    });
    if (rest > 0) {
      h += `<span aria-hidden="true" class="text-[var(--color-muted-dark)]">·</span><span>+${rest}<span class="sr-only"> meer</span></span>`;
    }
    return h + "</p>";
  }

  /* -------------------------------------------------------------------- */
  /* Morph: patch live DOM to match markup                                 */
  /* -------------------------------------------------------------------- */

  const keyOf = (n) => (n.nodeType === 1 ? n.getAttribute("data-key") : null);
  const sameKind = (a, b) => a.nodeType === b.nodeType && (a.nodeType !== 1 || a.tagName === b.tagName);

  function morphNode(from, to) {
    if (from.nodeType !== 1) {
      if (from.nodeValue !== to.nodeValue) from.nodeValue = to.nodeValue;
      return;
    }
    for (const { name } of [...from.attributes]) if (!to.hasAttribute(name)) from.removeAttribute(name);
    for (const { name, value } of [...to.attributes]) if (from.getAttribute(name) !== value) from.setAttribute(name, value);
    morphChildren(from, to);
  }

  function morphChildren(parent, next) {
    const incoming = [...next.childNodes];
    const wantedKeys = new Set(incoming.map(keyOf).filter((k) => k != null));
    const keyed = new Map();
    for (const c of parent.childNodes) {
      const k = keyOf(c);
      if (k != null) keyed.set(k, c);
    }
    let cur = parent.firstChild;
    // Leaving nodes go first, so the ones that stay are not moved around them.
    const skipGone = () => {
      while (cur && keyOf(cur) != null && !wantedKeys.has(keyOf(cur))) {
        const nx = cur.nextSibling;
        parent.removeChild(cur);
        cur = nx;
      }
    };
    for (const n of incoming) {
      skipGone();
      const k = keyOf(n);
      let match = null;
      if (k != null) {
        const m = keyed.get(k);
        if (m && sameKind(m, n)) {
          match = m;
          keyed.delete(k);
        }
      } else if (cur && keyOf(cur) == null && sameKind(cur, n)) {
        match = cur;
      }
      if (match) {
        if (match === cur) cur = cur.nextSibling;
        else parent.insertBefore(match, cur);
        morphNode(match, n);
      } else {
        parent.insertBefore(n, cur);
      }
    }
    while (cur) {
      const nx = cur.nextSibling;
      parent.removeChild(cur);
      cur = nx;
    }
  }

  const tpl = document.createElement("template");
  const patch = (el, html) => {
    tpl.innerHTML = html;
    morphChildren(el, tpl.content);
    tpl.innerHTML = "";
  };

  /* -------------------------------------------------------------------- */
  /* Data                                                                  */
  /* -------------------------------------------------------------------- */

  const items = Array.isArray(data.items) ? data.items : [];
  const groups = data.groups || [];
  const genders = data.genders || [];
  const brandNav = data.brandNav || null;
  const title = String(data.title || "");

  /* Known values, so a hand-edited URL cannot select what is not here. */
  const known = { sizes: new Set(), brands: new Map() };
  for (const it of items) {
    for (const s of [...it.inStock, ...it.preorder]) known.sizes.add(s);
    const b = known.brands.get(it.brandKey);
    known.brands.set(it.brandKey, { label: it.brand, count: (b ? b.count : 0) + 1 });
  }

  /* -------------------------------------------------------------------- */
  /* URL                                                                   */
  /* -------------------------------------------------------------------- */

  const list = (v) => (v ? v.split(",").map((x) => x.trim()).filter(Boolean) : []);

  function readUrl() {
    const q = new URLSearchParams(window.location.search);
    const sort = q.get("sort");
    const avail = q.get("beschikbaar");
    return {
      g: q.get("g"),
      maat: list(q.get("maat")).map(normSize),
      merk: list(q.get("merk")),
      cat: list(q.get("cat")),
      prijs: q.get("prijs"),
      beschikbaar: avail === "direct" || avail === "preorder" ? avail : null,
      sale: q.get("sale") === "1",
      sort: SORTS.some((s) => s.value === sort) ? sort : "aanbevolen",
    };
  }

  /** Commas stay readable: ?maat=42,43 rather than ?maat=42%2C43. */
  const enc = (v) => encodeURIComponent(v).replace(/%2C/gi, ",");

  function writeUrl(f) {
    const own = new Set(["g", "maat", "merk", "cat", "prijs", "beschikbaar", "sale", "sort"]);
    const keep = [...new URLSearchParams(window.location.search)].filter(([k]) => !own.has(k));
    const pairs = [
      ...keep,
      ...[
        ["g", f.g ?? ""],
        ["maat", f.maat.join(",")],
        ["merk", f.merk.join(",")],
        ["cat", f.cat.join(",")],
        ["prijs", f.prijs ?? ""],
        ["beschikbaar", f.beschikbaar ?? ""],
        ["sale", f.sale ? "1" : ""],
        ["sort", f.sort === "aanbevolen" ? "" : f.sort],
      ].filter(([, v]) => v !== ""),
    ];
    const qs = pairs.map(([k, v]) => `${encodeURIComponent(k)}=${enc(v)}`).join("&");
    const next = `${window.location.pathname}${qs ? `?${qs}` : ""}${window.location.hash}`;
    if (next !== `${window.location.pathname}${window.location.search}${window.location.hash}`) {
      window.history.replaceState(window.history.state, "", next);
    }
  }

  /* -------------------------------------------------------------------- */
  /* State                                                                 */
  /* -------------------------------------------------------------------- */

  const raw = readUrl();
  let f = {
    ...raw,
    g: raw.g && genders.some((g) => g.id === raw.g) ? raw.g : null,
    maat: raw.maat.filter((s) => known.sizes.has(s)),
    merk: raw.merk.filter((b) => known.brands.has(b)),
    cat: raw.cat.filter((c) => groups.some((g) => g.key === c)),
    prijs: PRICE_BUCKETS.some((b) => b.value === raw.prijs) ? raw.prijs : null,
  };
  let limit = PAGE;
  let open = false;

  const update = (patchState) => {
    f = { ...f, ...patchState };
    limit = PAGE;
    writeUrl(f);
    render();
  };

  const setGender = (g) => {
    update({ g });
    if (!g) return;
    try {
      window.sessionStorage.setItem(GENDER_KEY, g);
    } catch {
      /* private mode */
    }
    // The header's Heren | Dames switch follows the choice.
    window.dispatchEvent(new CustomEvent("dsb:gender", { detail: g }));
  };

  const toggle = (key, v) => update({ [key]: f[key].includes(v) ? f[key].filter((x) => x !== v) : [...f[key], v] });
  const clearAll = () => update({ ...EMPTY, sort: f.sort });

  /* -------------------------------------------------------------------- */
  /* Logic                                                                 */
  /* -------------------------------------------------------------------- */

  function pool(it, a) {
    if (a === "direct") return it.inStock;
    if (a === "preorder") return it.preorder;
    return it.preorder.length ? [...it.inStock, ...it.preorder] : it.inStock;
  }

  /** Size and availability together: maat 42 + direct = 42 is in stock. */
  function stockMatch(it, sizes, a) {
    if (sizes.length === 0) {
      if (a === "direct") return it.status === "in_stock";
      if (a === "preorder") return it.preorder.length > 0;
      return true;
    }
    const p = pool(it, a);
    return sizes.some((s) => p.includes(s));
  }

  const orderable = (it) => it.status === "in_stock" || it.status === "preorder";

  /** Everything the page shows for the current filters. */
  function derive() {
    const bucket = PRICE_BUCKETS.find((b) => b.value === f.prijs);
    /* One predicate per dimension, so a facet can leave its own out. */
    const dims = {
      g: (it) => !f.g || it.genders.includes(f.g),
      merk: (it) => f.merk.length === 0 || f.merk.includes(it.brandKey),
      cat: (it) => f.cat.length === 0 || it.groups.some((k) => f.cat.includes(k)),
      prijs: (it) => !bucket || (it.price > 0 && it.price >= bucket.min && it.price < bucket.max),
      sale: (it) => !f.sale || it.discount > 0,
    };
    const passes = (it, skip) => {
      for (const k of Object.keys(dims)) {
        if (k !== skip && !dims[k](it)) return false;
      }
      return skip === "stock" || stockMatch(it, f.maat, f.beschikbaar);
    };
    const count = (skip, extra) => items.reduce((n, it) => (passes(it, skip) && extra(it) ? n + 1 : n), 0);

    /* Facets */
    let sizeGroups = [];
    if (data.sizesKnown) {
      const byShape = new Map();
      for (const s of known.sizes) {
        const shape = shapeOf(s);
        if (!shape) continue;
        byShape.set(shape, [...(byShape.get(shape) || []), s]);
      }
      sizeGroups = ["shoe", "clothing", "other"]
        .filter((k) => byShape.has(k))
        .map((k) => ({
          key: k,
          label: SHAPE_LABEL[k],
          facets: byShape
            .get(k)
            .sort((a, b) => sizeRank(a) - sizeRank(b))
            .map((s) => ({ value: s, label: s, count: count("stock", (it) => stockMatch(it, [s], f.beschikbaar)) })),
        }));
    }

    let availability = null;
    if (data.sizesKnown) {
      availability = [{ value: "direct", label: "Direct leverbaar", count: count("stock", (it) => stockMatch(it, f.maat, "direct")) }];
      if (data.hasPreorders) {
        availability.push({
          value: "preorder",
          label: "Beschikbaar als pre-order",
          count: count("stock", (it) => stockMatch(it, f.maat, "preorder")),
        });
      }
    }

    // Only worth offering when it would change the grid.
    const splits = genders.filter((g) => items.some((it) => !it.genders.includes(g.id)));
    const genderFacets =
      genders.length < 2 || splits.length === 0
        ? null
        : genders.map((g) => ({ value: g.id, label: g.label, count: count("g", (it) => it.genders.includes(g.id)) }));

    const groupFacets = groups.map((g) => ({ value: g.key, label: g.label, count: count("cat", (it) => it.groups.includes(g.key)) }));

    const brandFacets = [...known.brands.entries()]
      .map(([key, b]) => ({ value: key, label: b.label, count: count("merk", (it) => it.brandKey === key) }))
      .sort((a, b) => a.label.localeCompare(b.label, "nl"));

    const priceFacets = PRICE_BUCKETS.map((b) => ({
      value: b.value,
      label: b.label,
      count: count("prijs", (it) => it.price > 0 && it.price >= b.min && it.price < b.max),
    })).filter((x) => x.count > 0 || x.value === f.prijs);

    let saleFacet = null;
    if (data.saleFilter) {
      const n = count("sale", (it) => it.discount > 0);
      saleFacet = n > 0 || f.sale ? { count: n } : null;
    }

    /* Grid */
    const key = {
      aanbevolen: (a, b) => a.rank - b.rank,
      nieuw: (a, b) => b.id - a.id,
      "prijs-laag": (a, b) => a.price - b.price,
      "prijs-hoog": (a, b) => b.price - a.price,
      korting: (a, b) => b.discount - a.discount || a.rank - b.rank,
    }[f.sort];
    // What cannot be ordered — sold out, or no price — sinks, whatever the sort.
    const sorted = items
      .filter((it) => passes(it, null))
      .sort((a, b) => Number(orderable(b)) - Number(orderable(a)) || key(a, b));

    /* Chips */
    const groupLabel = (k) => (groups.find((g) => g.key === k) || {}).label ?? k;
    const active = [
      ...(f.g ? [{ key: "g", label: (genders.find((g) => g.id === f.g) || {}).label ?? f.g, clear: () => update({ g: null }) }] : []),
      ...f.maat.map((s) => ({ key: `m-${s}`, label: `Maat ${s}`, clear: () => toggle("maat", s) })),
      ...(f.beschikbaar
        ? [{ key: "a", label: f.beschikbaar === "direct" ? "Direct leverbaar" : "Pre-order", clear: () => update({ beschikbaar: null }) }]
        : []),
      ...f.cat.map((c) => ({ key: `c-${c}`, label: groupLabel(c), clear: () => toggle("cat", c) })),
      ...f.merk.map((b) => ({ key: `b-${b}`, label: (known.brands.get(b) || {}).label ?? b, clear: () => toggle("merk", b) })),
      ...(f.prijs
        ? [{ key: "p", label: (PRICE_BUCKETS.find((b) => b.value === f.prijs) || {}).label ?? "Prijs", clear: () => update({ prijs: null }) }]
        : []),
      ...(f.sale ? [{ key: "s", label: "Afgeprijsd", clear: () => update({ sale: false }) }] : []),
    ];

    const quickBrands = brandFacets.filter((b) => b.count > 0 || f.merk.includes(b.value)).sort((a, b) => b.count - a.count);
    const quickSizes = sizeGroups.flatMap((g, gi) => g.facets.map((s, i) => ({ ...s, divider: gi > 0 && i === 0 })));

    return { sizeGroups, availability, genderFacets, groupFacets, brandFacets, priceFacets, saleFacet, sorted, active, quickBrands, quickSizes };
  }

  function askHref() {
    const digits = String((window.DSB && window.DSB.cfg && window.DSB.cfg.contact && window.DSB.cfg.contact.whatsapp) || "").replace(/\D/g, "");
    const msg = f.maat.length ? `Hoi, ik zoek ${title} in maat ${f.maat.join(" of ")}.` : `Hoi, ik heb een vraag over ${title}.`;
    return `https://wa.me/${digits}?text=${encodeURIComponent(msg)}`;
  }

  /* -------------------------------------------------------------------- */
  /* Markup — the same as dsb_col_*_html() prints                          */
  /* -------------------------------------------------------------------- */

  const chip = (on) =>
    "flex h-9 flex-shrink-0 items-center whitespace-nowrap rounded-full border px-3.5 text-[11.5px] font-semibold uppercase tracking-[0.1em] transition-colors duration-150 " +
    (on ? "border-foreground bg-foreground text-background" : "border-[var(--color-border-custom)] text-muted hover:border-foreground hover:text-foreground");

  const chipCount = (n, on) =>
    `<span class="num ml-1.5 text-[10px] font-normal tracking-normal ${on ? "text-background/55" : "text-[var(--color-muted-dark)]"}">${n}</span>`;

  const quickRow = (label, aria, tight, key, inner) =>
    `<div role="group" aria-label="${aria}" class="shell ${tight ? "pb-3.5 pt-0.5" : "py-3.5"}" data-key="${key}">` +
    '<div class="relative flex items-center gap-3">' +
    `<span class="eyebrow hidden w-14 flex-shrink-0 text-muted sm:block">${label}</span>` +
    '<span aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-0 z-10 w-12 bg-gradient-to-l from-background to-transparent"></span>' +
    `<div class="scrollbar-hide relative -my-1 flex min-w-0 flex-1 items-center gap-2 overflow-x-auto py-1 pr-12">${inner}</div>` +
    "</div></div>";

  /* Quick filters: the two questions people arrive with, merk and maat,
     answered without opening anything. */
  function quickHtml(d) {
    let h = "";
    if (brandNav) {
      if (brandNav.links.length > 1) {
        const inner = brandNav.links
          .map((b) => {
            const on = b.slug === brandNav.active;
            return `<a data-key="b:${esc(b.slug)}" href="${esc(b.href)}"${on ? ' aria-current="page"' : ""} class="${chip(on)}">${esc(b.label)}${
              b.count >= 0 ? chipCount(b.count, on) : ""
            }</a>`;
          })
          .join("");
        h += quickRow("Merken", "Andere merken", false, "row-merk", inner);
      }
    } else if (d.quickBrands.length > 1) {
      const all = f.merk.length === 0;
      let inner = `<button type="button" data-key="b:" data-act="merk-all" aria-pressed="${all}" class="${chip(all)}">Alle merken</button>`;
      for (const b of d.quickBrands) {
        const on = f.merk.includes(b.value);
        inner += `<button type="button" data-key="b:${esc(b.value)}" data-act="merk" data-v="${esc(b.value)}" aria-pressed="${on}" class="${chip(on)}">${esc(
          b.label
        )}${chipCount(b.count, on)}</button>`;
      }
      h += quickRow("Merk", "Filter op merk", false, "row-merk", inner);
    }

    if (d.quickSizes.length > 1) {
      let inner = "";
      for (const s of d.quickSizes) {
        const on = f.maat.includes(s.value);
        const empty = s.count === 0 && !on;
        const state = on
          ? "border-foreground bg-foreground text-background"
          : empty
            ? "cursor-not-allowed border-[var(--color-border-custom)] text-[var(--color-muted-dark)] line-through decoration-[var(--color-muted-dark)]/60"
            : "border-[var(--color-border-custom)] text-foreground hover:border-foreground";
        inner +=
          `<span data-key="s:${esc(s.value)}" class="flex flex-shrink-0 items-center">` +
          (s.divider ? '<span aria-hidden="true" class="mx-1.5 h-5 w-px bg-[var(--color-border-custom)]"></span>' : "") +
          `<button type="button" data-act="maat" data-v="${esc(s.value)}" aria-pressed="${on}"${empty ? " disabled" : ""} class="num h-9 min-w-[2.75rem] rounded-full border px-3 text-[12.5px] font-medium transition-colors duration-150 ${state}">` +
          `${esc(s.label)}<span class="sr-only">${empty ? " — geen modellen" : ` — ${s.count} modellen`}</span></button></span>`;
      }
      h += quickRow("Maat", "Filter op maat", true, "row-maat", inner);
    }
    return h;
  }

  /* Toolbar. Sticky under the header so filtering stays one tap away after
     forty products of scrolling. */
  function barHtml(d) {
    const n = d.sorted.length;
    let h =
      '<div class="shell flex items-center gap-3 py-3" data-key="bar">' +
      `<p class="flex-shrink-0 whitespace-nowrap text-[12.5px] text-muted" aria-live="polite"><span class="num font-semibold text-foreground">${n}</span> ${
        n === 1 ? "model" : "modellen"
      }${n !== items.length ? `<span class="hidden sm:inline"> van ${items.length}</span>` : ""}</p>` +
      '<label class="relative ml-auto min-w-0 max-w-[13rem] flex-1"><span class="sr-only">Sorteren</span>' +
      '<select data-col-sort class="h-10 w-full appearance-none truncate rounded-[3px] border border-[var(--color-border-custom)] bg-background pl-3 pr-8 text-[12px] font-medium transition-colors hover:border-foreground focus-visible:border-foreground">' +
      SORTS.map((s) => `<option value="${s.value}"${s.value === f.sort ? " selected" : ""}>${s.label}</option>`).join("") +
      "</select>" +
      '<svg aria-hidden="true" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>' +
      "</label>" +
      `<button type="button" data-act="open" aria-expanded="${open}" aria-controls="dsb-col-filters" class="flex h-10 flex-shrink-0 items-center gap-2 rounded-[3px] border border-foreground bg-foreground px-3.5 text-[12px] font-semibold uppercase tracking-[0.09em] text-background transition-colors duration-150 hover:bg-[#262626]">` +
      '<svg aria-hidden="true" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M3 6h18M6 12h12M10 18h4"></path></svg>Filters' +
      (d.active.length > 0
        ? `<span class="num -mr-0.5 inline-flex h-[17px] min-w-[17px] items-center justify-center rounded-full bg-background px-1 text-[10px] font-semibold tracking-normal text-foreground">${d.active.length}</span>`
        : "") +
      "</button></div>";

    if (d.active.length > 0) {
      h +=
        '<div class="shell -mt-0.5 pb-3" data-key="chips"><div class="flex flex-wrap items-center gap-1.5">' +
        d.active
          .map(
            (a) =>
              `<button type="button" data-key="${esc(a.key)}" data-act="chip" data-v="${esc(a.key)}" class="group flex min-h-8 items-center gap-1.5 rounded-full border border-[var(--color-border-custom)] bg-[var(--color-bg-off)] py-1.5 pl-3 pr-2.5 text-[11.5px] font-medium hover:border-foreground">${esc(
                a.label
              )}<svg aria-hidden="true" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" class="text-[var(--color-muted-dark)] group-hover:text-foreground"><path d="M18 6L6 18M6 6l12 12"></path></svg><span class="sr-only">verwijderen</span></button>`
          )
          .join("") +
        '<button type="button" data-key="clear" data-act="clear" class="ml-1 min-h-8 text-[11.5px] font-semibold uppercase tracking-[0.09em] text-muted underline-offset-4 transition-colors hover:text-foreground hover:underline">Wis alles</button>' +
        "</div></div>";
    }
    return h;
  }

  const emptyHtml = () =>
    '<div class="mx-auto max-w-sm py-20 text-center">' +
    '<p class="text-[15px] font-semibold">Niets gevonden met deze filters.</p>' +
    '<p class="mt-2 text-[13px] leading-relaxed text-muted">Probeer een andere maat of prijsklasse, of vraag het ons via WhatsApp.</p>' +
    '<div class="mt-6 flex flex-col items-center gap-3 sm:flex-row sm:justify-center">' +
    '<button type="button" data-act="clear" class="btn btn--md btn-dark">Wis de filters</button>' +
    `<a href="${esc(askHref())}" target="_blank" rel="noopener noreferrer" class="btn btn--md btn-outline">Vraag het via WhatsApp</a>` +
    "</div></div>";

  const moreHtml = (shown, total) =>
    total <= shown
      ? ""
      : '<div class="mt-14 flex flex-col items-center gap-4">' +
        `<p class="text-[12.5px] text-muted">Je hebt <span class="num font-semibold text-foreground">${shown}</span> van <span class="num">${total}</span> modellen gezien</p>` +
        `<div aria-hidden="true" class="h-[2px] w-48 overflow-hidden rounded-full bg-[var(--color-border-custom)]"><div class="h-full bg-foreground transition-[width] duration-500" style="width:${
          (shown / total) * 100
        }%"></div></div>` +
        '<button type="button" data-act="more" class="btn btn--md btn-outline-dark mt-1">Toon meer</button>' +
        "</div>";

  /* Drawer */

  const group = (titleText, hint, children) =>
    `<section data-key="g:${titleText}" class="border-b border-[var(--color-border-custom)] py-5 last:border-b-0">` +
    `<div class="mb-3 flex items-baseline justify-between gap-3"><h3 class="eyebrow text-foreground">${titleText}</h3>${
      hint ? `<span class="text-[11px] text-muted">${hint}</span>` : ""
    }</div>${children}</section>`;

  function row(label, count, checked, act, value, radio) {
    const empty = count === 0 && !checked;
    const box = [
      "grid h-[17px] w-[17px] flex-shrink-0 place-items-center border transition-colors duration-150",
      radio ? "rounded-full" : "rounded-[2px]",
      checked ? "border-foreground bg-foreground text-background" : "border-[var(--color-border-custom)] bg-background group-hover:border-foreground",
    ].join(" ");
    const mark = checked
      ? radio
        ? '<span class="h-[6px] w-[6px] rounded-full bg-background"></span>'
        : '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>'
      : "";
    return (
      `<button type="button"${empty ? " disabled" : ""} data-act="${act}" data-v="${esc(value)}" aria-pressed="${checked}" class="group flex min-h-11 w-full items-center gap-3 rounded-[3px] px-1 py-2.5 text-left transition-colors ${
        empty ? "cursor-not-allowed opacity-40" : "hover:bg-[var(--color-bg-off)]"
      }">` +
      `<span aria-hidden="true" class="${box}">${mark}</span>` +
      `<span class="min-w-0 flex-1 truncate text-[13px] font-medium">${esc(label)}</span>` +
      (typeof count === "number" ? `<span class="num flex-shrink-0 text-[12px] text-muted">${count}</span>` : "") +
      "</button>"
    );
  }

  const rows = (list, render) => `<ul class="-mx-1">${list.map((x) => `<li data-key="${esc(x.value)}">${render(x)}</li>`).join("")}</ul>`;

  function drawerBodyHtml(d) {
    let h = "";
    const showSizeLabels = d.sizeGroups.length > 1;

    if (d.sizeGroups.length > 0) {
      const inner = d.sizeGroups
        .map(
          (g) =>
            `<div data-key="${g.key}">` +
            (showSizeLabels ? `<p class="mb-2 text-[11px] font-medium text-muted">${g.label}</p>` : "") +
            `<div class="grid gap-1.5 ${g.key === "clothing" ? "grid-cols-4" : "grid-cols-5"}">` +
            g.facets
              .map((s) => {
                const on = f.maat.includes(s.value);
                const empty = s.count === 0 && !on;
                const state = on
                  ? "border-foreground bg-foreground text-background"
                  : empty
                    ? "cursor-not-allowed border-[var(--color-border-custom)] bg-[var(--color-bg-off)] text-[var(--color-muted-dark)] line-through decoration-[var(--color-muted-dark)]/60"
                    : "border-[var(--color-border-custom)] bg-background hover:border-foreground";
                return (
                  `<button type="button" data-key="${esc(s.value)}"${empty ? " disabled" : ""} aria-pressed="${on}" data-act="maat" data-v="${esc(
                    s.value
                  )}" class="num relative h-11 rounded-[3px] border text-[13px] font-medium transition-[background-color,border-color,color] duration-150 ${state}">` +
                  `${esc(s.label)}<span class="sr-only">${empty ? " — geen modellen" : ` — ${s.count} modellen`}</span></button>`
                );
              })
              .join("") +
            "</div></div>"
        )
        .join("");
      h += group("Maat", "Alleen maten die je kunt bestellen", `<div class="space-y-4">${inner}</div>`);
    }

    if (d.availability) {
      h += group(
        "Beschikbaarheid",
        null,
        rows(d.availability, (a) => row(a.label, a.count, f.beschikbaar === a.value, "avail", a.value, true))
      );
    }

    if (d.genderFacets) {
      const opts = [{ value: "", label: "Alles", count: -1 }, ...d.genderFacets];
      const inner = opts
        .map((g) => {
          const on = (f.g ?? "") === g.value;
          const empty = g.count === 0 && !on;
          const state = on
            ? "border-foreground bg-foreground text-background"
            : empty
              ? "cursor-not-allowed border-[var(--color-border-custom)] text-[var(--color-muted-dark)]"
              : "border-[var(--color-border-custom)] hover:border-foreground";
          return (
            `<button type="button" data-key="${esc(g.value || "all")}" role="radio" aria-checked="${on}"${empty ? " disabled" : ""} data-act="gender" data-v="${esc(
              g.value
            )}" class="h-11 rounded-[3px] border text-[12.5px] font-semibold transition-colors duration-150 ${state}">${esc(g.label)}` +
            (g.count >= 0 ? `<span class="num ml-1.5 text-[11px] font-normal ${on ? "text-background/60" : "text-muted"}">${g.count}</span>` : "") +
            "</button>"
          );
        })
        .join("");
      h += group("Heren / Dames", null, `<div role="radiogroup" aria-label="Afdeling" class="grid grid-cols-3 gap-1.5">${inner}</div>`);
    }

    if (d.groupFacets.length > 1) {
      h += group("Categorie", null, rows(d.groupFacets, (c) => row(c.label, c.count, f.cat.includes(c.value), "cat", c.value, false)));
    }

    const brands = brandNav ? [] : d.brandFacets;
    if (brands.length > 1) {
      h += group("Merk", null, rows(brands, (b) => row(b.label, b.count, f.merk.includes(b.value), "merk", b.value, false)));
    }

    if (d.priceFacets.length > 1) {
      h += group("Prijs", null, rows(d.priceFacets, (p) => row(p.label, p.count, f.prijs === p.value, "prijs", p.value, true)));
    }

    if (d.saleFacet) {
      h += group("Sale", null, `<div class="-mx-1">${row("Alleen afgeprijsd", d.saleFacet.count, f.sale, "sale", "1", false)}</div>`);
    }

    h +=
      '<p class="mt-6 rounded-[4px] bg-[var(--color-bg-off)] px-4 py-3.5 text-[12px] leading-relaxed text-muted">Staat jouw maat er niet tussen? Vraag het ons via ' +
      `<a href="${esc(askHref())}" target="_blank" rel="noopener noreferrer" class="link-draw font-semibold text-foreground">WhatsApp</a>.</p>`;
    return h;
  }

  const drawerHeadHtml = (n) =>
    "Filters" +
    (n > 0
      ? `<span class="num ml-2 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-foreground px-1 text-[10px] font-semibold tracking-normal text-background">${n}</span>`
      : "");

  const drawerFootHtml = (n, total) =>
    `<button type="button" data-act="clear"${n === 0 ? " disabled" : ""} class="min-h-10 text-[12px] font-semibold uppercase tracking-[0.1em] text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted">Wis filters</button>` +
    `<button type="button" data-act="close" class="btn btn--md btn-dark ml-auto flex-1 justify-center">${
      total === 0 ? "Geen resultaten" : `Toon ${total} ${total === 1 ? "model" : "modellen"}`
    }</button>`;

  /* -------------------------------------------------------------------- */
  /* Render                                                                */
  /* -------------------------------------------------------------------- */

  const quickEl = document.querySelector("[data-col-quick]");
  const barEl = document.querySelector("[data-col-bar]");
  const emptyEl = document.querySelector("[data-col-empty]");
  const moreEl = document.querySelector("[data-col-more]");
  const veil = document.querySelector("[data-col-veil]");
  const panel = document.querySelector("[data-col-panel]");
  const headEl = document.querySelector("[data-col-head]");
  const bodyEl = document.querySelector("[data-col-body]");
  const footEl = document.querySelector("[data-col-foot]");

  /* The server's cards, by product id; each remembers the sizes its strip
     was drawn for. */
  const cards = new Map();
  for (const el of grid.querySelectorAll(":scope > article[data-pid]")) {
    el.dataset.hl = "";
    cards.set(Number(el.dataset.pid), el);
  }

  let chipClears = new Map();

  function renderGrid(shown) {
    const hl = f.maat.join(",");
    let cur = grid.firstElementChild;
    let pos = 0;
    for (const it of shown) {
      const el = cards.get(it.id);
      if (!el) continue;
      if (el === cur) cur = cur.nextElementSibling;
      else grid.insertBefore(el, cur);
      if (el.hidden) el.hidden = false;
      // The first row loads first, whichever cards make it up (priority={i < 4}).
      const img = el.querySelector("img.swap-img__a");
      const eager = pos++ < 4;
      if (img && (img.getAttribute("loading") === "eager") !== eager) {
        img.setAttribute("loading", eager ? "eager" : "lazy");
        img.setAttribute("decoding", eager ? "sync" : "async");
        img.setAttribute("fetchpriority", eager ? "high" : "auto");
      }
      if (el.dataset.hl !== hl) {
        el.dataset.hl = hl;
        const strip = el.querySelector("p.num");
        const html = strip ? sizeStripHtml(it.inStock, it.preorder, f.maat) : "";
        if (strip && html) {
          tpl.innerHTML = html;
          morphNode(strip, tpl.content.firstElementChild);
          tpl.innerHTML = "";
        }
      }
    }
    for (; cur; cur = cur.nextElementSibling) if (!cur.hidden) cur.hidden = true;
  }

  function render() {
    const d = derive();
    chipClears = new Map(d.active.map((a) => [a.key, a.clear]));

    if (quickEl) patch(quickEl, quickHtml(d));
    if (barEl) {
      patch(barEl, barHtml(d));
      const select = barEl.querySelector("[data-col-sort]");
      if (select && select.value !== f.sort) select.value = f.sort;
    }

    const visible = d.sorted.slice(0, limit);
    const none = d.sorted.length === 0;
    if (emptyEl) {
      emptyEl.hidden = !none;
      patch(emptyEl, none ? emptyHtml() : "");
    }
    grid.hidden = none;
    renderGrid(none ? [] : visible);
    if (moreEl) patch(moreEl, none ? "" : moreHtml(visible.length, d.sorted.length));

    if (headEl) patch(headEl, drawerHeadHtml(d.active.length));
    if (bodyEl) patch(bodyEl, drawerBodyHtml(d));
    if (footEl) patch(footEl, drawerFootHtml(d.active.length, d.sorted.length));
  }

  /* -------------------------------------------------------------------- */
  /* Drawer                                                                */
  /* -------------------------------------------------------------------- */

  let heldY = 0;
  let opener = null;

  const focusables = () =>
    [...panel.querySelectorAll('a[href], button:not([disabled]), select, input, [tabindex]:not([tabindex="-1"])')].filter(
      (el) => el.offsetParent !== null || el === document.activeElement
    );

  function onKey(e) {
    if (e.key === "Escape") {
      e.preventDefault();
      setOpen(false);
      return;
    }
    // aria-modal: keep Tab inside the panel while it is open.
    if (e.key === "Tab") {
      const list = focusables();
      if (list.length === 0) return;
      const first = list[0];
      const last = list[list.length - 1];
      const inside = panel.contains(document.activeElement);
      if (e.shiftKey && (document.activeElement === first || !inside)) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && (document.activeElement === last || !inside)) {
        e.preventDefault();
        first.focus();
      }
    }
  }

  function setOpen(next, from = null) {
    if (!panel || !veil || next === open) return;
    open = next;
    veil.dataset.open = String(open);
    panel.dataset.open = String(open);
    panel.setAttribute("aria-hidden", String(!open));
    panel.inert = !open;
    if (barEl) barEl.querySelectorAll('[data-act="open"]').forEach((b) => b.setAttribute("aria-expanded", String(open)));

    if (open) {
      // The scroll position behind the panel is held, so the grid does not
      // jump to the top when the panel is dismissed.
      opener = from || document.activeElement;
      heldY = window.scrollY;
      document.body.style.overflow = "hidden";
      document.addEventListener("keydown", onKey);
      const close = panel.querySelector("[data-col-close]");
      if (close) close.focus({ preventScroll: true });
    } else {
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = "";
      window.scrollTo(0, heldY);
      if (opener && opener.isConnected && typeof opener.focus === "function") opener.focus({ preventScroll: true });
      opener = null;
    }
  }

  /* -------------------------------------------------------------------- */
  /* Events                                                                */
  /* -------------------------------------------------------------------- */

  function onClick(e) {
    const t = e.target.closest("[data-act]");
    if (!t || t.disabled) return;
    const v = t.getAttribute("data-v") || "";
    switch (t.getAttribute("data-act")) {
      case "open":
        setOpen(true, t);
        break;
      case "close":
        setOpen(false);
        break;
      case "clear":
        clearAll();
        break;
      case "more":
        limit += PAGE;
        render();
        break;
      case "merk-all":
        update({ merk: [] });
        break;
      case "merk":
        toggle("merk", v);
        break;
      case "maat":
        toggle("maat", v);
        break;
      case "cat":
        toggle("cat", v);
        break;
      case "chip": {
        const clear = chipClears.get(v);
        if (clear) clear();
        break;
      }
      case "avail":
        update({ beschikbaar: f.beschikbaar === v ? null : v });
        break;
      case "gender":
        setGender(v || null);
        break;
      case "prijs":
        update({ prijs: f.prijs === v ? null : v });
        break;
      case "sale":
        update({ sale: !f.sale });
        break;
      default:
    }
  }

  for (const el of [quickEl, barEl, emptyEl, moreEl, panel]) if (el) el.addEventListener("click", onClick);
  if (veil) veil.addEventListener("click", () => setOpen(false));
  if (barEl) {
    barEl.addEventListener("change", (e) => {
      const t = e.target;
      if (t && t.matches("[data-col-sort]")) update({ sort: SORTS.some((s) => s.value === t.value) ? t.value : "aanbevolen" });
    });
  }

  writeUrl(f);
  render();
})();
