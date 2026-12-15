"use client";

import Link from "next/link";
import { useCallback, useEffect, useMemo, useState } from "react";
import { ProductCard } from "@/components/ProductCard";
import { useStoreConfig } from "@/lib/config-context";
import { whatsappUrl } from "@/lib/config";
import { normSize, sizeRank } from "@/lib/woocommerce";
import type { BrowseItem } from "@/lib/collection";
import { FilterDrawer, type Facet, type SizeGroup } from "./FilterDrawer";

export interface BrandNavLink {
  slug: string;
  label: string;
  count: number;
  href: string;
}

interface CollectionBrowserProps {
  items: BrowseItem[];
  groups: { key: string; label: string }[];
  genders: { id: string; label: string }[];
  hasPreorders: boolean;
  sizesKnown: boolean;
  /** On a brand page: the other brands, as links. Elsewhere the row filters. */
  brandNav: { links: BrandNavLink[]; active: string } | null;
  /** Off on a page that is itself the sale. */
  saleFilter: boolean;
  title: string;
}

const PAGE = 24;

const PRICE_BUCKETS = [
  { value: "tot-150", label: "Tot € 150", min: 0, max: 15000 },
  { value: "150-250", label: "€ 150 – € 250", min: 15000, max: 25000 },
  { value: "250-500", label: "€ 250 – € 500", min: 25000, max: 50000 },
  { value: "500-plus", label: "€ 500 en meer", min: 50000, max: Infinity },
] as const;

const SORTS = [
  { value: "aanbevolen", label: "Aanbevolen" },
  { value: "nieuw", label: "Nieuwste eerst" },
  { value: "prijs-laag", label: "Prijs: laag – hoog" },
  { value: "prijs-hoog", label: "Prijs: hoog – laag" },
  { value: "korting", label: "Hoogste korting" },
] as const;

type SortKey = (typeof SORTS)[number]["value"];
type Avail = "direct" | "preorder";

interface Filters {
  g: string | null;
  maat: string[];
  merk: string[];
  cat: string[];
  prijs: string | null;
  beschikbaar: Avail | null;
  sale: boolean;
  sort: SortKey;
}

const EMPTY: Filters = {
  g: null,
  maat: [],
  merk: [],
  cat: [],
  prijs: null,
  beschikbaar: null,
  sale: false,
  sort: "aanbevolen",
};

const GENDER_KEY = "dsb-gender";
const LETTERS = /^(XXS|XS|S|M|L|XL|XXL|XXXL|\dXL)$/;
const ONE_SIZE = /^(ONE ?SIZE|OS|TU)$/;

/** Shoe sizes and clothing sizes are offered apart, never in one grid. */
function shapeOf(size: string): "shoe" | "clothing" | "other" | null {
  if (ONE_SIZE.test(size)) return null;
  if (/^\d+(\.\d+)?( \d\/\d)?$/.test(size)) return "shoe";
  if (LETTERS.test(size)) return "clothing";
  return "other";
}

const SHAPE_LABEL = { shoe: "Schoenmaten", clothing: "Kledingmaten", other: "Overige maten" } as const;

/* ---------------------------------------------------------------- URL --- */

const list = (v: string | null) => (v ? v.split(",").map((x) => x.trim()).filter(Boolean) : []);

function readUrl(): Filters {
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
    sort: SORTS.some((s) => s.value === sort) ? (sort as SortKey) : "aanbevolen",
  };
}

/** Commas stay readable: ?maat=42,43 rather than ?maat=42%2C43. */
function enc(v: string): string {
  return encodeURIComponent(v).replace(/%2C/gi, ",");
}

function writeUrl(f: Filters) {
  const own = new Set(["g", "maat", "merk", "cat", "prijs", "beschikbaar", "sale", "sort"]);
  const keep = [...new URLSearchParams(window.location.search)].filter(([k]) => !own.has(k));
  const pairs: [string, string][] = [
    ...keep,
    ...([
      ["g", f.g ?? ""],
      ["maat", f.maat.join(",")],
      ["merk", f.merk.join(",")],
      ["cat", f.cat.join(",")],
      ["prijs", f.prijs ?? ""],
      ["beschikbaar", f.beschikbaar ?? ""],
      ["sale", f.sale ? "1" : ""],
      ["sort", f.sort === "aanbevolen" ? "" : f.sort],
    ] as [string, string][]).filter(([, v]) => v !== ""),
  ];
  const qs = pairs.map(([k, v]) => `${encodeURIComponent(k)}=${enc(v)}`).join("&");
  const next = `${window.location.pathname}${qs ? `?${qs}` : ""}${window.location.hash}`;
  if (next !== `${window.location.pathname}${window.location.search}${window.location.hash}`) {
    // A filter is a refinement, not a new page: replace, so Back leaves the
    // collection instead of undoing ticks one by one.
    window.history.replaceState(null, "", next);
  }
}

/* --------------------------------------------------------------- Logic --- */

function pool(it: BrowseItem, a: Avail | null): string[] {
  if (a === "direct") return it.inStock;
  if (a === "preorder") return it.preorder;
  return it.preorder.length ? [...it.inStock, ...it.preorder] : it.inStock;
}

/** Size and availability together: maat 42 + direct = 42 is in stock. */
function stockMatch(it: BrowseItem, sizes: string[], a: Avail | null): boolean {
  if (sizes.length === 0) {
    if (a === "direct") return it.status === "in_stock";
    if (a === "preorder") return it.preorder.length > 0;
    return true;
  }
  const p = pool(it, a);
  return sizes.some((s) => p.includes(s));
}

const orderable = (it: BrowseItem) => it.status === "in_stock" || it.status === "preorder";

/**
 * Filtering, sorting and the grid.
 *
 * Everything runs on a list the server already prepared, so a size or a
 * brand lands instantly and the counts move with it. The filters live in the
 * URL (?maat=42&merk=dior), so a filtered view can be shared, and they are
 * written with replaceState: no reload, no new history entry per tick.
 */
export function CollectionBrowser({
  items,
  groups,
  genders,
  hasPreorders,
  sizesKnown,
  brandNav,
  saleFilter,
  title,
}: CollectionBrowserProps) {
  const cfg = useStoreConfig();
  const [f, setF] = useState<Filters>(EMPTY);
  const [ready, setReady] = useState(false);
  const [open, setOpen] = useState(false);
  const [limit, setLimit] = useState(PAGE);

  /* Known values, so a hand-edited URL cannot select what is not here. */
  const known = useMemo(() => {
    const sizes = new Set<string>();
    const brands = new Map<string, { label: string; count: number }>();
    for (const it of items) {
      for (const s of [...it.inStock, ...it.preorder]) sizes.add(s);
      const b = brands.get(it.brandKey);
      brands.set(it.brandKey, { label: it.brand, count: (b?.count ?? 0) + 1 });
    }
    return { sizes, brands };
  }, [items]);

  useEffect(() => {
    const raw = readUrl();
    setF({
      ...raw,
      g: raw.g && genders.some((g) => g.id === raw.g) ? raw.g : null,
      maat: raw.maat.filter((s) => known.sizes.has(s)),
      merk: raw.merk.filter((b) => known.brands.has(b)),
      cat: raw.cat.filter((c) => groups.some((g) => g.key === c)),
      prijs: PRICE_BUCKETS.some((b) => b.value === raw.prijs) ? raw.prijs : null,
    });
    setReady(true);
  }, [genders, groups, known]);

  useEffect(() => {
    if (ready) writeUrl(f);
  }, [f, ready]);

  const update = useCallback((patch: Partial<Filters>) => {
    setF((cur) => ({ ...cur, ...patch }));
    setLimit(PAGE);
  }, []);

  const setGender = (g: string | null) => {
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

  const toggle = (key: "maat" | "merk" | "cat") => (v: string) =>
    update({ [key]: f[key].includes(v) ? f[key].filter((x) => x !== v) : [...f[key], v] } as Partial<Filters>);

  /* One predicate per dimension, so a facet can leave its own out. */
  const dims = useMemo(() => {
    const bucket = PRICE_BUCKETS.find((b) => b.value === f.prijs);
    return {
      g: (it: BrowseItem) => !f.g || it.genders.includes(f.g),
      merk: (it: BrowseItem) => f.merk.length === 0 || f.merk.includes(it.brandKey),
      cat: (it: BrowseItem) => f.cat.length === 0 || it.groups.some((k) => f.cat.includes(k)),
      prijs: (it: BrowseItem) => !bucket || (it.price > 0 && it.price >= bucket.min && it.price < bucket.max),
      sale: (it: BrowseItem) => !f.sale || it.discount > 0,
    };
  }, [f.g, f.merk, f.cat, f.prijs, f.sale]);

  type Dim = keyof typeof dims | "stock";
  const passes = useCallback(
    (it: BrowseItem, skip: Dim | null) => {
      for (const k of Object.keys(dims) as (keyof typeof dims)[]) {
        if (k !== skip && !dims[k](it)) return false;
      }
      return skip === "stock" || stockMatch(it, f.maat, f.beschikbaar);
    },
    [dims, f.maat, f.beschikbaar]
  );

  const count = useCallback(
    (skip: Dim, extra: (it: BrowseItem) => boolean) =>
      items.reduce((n, it) => (passes(it, skip) && extra(it) ? n + 1 : n), 0),
    [items, passes]
  );

  /* ------------------------------------------------------------ Facets -- */

  const sizeGroups: SizeGroup[] = useMemo(() => {
    if (!sizesKnown) return [];
    const byShape = new Map<"shoe" | "clothing" | "other", string[]>();
    for (const s of known.sizes) {
      const shape = shapeOf(s);
      if (!shape) continue;
      byShape.set(shape, [...(byShape.get(shape) ?? []), s]);
    }
    return (["shoe", "clothing", "other"] as const)
      .filter((k) => byShape.has(k))
      .map((k) => ({
        key: k,
        label: SHAPE_LABEL[k],
        facets: byShape
          .get(k)!
          .sort((a, b) => sizeRank(a) - sizeRank(b))
          .map((s) => ({ value: s, label: s, count: count("stock", (it) => stockMatch(it, [s], f.beschikbaar)) })),
      }));
  }, [sizesKnown, known.sizes, count, f.beschikbaar]);

  const availability: Facet[] | null = useMemo(() => {
    if (!sizesKnown) return null;
    const opts: Facet[] = [
      { value: "direct", label: "Direct leverbaar", count: count("stock", (it) => stockMatch(it, f.maat, "direct")) },
    ];
    if (hasPreorders) {
      opts.push({
        value: "preorder",
        label: "Beschikbaar als pre-order",
        count: count("stock", (it) => stockMatch(it, f.maat, "preorder")),
      });
    }
    return opts;
  }, [sizesKnown, hasPreorders, count, f.maat]);

  const genderFacets: Facet[] | null = useMemo(() => {
    // Only worth offering when it would change the grid.
    const splits = genders.filter((g) => items.some((it) => !it.genders.includes(g.id)));
    if (genders.length < 2 || splits.length === 0) return null;
    return genders.map((g) => ({ value: g.id, label: g.label, count: count("g", (it) => it.genders.includes(g.id)) }));
  }, [genders, items, count]);

  const groupFacets: Facet[] = useMemo(
    () => groups.map((g) => ({ value: g.key, label: g.label, count: count("cat", (it) => it.groups.includes(g.key)) })),
    [groups, count]
  );

  const brandFacets: Facet[] = useMemo(
    () =>
      [...known.brands.entries()]
        .map(([key, b]) => ({ value: key, label: b.label, count: count("merk", (it) => it.brandKey === key) }))
        .sort((a, b) => a.label.localeCompare(b.label, "nl")),
    [known.brands, count]
  );

  const priceFacets: Facet[] = useMemo(
    () =>
      PRICE_BUCKETS.map((b) => ({
        value: b.value,
        label: b.label,
        count: count("prijs", (it) => it.price > 0 && it.price >= b.min && it.price < b.max),
      })).filter((x) => x.count > 0 || x.value === f.prijs),
    [count, f.prijs]
  );

  const saleFacet = useMemo(() => {
    if (!saleFilter) return null;
    const n = count("sale", (it) => it.discount > 0);
    return n > 0 || f.sale ? { count: n } : null;
  }, [saleFilter, count, f.sale]);

  /* -------------------------------------------------------------- Grid -- */

  const sorted = useMemo(() => {
    const out = items.filter((it) => passes(it, null));
    const key: Record<SortKey, (a: BrowseItem, b: BrowseItem) => number> = {
      aanbevolen: (a, b) => a.rank - b.rank,
      nieuw: (a, b) => b.card.id - a.card.id,
      "prijs-laag": (a, b) => a.price - b.price,
      "prijs-hoog": (a, b) => b.price - a.price,
      korting: (a, b) => b.discount - a.discount || a.rank - b.rank,
    };
    // What cannot be ordered — sold out, or no price — sinks, whatever the sort.
    return out.sort((a, b) => Number(orderable(b)) - Number(orderable(a)) || key[f.sort](a, b));
  }, [items, passes, f.sort]);

  const visible = sorted.slice(0, limit);

  /* ------------------------------------------------------------ Chips --- */

  const groupLabel = (k: string) => groups.find((g) => g.key === k)?.label ?? k;
  const active: { key: string; label: string; clear: () => void }[] = [
    ...(f.g ? [{ key: "g", label: genders.find((g) => g.id === f.g)?.label ?? f.g, clear: () => update({ g: null }) }] : []),
    ...f.maat.map((s) => ({ key: `m-${s}`, label: `Maat ${s}`, clear: () => toggle("maat")(s) })),
    ...(f.beschikbaar
      ? [
          {
            key: "a",
            label: f.beschikbaar === "direct" ? "Direct leverbaar" : "Pre-order",
            clear: () => update({ beschikbaar: null }),
          },
        ]
      : []),
    ...f.cat.map((c) => ({ key: `c-${c}`, label: groupLabel(c), clear: () => toggle("cat")(c) })),
    ...f.merk.map((b) => ({ key: `b-${b}`, label: known.brands.get(b)?.label ?? b, clear: () => toggle("merk")(b) })),
    ...(f.prijs
      ? [{ key: "p", label: PRICE_BUCKETS.find((b) => b.value === f.prijs)?.label ?? "Prijs", clear: () => update({ prijs: null }) }]
      : []),
    ...(f.sale ? [{ key: "s", label: "Afgeprijsd", clear: () => update({ sale: false }) }] : []),
  ];

  const clearAll = () => update({ ...EMPTY, sort: f.sort });

  const askHref = whatsappUrl(
    cfg.contact,
    f.maat.length ? `Hoi, ik zoek ${title} in maat ${f.maat.join(" of ")}.` : `Hoi, ik heb een vraag over ${title}.`
  );

  const quickBrands = brandFacets.filter((b) => b.count > 0 || f.merk.includes(b.value)).sort((a, b) => b.count - a.count);
  const quickSizes = sizeGroups.flatMap((g, gi) => g.facets.map((s, i) => ({ ...s, divider: gi > 0 && i === 0 })));

  return (
    <>
      {/* Quick filters: the two questions people arrive with, merk and maat,
          answered without opening anything. */}
      <div className="border-b border-[var(--color-border-custom)]">
        {brandNav ? (
          brandNav.links.length > 1 && (
            <QuickRow label="Merken" ariaLabel="Andere merken">
              {brandNav.links.map((b) => {
                const on = b.slug === brandNav.active;
                return (
                  <Link key={b.slug} href={b.href} aria-current={on ? "page" : undefined} className={chip(on)}>
                    {b.label}
                    {b.count >= 0 && (
                      <span className={`num ml-1.5 text-[10px] font-normal tracking-normal ${on ? "text-background/55" : "text-[var(--color-muted-dark)]"}`}>
                        {b.count}
                      </span>
                    )}
                  </Link>
                );
              })}
            </QuickRow>
          )
        ) : (
          quickBrands.length > 1 && (
            <QuickRow label="Merk" ariaLabel="Filter op merk">
              <button type="button" aria-pressed={f.merk.length === 0} onClick={() => update({ merk: [] })} className={chip(f.merk.length === 0)}>
                Alle merken
              </button>
              {quickBrands.map((b) => {
                const on = f.merk.includes(b.value);
                return (
                  <button key={b.value} type="button" aria-pressed={on} onClick={() => toggle("merk")(b.value)} className={chip(on)}>
                    {b.label}
                    <span className={`num ml-1.5 text-[10px] font-normal tracking-normal ${on ? "text-background/55" : "text-[var(--color-muted-dark)]"}`}>
                      {b.count}
                    </span>
                  </button>
                );
              })}
            </QuickRow>
          )
        )}

        {quickSizes.length > 1 && (
          <QuickRow label="Maat" ariaLabel="Filter op maat" tight>
            {quickSizes.map((s) => {
              const on = f.maat.includes(s.value);
              const empty = s.count === 0 && !on;
              return (
                <span key={s.value} className="flex flex-shrink-0 items-center">
                  {s.divider && <span aria-hidden="true" className="mx-1.5 h-5 w-px bg-[var(--color-border-custom)]" />}
                  <button
                    type="button"
                    aria-pressed={on}
                    disabled={empty}
                    onClick={() => toggle("maat")(s.value)}
                    className={[
                      "num h-9 min-w-[2.75rem] rounded-full border px-3 text-[12.5px] font-medium transition-colors duration-150",
                      on
                        ? "border-foreground bg-foreground text-background"
                        : empty
                          ? "cursor-not-allowed border-[var(--color-border-custom)] text-[var(--color-muted-dark)] line-through decoration-[var(--color-muted-dark)]/60"
                          : "border-[var(--color-border-custom)] text-foreground hover:border-foreground",
                    ].join(" ")}
                  >
                    {s.label}
                    <span className="sr-only">{empty ? " — geen modellen" : ` — ${s.count} modellen`}</span>
                  </button>
                </span>
              );
            })}
          </QuickRow>
        )}
      </div>

      {/* Toolbar. Sticky under the header so filtering stays one tap away
          after forty products of scrolling. */}
      <div className="sticky top-16 z-40 border-b border-[var(--color-border-custom)] bg-background/92 backdrop-blur-md md:top-20">
        <div className="shell flex items-center gap-3 py-3">
          <p className="flex-shrink-0 whitespace-nowrap text-[12.5px] text-muted" aria-live="polite">
            <span className="num font-semibold text-foreground">{sorted.length}</span>{" "}
            {sorted.length === 1 ? "model" : "modellen"}
            {sorted.length !== items.length && <span className="hidden sm:inline"> van {items.length}</span>}
          </p>

          <label className="relative ml-auto min-w-0 max-w-[13rem] flex-1">
            <span className="sr-only">Sorteren</span>
            <select
              value={f.sort}
              onChange={(e) => update({ sort: e.target.value as SortKey })}
              className="h-10 w-full appearance-none truncate rounded-[3px] border border-[var(--color-border-custom)] bg-background pl-3 pr-8 text-[12px] font-medium transition-colors hover:border-foreground focus-visible:border-foreground"
            >
              {SORTS.map((s) => (
                <option key={s.value} value={s.value}>
                  {s.label}
                </option>
              ))}
            </select>
            <svg aria-hidden="true" className="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
              <polyline points="6 9 12 15 18 9" />
            </svg>
          </label>

          <button
            type="button"
            onClick={() => setOpen(true)}
            className="flex h-10 flex-shrink-0 items-center gap-2 rounded-[3px] border border-foreground bg-foreground px-3.5 text-[12px] font-semibold uppercase tracking-[0.09em] text-background transition-colors duration-150 hover:bg-[#262626]"
          >
            <svg aria-hidden="true" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round">
              <path d="M3 6h18M6 12h12M10 18h4" />
            </svg>
            Filters
            {active.length > 0 && (
              <span className="num -mr-0.5 inline-flex h-[17px] min-w-[17px] items-center justify-center rounded-full bg-background px-1 text-[10px] font-semibold tracking-normal text-foreground">
                {active.length}
              </span>
            )}
          </button>
        </div>

        {active.length > 0 && (
          <div className="shell -mt-0.5 pb-3">
            <div className="flex flex-wrap items-center gap-1.5">
              {active.map((a) => (
                <button
                  key={a.key}
                  type="button"
                  onClick={a.clear}
                  className="group flex min-h-8 items-center gap-1.5 rounded-full border border-[var(--color-border-custom)] bg-[var(--color-bg-off)] py-1.5 pl-3 pr-2.5 text-[11.5px] font-medium hover:border-foreground"
                >
                  {a.label}
                  <svg aria-hidden="true" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" className="text-[var(--color-muted-dark)] group-hover:text-foreground">
                    <path d="M18 6L6 18M6 6l12 12" />
                  </svg>
                  <span className="sr-only">verwijderen</span>
                </button>
              ))}
              <button
                type="button"
                onClick={clearAll}
                className="ml-1 min-h-8 text-[11.5px] font-semibold uppercase tracking-[0.09em] text-muted underline-offset-4 transition-colors hover:text-foreground hover:underline"
              >
                Wis alles
              </button>
            </div>
          </div>
        )}
      </div>

      <div className="shell py-7 md:py-10">
        {sorted.length === 0 ? (
          <div className="mx-auto max-w-sm py-20 text-center">
            <p className="text-[15px] font-semibold">Niets gevonden met deze filters.</p>
            <p className="mt-2 text-[13px] leading-relaxed text-muted">
              Probeer een andere maat of prijsklasse, of vraag het ons via WhatsApp.
            </p>
            <div className="mt-6 flex flex-col items-center gap-3 sm:flex-row sm:justify-center">
              <button type="button" onClick={clearAll} className="btn btn--md btn-dark">
                Wis de filters
              </button>
              <a href={askHref} target="_blank" rel="noopener noreferrer" className="btn btn--md btn-outline">
                Vraag het via WhatsApp
              </a>
            </div>
          </div>
        ) : (
          <>
            <div className="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 md:gap-x-5 md:gap-y-11 lg:grid-cols-4">
              {visible.map((it, i) => (
                <ProductCard
                  key={it.card.id}
                  product={it.card}
                  priority={i < 4}
                  sizes={{ inStock: it.inStock, preorder: it.preorder }}
                  highlight={f.maat}
                  soldOut={it.status === "sold_out"}
                />
              ))}
            </div>

            {sorted.length > limit && (
              <div className="mt-14 flex flex-col items-center gap-4">
                <p className="text-[12.5px] text-muted">
                  Je hebt <span className="num font-semibold text-foreground">{visible.length}</span> van{" "}
                  <span className="num">{sorted.length}</span> modellen gezien
                </p>
                <div aria-hidden="true" className="h-[2px] w-48 overflow-hidden rounded-full bg-[var(--color-border-custom)]">
                  <div className="h-full bg-foreground transition-[width] duration-500" style={{ width: `${(visible.length / sorted.length) * 100}%` }} />
                </div>
                <button type="button" onClick={() => setLimit((n) => n + PAGE)} className="btn btn--md btn-outline-dark mt-1">
                  Toon meer
                </button>
              </div>
            )}
          </>
        )}
      </div>

      <FilterDrawer
        open={open}
        onClose={() => setOpen(false)}
        sizeGroups={sizeGroups}
        selectedSizes={f.maat}
        onToggleSize={toggle("maat")}
        availability={availability}
        selectedAvailability={f.beschikbaar}
        onSetAvailability={(v) => update({ beschikbaar: (v as Avail | null) ?? null })}
        genders={genderFacets}
        selectedGender={f.g}
        onSetGender={setGender}
        groups={groupFacets}
        selectedGroups={f.cat}
        onToggleGroup={toggle("cat")}
        brands={brandNav ? [] : brandFacets}
        selectedBrands={f.merk}
        onToggleBrand={toggle("merk")}
        prices={priceFacets}
        selectedPrice={f.prijs}
        onSetPrice={(v) => update({ prijs: v })}
        sale={saleFacet}
        saleOnly={f.sale}
        onToggleSale={() => update({ sale: !f.sale })}
        onClear={clearAll}
        resultCount={sorted.length}
        activeCount={active.length}
        askHref={askHref}
      />
    </>
  );
}

function chip(on: boolean): string {
  return [
    "flex h-9 flex-shrink-0 items-center whitespace-nowrap rounded-full border px-3.5",
    "text-[11.5px] font-semibold uppercase tracking-[0.1em] transition-colors duration-150",
    on
      ? "border-foreground bg-foreground text-background"
      : "border-[var(--color-border-custom)] text-muted hover:border-foreground hover:text-foreground",
  ].join(" ");
}

function QuickRow({
  label,
  ariaLabel,
  tight = false,
  children,
}: {
  label: string;
  ariaLabel: string;
  tight?: boolean;
  children: React.ReactNode;
}) {
  return (
    <div role="group" aria-label={ariaLabel} className={`shell ${tight ? "pb-3.5 pt-0.5" : "py-3.5"}`}>
      <div className="relative flex items-center gap-3">
        <span className="eyebrow hidden w-14 flex-shrink-0 text-muted sm:block">{label}</span>
        <span aria-hidden="true" className="pointer-events-none absolute inset-y-0 right-0 z-10 w-12 bg-gradient-to-l from-background to-transparent" />
        <div className="scrollbar-hide relative -my-1 flex min-w-0 flex-1 items-center gap-2 overflow-x-auto py-1 pr-12">{children}</div>
      </div>
    </div>
  );
}
