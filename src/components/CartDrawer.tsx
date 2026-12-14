"use client";

import Image from "next/image";
import Link from "next/link";
import { useEffect, useRef } from "react";
import { formatMoney, useCart } from "@/lib/cart";
import {
  CUSTOMERS_SERVED,
  DELIVERY_PROMISE_SHORT,
  PAGES,
  PAYMENT_METHODS,
  RETURN_DAYS,
} from "@/lib/commerce";

/**
 * The cart drawer.
 *
 * Deliberately not full-width on a phone: it stops at 88% so the page stays
 * visible behind it. That strip of shop is what tells you the cart is a
 * layer you can dismiss, not a page you have navigated to — and it keeps the
 * way back one tap wide anywhere on the screen.
 *
 * No countdown, no "reserved for 10 minutes", no free-shipping meter.
 * Shipping here is free from the first euro, so a meter would have nothing
 * to fill; a timer would be theatre. What is left is what actually moves an
 * order along: the sizes you picked, what it costs, what you save, and who
 * you are buying from.
 */
export function CartDrawer() {
  const {
    lines,
    count,
    subtotalMinor,
    savedMinor,
    minorUnit,
    currencySymbol,
    isOpen,
    setOpen,
    setQty,
    remove,
    suggestions,
  } = useCart();

  /* Nothing already in the basket is worth suggesting back. */
  const inCart = new Set(lines.map((l) => l.slug));
  const picks = suggestions.filter((s) => !inCart.has(s.slug)).slice(0, 8);

  const panelRef = useRef<HTMLDivElement>(null);
  const closeRef = useRef<HTMLButtonElement>(null);
  const restoreTo = useRef<HTMLElement | null>(null);

  useEffect(() => {
    if (!isOpen) return;
    restoreTo.current = document.activeElement as HTMLElement | null;
    closeRef.current?.focus();

    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") {
        setOpen(false);
        return;
      }
      if (e.key !== "Tab" || !panelRef.current) return;
      /* Keep Tab inside the drawer: the page behind it is inert to a mouse,
         so it should be inert to a keyboard too. */
      const focusable = panelRef.current.querySelectorAll<HTMLElement>(
        'a[href], button:not([disabled]), input, [tabindex]:not([tabindex="-1"])'
      );
      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    };

    const { overflow, paddingRight } = document.body.style;
    const gap = window.innerWidth - document.documentElement.clientWidth;
    document.body.style.overflow = "hidden";
    if (gap > 0) document.body.style.paddingRight = `${gap}px`;
    document.addEventListener("keydown", onKey);

    return () => {
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = overflow;
      document.body.style.paddingRight = paddingRight;
      restoreTo.current?.focus?.();
    };
  }, [isOpen, setOpen]);

  return (
    <div
      className={`cart-root ${isOpen ? "is-open" : ""}`}
      aria-hidden={!isOpen}
    >
      <button
        type="button"
        className="cart-scrim"
        tabIndex={-1}
        aria-label="Winkelwagen sluiten"
        onClick={() => setOpen(false)}
      />

      <div
        ref={panelRef}
        role="dialog"
        aria-modal="true"
        aria-label="Winkelwagen"
        className="cart-panel"
      >
        <header className="flex items-center justify-between gap-3 border-b border-[var(--color-border-custom)] px-5 py-4">
          <h2 className="text-[14px] font-bold tracking-[0.01em]">
            Winkelwagen
            {count > 0 && (
              <span className="num ml-2 text-[12.5px] font-semibold text-[var(--color-muted)]">
                {count}
              </span>
            )}
          </h2>
          <button
            ref={closeRef}
            type="button"
            onClick={() => setOpen(false)}
            aria-label="Winkelwagen sluiten"
            className="grid h-9 w-9 place-items-center rounded-full text-[#0a0a0a] transition-colors hover:bg-[var(--color-surface)]"
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden>
              <path d="M6 6l12 12M18 6L6 18" strokeLinecap="round" />
            </svg>
          </button>
        </header>

        {/* Shipping here has no threshold, so this states a fact rather than
            metering progress toward one. */}
        <p className="flex items-center gap-2 bg-[var(--color-accent)] px-5 py-2.5 text-[12px] font-semibold text-white">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
            <path d="M1.8 5.4h11.4v10.2H1.8zM13.2 8.9h4.3L21.8 11.6v4h-8.6z" />
            <circle cx="6.2" cy="18.2" r="2" />
            <circle cx="17.5" cy="18.2" r="2" />
          </svg>
          Gratis verzending — altijd, zonder minimum
        </p>

        <div className="cart-body">
          {lines.length === 0 ? (
            <div className="flex flex-col items-center justify-center px-6 py-16 text-center">
              <span className="grid h-14 w-14 place-items-center rounded-full bg-[var(--color-surface)] text-[var(--color-muted)]">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
                  <path d="M3.5 6h16l-1.4 10.4a2 2 0 0 1-2 1.7H6.9a2 2 0 0 1-2-1.7z" />
                  <path d="M8.6 9.2V6.4a3.4 3.4 0 0 1 6.8 0v2.8" />
                </svg>
              </span>
              <p className="mt-4 text-[14px] font-semibold">
                Je winkelwagen is nog leeg
              </p>
              <p className="mt-1.5 max-w-[15rem] text-[12.5px] leading-relaxed text-[var(--color-muted)]">
                Kies een model en maat, dan zie je het hier terug.
              </p>
              <Link
                href="/collectie/alle-producten"
                onClick={() => setOpen(false)}
                className="btn btn--md btn-dark mt-6"
              >
                Shop de collectie
              </Link>
            </div>
          ) : (
            <ul className="divide-y divide-[var(--color-border-custom)]">
              {lines.map((l) => (
                <li key={l.key} className="flex gap-3.5 px-5 py-4">
                  <Link
                    href={`/product/${l.slug}`}
                    onClick={() => setOpen(false)}
                    className="relative block h-[84px] w-[70px] shrink-0 overflow-hidden rounded-[3px] bg-[var(--color-surface)]"
                  >
                    {l.image && (
                      <Image
                        src={l.image}
                        alt={l.name}
                        fill
                        sizes="70px"
                        className="object-cover"
                      />
                    )}
                  </Link>

                  <div className="min-w-0 flex-1">
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        {l.brand && (
                          <p className="eyebrow text-[10px] text-[var(--color-muted)]">
                            {l.brand}
                          </p>
                        )}
                        <Link
                          href={`/product/${l.slug}`}
                          onClick={() => setOpen(false)}
                          className="mt-0.5 block truncate text-[13px] font-semibold leading-snug hover:underline"
                        >
                          {l.name}
                        </Link>
                      </div>
                      <button
                        type="button"
                        onClick={() => remove(l.key)}
                        aria-label={`${l.name} verwijderen`}
                        className="-mr-1 -mt-1 grid h-7 w-7 shrink-0 place-items-center rounded-full text-[var(--color-muted)] transition-colors hover:bg-[var(--color-surface)] hover:text-[#0a0a0a]"
                      >
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden>
                          <path d="M6 6l12 12M18 6L6 18" strokeLinecap="round" />
                        </svg>
                      </button>
                    </div>

                    {l.size && (
                      <p className="mt-1.5 inline-flex items-center rounded-[3px] border border-[var(--color-border-custom)] px-1.5 py-0.5 text-[11px] font-semibold">
                        Maat {l.size}
                      </p>
                    )}

                    <div className="mt-2.5 flex items-end justify-between gap-3">
                      <div className="inline-flex items-center rounded-[3px] border border-[var(--color-border-custom)]">
                        <button
                          type="button"
                          onClick={() => setQty(l.key, l.qty - 1)}
                          aria-label="Aantal verlagen"
                          className="grid h-8 w-8 place-items-center text-[#0a0a0a] transition-colors hover:bg-[var(--color-surface)]"
                        >
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden>
                            <path d="M5 12h14" strokeLinecap="round" />
                          </svg>
                        </button>
                        <span className="num w-7 text-center text-[13px] font-semibold">
                          {l.qty}
                        </span>
                        <button
                          type="button"
                          onClick={() => setQty(l.key, l.qty + 1)}
                          disabled={l.qty >= l.maxQty}
                          aria-label="Aantal verhogen"
                          className="grid h-8 w-8 place-items-center text-[#0a0a0a] transition-colors hover:bg-[var(--color-surface)] disabled:opacity-30"
                        >
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden>
                            <path d="M12 5v14M5 12h14" strokeLinecap="round" />
                          </svg>
                        </button>
                      </div>

                      <p className="text-right">
                        <span className="num block text-[14px] font-bold leading-none">
                          {currencySymbol}&nbsp;
                          {formatMoney(l.priceMinor * l.qty, l.minorUnit)}
                        </span>
                        {l.originalMinor && (
                          <span className="num mt-1 block text-[11.5px] leading-none text-[var(--color-muted)] line-through">
                            {currencySymbol}&nbsp;
                            {formatMoney(l.originalMinor * l.qty, l.minorUnit)}
                          </span>
                        )}
                      </p>
                    </div>

                    {l.qty >= l.maxQty && l.maxQty > 0 && (
                      <p className="mt-2 text-[11px] text-[var(--color-muted)]">
                        Dit is alles wat we van maat {l.size} op voorraad hebben.
                      </p>
                    )}
                  </div>
                </li>
              ))}
            </ul>
          )}

          {picks.length > 0 && (
            <div className="border-t border-[var(--color-border-custom)] px-5 py-5">
              <h3 className="text-[12.5px] font-bold">
                {lines.length ? "Maak je look compleet" : "Veel bekeken"}
              </h3>
              <div
                className="rail mt-3 pb-1"
                style={{ "--rail-gutter": "1.25rem", "--cols": "3.1" } as React.CSSProperties}
              >
                {picks.map((s) => (
                  <Link
                    key={s.slug}
                    href={`/product/${s.slug}`}
                    onClick={() => setOpen(false)}
                    className="group"
                  >
                    <span className="relative block aspect-[4/5] overflow-hidden rounded-[3px] bg-[var(--color-surface)]">
                      {s.image && (
                        <Image
                          src={s.image}
                          alt={s.name}
                          fill
                          sizes="108px"
                          className="object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                        />
                      )}
                    </span>
                    <span className="mt-1.5 block truncate text-[11.5px] font-semibold leading-snug">
                      {s.name}
                    </span>
                    <span className="num block text-[11.5px] text-[var(--color-muted)]">
                      € {s.price}
                    </span>
                  </Link>
                ))}
              </div>
            </div>
          )}
        </div>

        {lines.length > 0 && (
          <footer className="border-t border-[var(--color-border-custom)] bg-white px-5 pb-5 pt-4">
            {savedMinor > 0 && (
              <p className="mb-2 flex items-baseline justify-between text-[12.5px] font-semibold text-[var(--color-accent)]">
                <span>Je bespaart</span>
                <span className="num">
                  {currencySymbol}&nbsp;{formatMoney(savedMinor, minorUnit)}
                </span>
              </p>
            )}
            <p className="flex items-baseline justify-between">
              <span className="text-[13.5px] font-bold">Subtotaal</span>
              <span className="num price-xl text-[20px] font-bold">
                {currencySymbol}&nbsp;{formatMoney(subtotalMinor, minorUnit)}
              </span>
            </p>
            <p className="mt-1 text-[11.5px] text-[var(--color-muted)]">
              Incl. btw · Gratis verzending · {RETURN_DAYS} dagen bedenktijd
            </p>

            <a
              href={PAGES.checkout}
              className="btn btn--lg btn-accent mt-4 w-full justify-center"
            >
              Afrekenen
              <span className="btn__badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden>
                  <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </span>
            </a>

            <div className="mt-3.5 flex flex-wrap items-center justify-center gap-x-3 gap-y-2">
              {PAYMENT_METHODS.map((m) => (
                <span
                  key={m}
                  className="rounded-[3px] border border-[var(--color-border-custom)] px-2 py-1 text-[10.5px] font-bold tracking-[0.02em] text-[#0a0a0a]"
                >
                  {m}
                </span>
              ))}
              <span className="text-[11px] text-[var(--color-muted)]">
                {DELIVERY_PROMISE_SHORT}
              </span>
            </div>

            <p className="mt-3 flex items-center justify-center gap-1.5 text-[11px] text-[var(--color-muted)]">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden>
                <path d="M16 20v-1.6a3.2 3.2 0 0 0-3.2-3.2H6.2A3.2 3.2 0 0 0 3 18.4V20" />
                <circle cx="9.5" cy="7.6" r="3.4" />
                <path d="M21 20v-1.6a3.2 3.2 0 0 0-2.4-3.1M15.4 4.4a3.2 3.2 0 0 1 0 6.2" />
              </svg>
              {CUSTOMERS_SERVED}
            </p>
          </footer>
        )}
      </div>
    </div>
  );
}
