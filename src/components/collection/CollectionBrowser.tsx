"use client";

import Link from "next/link";
import { useCallback, useMemo, useState } from "react";
import { getBrand, type Product } from "@/lib/woocommerce";
import { ProductCard } from "@/components/ProductCard";
import { FilterDrawer, type Facet } from "./FilterDrawer";

export interface BrandLink {
  slug: string;
  label: string;
  count: number;
}

interface CollectionBrowserProps {
  products: Product[];
  /** In-stock sizes per product id, or null when they could not be read. */
  sizeIndex: Record<number, string[]> | null;
  /** Every size present in this collection, already in ladder order. */
  allSizes: string[];
  /** Sibling collections for the "shop op merk" row. */
  brandLinks: BrandLink[];
  activeSlug: string;
}

const PRICE_BUCKETS = [
  { value: "a", label: "Tot € 150", min: 0, max: 15000 },
  { value: "b", label: "€ 150 – € 250", min: 15000, max: 25000 },
  { value: "c", label: "€ 250 – € 500", min: 25000, max: 50000 },
  { value: "d", label: "€ 500 en meer", min: 50000, max: Infinity },
] as const;

const SORTS = [
  { value: "featured", label: "Aanbevolen" },
  { value: "new", label: "Nieuwste eerst" },
  { value: "asc", label: "Prijs: laag – hoog" },
  { value: "desc", label: "Prijs: hoog – laag" },
  { value: "discount", label: "Hoogste korting" },
] as const;

type SortKey = (typeof SORTS)[number]["value"];

function cents(p: Product): number {
  const n = parseInt(p.prices.price, 10);
  return Number.isNaN(n) ? 0 : n;
}

/** A variable product with no published variations reports a price of 0. */
function priced(p: Product): boolean {
  return cents(p) > 0;
}

function discountPct(p: Product): number {
  const now = parseInt(p.prices.price, 10);
  const was = parseInt(p.prices.regular_price, 10);
  if (!now || !was || was <= now) return 0;
  return Math.round(((was - now) / was) * 100);
}

/**
 * Filtering, sorting and the grid.
 *
 * Everything runs on a list the server already fetched: no request per tick,
 * so a size or brand lands instantly and the counts move with it. The filter
 * state deliberately does not live in the URL — a collection page is browsed,
 * not deep-linked mid-sift, and a querystring that changes on every checkbox
 * fills the back button with noise.
 */
export function CollectionBrowser({
  products,
  sizeIndex,
  allSizes,
  brandLinks,
  activeSlug,
}: CollectionBrowserProps) {
  const [sizes, setSizes] = useState<string[]>([]);
  const [brands, setBrands] = useState<string[]>([]);
  const [price, setPrice] = useState<string | null>(null);
  const [inStockOnly, setInStockOnly] = useState(false);
  const [sort, setSort] = useState<SortKey>("featured");
  const [open, setOpen] = useState(false);

  /** Brand label per product, computed once. */
  const brandOf = useMemo(() => {
    const map = new Map<number, string>();
    for (const p of products) map.set(p.id, getBrand(p) || "Overig");
    return map;
  }, [products]);

  const brandNames = useMemo(
    () => [...new Set([...brandOf.values()])].sort((a, b) => a.localeCompare(b, "nl")),
    [brandOf]
  );

  /** One predicate per dimension, so a facet can skip its own. */
  const tests = useMemo(
    () => ({
      size: (p: Product) =>
        sizes.length === 0 ||
        (sizeIndex?.[p.id] ?? []).some((s) => sizes.includes(s)),
      brand: (p: Product) =>
        brands.length === 0 || brands.includes(brandOf.get(p.id) ?? ""),
      price: (p: Product) => {
        if (!price) return true;
        const b = PRICE_BUCKETS.find((x) => x.value === price);
        if (!b || !priced(p)) return false;
        const c = cents(p);
        return c >= b.min && c < b.max;
      },
      stock: (p: Product) => !inStockOnly || p.is_in_stock,
    }),
    [sizes, brands, price, inStockOnly, sizeIndex, brandOf]
  );

  const countWhere = useCallback(
    (skip: keyof typeof tests, extra: (p: Product) => boolean) =>
      products.reduce((n, p) => {
        for (const key of Object.keys(tests) as (keyof typeof tests)[]) {
          if (key !== skip && !tests[key](p)) return n;
        }
        return extra(p) ? n + 1 : n;
      }, 0),
    [products, tests]
  );

  const sizeFacets: Facet[] = useMemo(() => {
    if (!sizeIndex || allSizes.length === 0) return [];
    return allSizes.map((s) => ({
      value: s,
      label: s,
      count: countWhere("size", (p) => (sizeIndex[p.id] ?? []).includes(s)),
    }));
  }, [allSizes, sizeIndex, countWhere]);

  const brandFacets: Facet[] = useMemo(
    () =>
      brandNames.map((b) => ({
        value: b,
        label: b,
        count: countWhere("brand", (p) => brandOf.get(p.id) === b),
      })),
    [brandNames, brandOf, countWhere]
  );

  const priceFacets: Facet[] = useMemo(
    () =>
      PRICE_BUCKETS.map((b) => ({
        value: b.value,
        label: b.label,
        count: countWhere("price", (p) => {
          if (!priced(p)) return false;
          const c = cents(p);
          return c >= b.min && c < b.max;
        }),
      })).filter((f) => f.count > 0),
    [countWhere]
  );

  const filtered = useMemo(() => {
    const list = products.filter(
      (p) => tests.size(p) && tests.brand(p) && tests.price(p) && tests.stock(p)
    );
    const by: Record<SortKey, (a: Product, b: Product) => number> = {
      featured: () => 0,
      new: (a, b) => b.id - a.id,
      // Priceless products sink to the bottom either way: a "0" would
      // otherwise head the cheapest-first list with a shoe nobody can buy.
      asc: (a, b) =>
        Number(priced(b)) - Number(priced(a)) || cents(a) - cents(b),
      desc: (a, b) =>
        Number(priced(b)) - Number(priced(a)) || cents(b) - cents(a),
      discount: (a, b) => discountPct(b) - discountPct(a),
    };
    return sort === "featured" ? list : [...list].sort(by[sort]);
  }, [products, tests, sort]);

  const active: { key: string; label: string; clear: () => void }[] = [
    ...sizes.map((s) => ({
      key: `s-${s}`,
      label: `Maat ${s}`,
      clear: () => setSizes((v) => v.filter((x) => x !== s)),
    })),
    ...brands.map((b) => ({
      key: `b-${b}`,
      label: b,
      clear: () => setBrands((v) => v.filter((x) => x !== b)),
    })),
    ...(price
      ? [
          {
            key: "p",
            label: PRICE_BUCKETS.find((b) => b.value === price)?.label ?? "Prijs",
            clear: () => setPrice(null),
          },
        ]
      : []),
    ...(inStockOnly
      ? [
          {
            key: "stock",
            label: "Op voorraad",
            clear: () => setInStockOnly(false),
          },
        ]
      : []),
  ];

  const clearAll = () => {
    setSizes([]);
    setBrands([]);
    setPrice(null);
    setInStockOnly(false);
  };

  const toggle = (set: typeof setSizes) => (v: string) =>
    set((cur) => (cur.includes(v) ? cur.filter((x) => x !== v) : [...cur, v]));

  return (
    <>
      {/* Shop op merk — navigation, not a filter: on a single-brand page a
          brand checkbox does nothing, but jumping to a neighbour always does. */}
      {brandLinks.length > 1 && (
        <nav aria-label="Shop op merk" className="border-b border-[var(--color-border-custom)]">
          <div className="shell py-3.5">
            <div className="relative flex items-center gap-3">
              <span className="eyebrow hidden flex-shrink-0 text-muted sm:block">
                Shop op merk
              </span>
              <span
                aria-hidden="true"
                className="pointer-events-none absolute inset-y-0 right-0 w-14 bg-gradient-to-l from-background to-transparent"
              />
              <div className="rail scrollbar-hide !gap-2" style={{ "--cols": "auto" } as React.CSSProperties}>
                {brandLinks.map((b) => {
                  const on = b.slug === activeSlug;
                  return (
                    <Link
                      key={b.slug}
                      href={`/collectie/${b.slug}`}
                      aria-current={on ? "page" : undefined}
                      className={[
                        "!w-auto flex-shrink-0 whitespace-nowrap rounded-full border px-3.5 py-2",
                        "text-[11.5px] font-semibold uppercase tracking-[0.1em] transition-colors duration-150",
                        on
                          ? "border-foreground bg-foreground text-background"
                          : "border-[var(--color-border-custom)] text-muted hover:border-foreground hover:text-foreground",
                      ].join(" ")}
                    >
                      {b.label}
                      <span
                        className={`num ml-1.5 text-[10px] font-normal tracking-normal ${
                          on ? "text-background/55" : "text-[var(--color-muted-dark)]"
                        }`}
                      >
                        {b.count}
                      </span>
                    </Link>
                  );
                })}
              </div>
            </div>
          </div>
        </nav>
      )}

      {/* Toolbar. Sticky under the header so filtering stays one tap away
          after forty products of scrolling. */}
      <div className="sticky top-16 z-40 border-b border-[var(--color-border-custom)] bg-background/92 backdrop-blur-md md:top-20">
        <div className="shell flex items-center gap-3 py-3">
          <p className="min-w-0 flex-1 truncate text-[12.5px] text-muted">
            <span className="num font-semibold text-foreground">
              {filtered.length}
            </span>{" "}
            {filtered.length === 1 ? "model" : "modellen"}
            {filtered.length !== products.length && (
              <span className="hidden sm:inline"> van {products.length}</span>
            )}
          </p>

          <label className="relative flex-shrink-0">
            <span className="sr-only">Sorteren</span>
            <select
              value={sort}
              onChange={(e) => setSort(e.target.value as SortKey)}
              className="appearance-none rounded-[3px] border border-[var(--color-border-custom)] bg-background py-2 pl-3 pr-8 text-[12px] font-medium transition-colors hover:border-foreground focus-visible:border-foreground"
            >
              {SORTS.map((s) => (
                <option key={s.value} value={s.value}>
                  {s.label}
                </option>
              ))}
            </select>
            <svg
              aria-hidden="true"
              className="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted"
              width="11"
              height="11"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="2.2"
              strokeLinecap="round"
              strokeLinejoin="round"
            >
              <polyline points="6 9 12 15 18 9" />
            </svg>
          </label>

          <button
            type="button"
            onClick={() => setOpen(true)}
            className="flex flex-shrink-0 items-center gap-2 rounded-[3px] border border-foreground bg-foreground px-3.5 py-2 text-[12px] font-semibold uppercase tracking-[0.09em] text-background transition-colors duration-150 hover:bg-[var(--color-accent)] hover:border-[var(--color-accent)]"
          >
            <svg
              aria-hidden="true"
              width="13"
              height="13"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="1.9"
              strokeLinecap="round"
            >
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
                  className="chip-x group flex items-center gap-1.5 rounded-full border border-[var(--color-border-custom)] bg-[var(--color-bg-off)] py-1.5 pl-3 pr-2.5 text-[11.5px] font-medium hover:border-foreground"
                >
                  {a.label}
                  <svg
                    aria-hidden="true"
                    width="10"
                    height="10"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2.4"
                    strokeLinecap="round"
                    className="text-[var(--color-muted-dark)] group-hover:text-foreground"
                  >
                    <path d="M18 6L6 18M6 6l12 12" />
                  </svg>
                  <span className="sr-only">verwijderen</span>
                </button>
              ))}
              <button
                type="button"
                onClick={clearAll}
                className="ml-1 text-[11.5px] font-semibold uppercase tracking-[0.09em] text-muted underline-offset-4 transition-colors hover:text-foreground hover:underline"
              >
                Wis alles
              </button>
            </div>
          </div>
        )}
      </div>

      <div className="shell py-7 md:py-10">
        {filtered.length === 0 ? (
          <div className="mx-auto max-w-sm py-20 text-center">
            <p className="text-[15px] font-semibold">
              Niets gevonden met deze filters.
            </p>
            <p className="mt-2 text-[13px] leading-relaxed text-muted">
              Probeer een andere maat of een ruimere prijsklasse — of vraag het
              ons even op WhatsApp, vaak kunnen we een maat alsnog regelen.
            </p>
            <div className="mt-6 flex flex-col items-center gap-3 sm:flex-row sm:justify-center">
              <button
                type="button"
                onClick={clearAll}
                className="btn btn--md btn-dark"
              >
                Wis de filters
              </button>
              <a
                href="https://wa.me/31685609553"
                target="_blank"
                rel="noopener noreferrer"
                className="btn btn--md btn-outline"
              >
                Vraag het op WhatsApp
              </a>
            </div>
          </div>
        ) : (
          <div className="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 md:gap-x-5 md:gap-y-11 lg:grid-cols-4">
            {filtered.map((p, i) => (
              <ProductCard key={p.id} product={p} priority={i < 4} />
            ))}
          </div>
        )}
      </div>

      <FilterDrawer
        open={open}
        onClose={() => setOpen(false)}
        sizes={sizeFacets}
        brands={brandFacets}
        prices={priceFacets}
        selectedSizes={sizes}
        selectedBrands={brands}
        selectedPrice={price}
        inStockOnly={inStockOnly}
        onToggleSize={toggle(setSizes)}
        onToggleBrand={toggle(setBrands)}
        onSetPrice={setPrice}
        onToggleInStock={() => setInStockOnly((v) => !v)}
        onClear={clearAll}
        resultCount={filtered.length}
        activeCount={active.length}
      />
    </>
  );
}
