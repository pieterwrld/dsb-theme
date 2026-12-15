"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import {
  formatMoney,
  useCart,
  type CartLine,
  type CartSuggestion,
} from "@/lib/cart";
import { formatCountdown, getDeliveryPlan } from "@/lib/commerce";
import { fill, formatLeadTime } from "@/lib/config";
import { useStoreConfig } from "@/lib/config-context";
import { CarrierMark, PaymentMarks } from "./Marks";
import { Photo } from "./Photo";

/**
 * The cart drawer.
 *
 * Deliberately not full-width on a phone: it stops at 88% so the page stays
 * visible behind it. That strip of shop is what tells you the cart is a
 * layer you can dismiss, not a page you have navigated to — and it keeps the
 * way back one tap wide anywhere on the screen.
 *
 * Nothing here is theatre. The countdown is the shop's real cutoff, so
 * it stops being shown the moment the cutoff passes rather than resetting;
 * the saving is the difference between the regular and sale prices the API
 * gave; the quantity ceiling is what WooCommerce says is on the shelf. There
 * is no free-shipping meter because shipping is free from the first euro, so
 * the bar would start full.
 *
 * Colour: bordeaux owns the checkout button and the saving — the primary
 * action and the sale. The promise strip is ink, not bordeaux, so the one
 * thing worth clicking stays the one red thing in the panel.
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

  const cfg = useStoreConfig();
  const hasPreorder = lines.some((l) => l.preorder);
  const hasStock = lines.some((l) => !l.preorder);
  /* Mixed baskets say how they ship only once the owner has chosen; until
     then the copy promises nothing about combining or splitting. */
  const preorderCopy = !hasPreorder
    ? null
    : hasStock && cfg.commerce.preorder_mixed_cart === "together"
      ? cfg.copy.mixed_cart_together
      : hasStock && cfg.commerce.preorder_mixed_cart === "separate"
        ? cfg.copy.mixed_cart_separate
        : cfg.copy.mixed_cart_unset;

  const panelRef = useRef<HTMLDivElement>(null);
  const closeRef = useRef<HTMLButtonElement>(null);
  const restoreTo = useRef<HTMLElement | null>(null);

  /* The cutoff is clock-dependent, so it is read after mount and refreshed
     while the drawer is open — never rendered on the server, where it would
     be stale by the time anyone saw it. */
  const [plan, setPlan] = useState<ReturnType<typeof getDeliveryPlan> | null>(
    null
  );
  useEffect(() => {
    if (!isOpen) return;
    const tick = () => setPlan(getDeliveryPlan(cfg.commerce));
    tick();
    const id = window.setInterval(tick, 30_000);
    return () => window.clearInterval(id);
  }, [isOpen, cfg.commerce]);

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

  const money = (m: number) => `${currencySymbol} ${formatMoney(m, minorUnit)}`;

  return (
    <div className={`cart-root ${isOpen ? "is-open" : ""}`} aria-hidden={!isOpen}>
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
          <h2 className="flex items-baseline gap-2 text-[14px] font-bold tracking-[0.01em]">
            Winkelwagen
            {count > 0 && (
              <span className="num text-[12.5px] font-semibold text-[var(--color-muted)]">
                {count} {count === 1 ? "artikel" : "artikelen"}
              </span>
            )}
          </h2>
          <button
            ref={closeRef}
            type="button"
            onClick={() => setOpen(false)}
            aria-label="Winkelwagen sluiten"
            className="-mr-1.5 flex h-9 w-9 items-center justify-center rounded-full text-[var(--color-muted)] transition-colors hover:bg-[var(--color-surface)] hover:text-foreground"
          >
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" aria-hidden>
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
          </button>
        </header>

        {/* The promise, in green. Two facts, both true for this basket: what
            shipping costs, and how long is left to catch today's van. Green
            because both are good news and neither is an action — bordeaux is
            reserved for the one button worth pressing, and ink read as a
            warning strip. The shade is a step below the token green so white
            text clears AA on it (5.4:1); #12a150 manages only 3.4. */}
        {count > 0 && (
          <div className="flex flex-wrap items-center gap-x-4 gap-y-1 bg-[var(--color-success-deep)] px-5 py-2.5 text-[12px] text-white">
            {cfg.commerce.free_shipping && (
              <span className="flex items-center gap-1.5 font-semibold">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden className="flex-shrink-0">
                  <polyline points="20 6 9 17 4 12" />
                </svg>
                {cfg.copy.free_shipping}
              </span>
            )}
            {preorderCopy ? (
              <span className="text-white/90">{preorderCopy}</span>
            ) : plan?.beforeCutoff && plan.minutesLeft !== null ? (
              <span className="flex items-center gap-1.5 text-white/90">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden className="flex-shrink-0">
                  <circle cx="12" cy="12" r="9" />
                  <path d="M12 7.5V12l3 1.8" />
                </svg>
                Nog{" "}
                <span className="num font-semibold text-white">
                  {formatCountdown(plan.minutesLeft)}
                </span>{" "}
                voor verzending vandaag
              </span>
            ) : plan ? (
              <span className="text-white/90">
                Verwachte bezorging:{" "}
                <span className="text-white">{plan.deliveryLabel.toLowerCase()}</span>
              </span>
            ) : null}
          </div>
        )}

        <div className="cart-body">
          {count === 0 ? (
            <EmptyCart onClose={() => setOpen(false)} picks={picks} />
          ) : (
            <>
              <ul className="divide-y divide-[var(--color-border-custom)] px-5">
                {lines.map((line) => (
                  <Row
                    key={line.key}
                    line={line}
                    money={money}
                    onQty={(q) => setQty(line.key, q)}
                    onRemove={() => remove(line.key)}
                    onNavigate={() => setOpen(false)}
                  />
                ))}
              </ul>

              {/* px-5 on the section, not on the heading. `.rail` bleeds
                  its own gutter outward with a negative inline margin, so it
                  needs a parent whose padding cancels it — inside .shell on
                  a page that happens for free, in here it did not, and the
                  rail hung 20px past both edges of the panel. Since
                  `overflow-y: auto` forces overflow-x to `auto` too, that
                  became a horizontal scrollbar across the whole cart. */}
              {picks.length > 0 && (
                <section className="mt-1 border-t border-[var(--color-border-custom)] bg-[var(--color-bg-off)] px-5 py-4">
                  <h3 className="text-[12px] font-bold tracking-[0.01em]">
                    Maak je look compleet
                  </h3>
                  <Suggestions picks={picks} onNavigate={() => setOpen(false)} />
                </section>
              )}
            </>
          )}
        </div>

        {count > 0 && (
          <footer className="border-t border-[var(--color-border-custom)] px-5 pb-5 pt-4">
            <dl className="space-y-1.5 text-[13px]">
              <div className="flex items-baseline justify-between gap-3">
                <dt className="text-[var(--color-muted)]">Subtotaal</dt>
                <dd className="num font-medium">{money(subtotalMinor + savedMinor)}</dd>
              </div>
              {savedMinor > 0 && (
                <div className="flex items-baseline justify-between gap-3">
                  <dt className="text-[var(--color-accent)]">Korting</dt>
                  <dd className="num font-semibold text-[var(--color-accent)]">
                    &minus;{money(savedMinor)}
                  </dd>
                </div>
              )}
              <div className="flex items-baseline justify-between gap-3">
                <dt className="text-[var(--color-muted)]">Verzending</dt>
                {cfg.commerce.free_shipping ? (
                  <dd className="text-[12.5px] font-semibold text-[var(--color-success)]">Gratis</dd>
                ) : (
                  <dd className="text-[12.5px] text-[var(--color-muted)]">Bij afrekenen</dd>
                )}
              </div>
              <div className="flex items-baseline justify-between gap-3 border-t border-[var(--color-border-custom)] pt-2.5">
                <dt className="text-[13.5px] font-bold">Totaal</dt>
                <dd className="price-xl text-[20px] font-bold leading-none">
                  {money(subtotalMinor)}
                </dd>
              </div>
            </dl>

            <p className="mt-1.5 text-right text-[11px] text-[var(--color-muted)]">
              Incl. btw
            </p>

            <a
              href={cfg.pages.checkout}
              className="mt-3 flex h-[56px] items-center justify-center gap-3 rounded-[4px] bg-[var(--color-accent)] px-4 text-[13px] font-bold uppercase tracking-[0.1em] text-white transition-[background-color,transform] duration-200 hover:bg-[var(--color-accent-deep)] active:scale-[0.99]"
            >
              <span>Afrekenen</span>
              <span aria-hidden className="h-3.5 w-px bg-white/30" />
              <span className="num font-semibold tracking-normal">
                {money(subtotalMinor)}
              </span>
            </a>

            {/* The last three doubts, answered at the button rather than a
                scroll away: who takes the money, who carries the parcel, and
                what happens if it is wrong. Centred under the button, because
                a row of marks pushed to one edge reads as leftovers. */}
            <div className="mt-3.5 flex items-center justify-center gap-1.5">
              <PaymentMarks methods={cfg.commerce.payment_methods} />
              {cfg.commerce.carrier && (
                <>
                  <span className="flex h-[30px] items-center rounded-[4px] border border-[var(--color-border-custom)] bg-white px-2">
                    <CarrierMark carrier={cfg.commerce.carrier} height={19} />
                  </span>
                  <span className="sr-only">Verzonden met {cfg.commerce.carrier}</span>
                </>
              )}
            </div>

            <p className="mt-3 flex flex-wrap items-center justify-center gap-x-2.5 gap-y-1 border-t border-[var(--color-border-custom)] pt-3 text-[11.5px] text-[var(--color-muted)]">
              <span className="flex items-center gap-1.5">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden className="flex-shrink-0">
                  <path d="M16 20v-1.6a3.4 3.4 0 0 0-3.4-3.4H6.4A3.4 3.4 0 0 0 3 18.4V20" />
                  <circle cx="9.5" cy="7.6" r="3.4" />
                  <path d="M21 20v-1.6a3.4 3.4 0 0 0-2.6-3.3M15.4 4.3a3.4 3.4 0 0 1 0 6.6" />
                </svg>
                {cfg.commerce.customers_served} tevreden klanten
              </span>
              <span aria-hidden className="h-3 w-px bg-[var(--color-border-custom)]" />
              <span>{fill(cfg.copy.returns, cfg)}</span>
            </p>
          </footer>
        )}
      </div>
    </div>
  );
}

function Row({
  line,
  money,
  onQty,
  onRemove,
  onNavigate,
}: {
  line: CartLine;
  money: (m: number) => string;
  onQty: (qty: number) => void;
  onRemove: () => void;
  onNavigate: () => void;
}) {
  const cfg = useStoreConfig();
  const capped = line.qty >= line.maxQty;
  const lead = formatLeadTime(line.leadTime);

  return (
    <li className="flex gap-3.5 py-4">
      <Link
        href={`/product/${line.slug}`}
        onClick={onNavigate}
        className="relative block h-[88px] w-[72px] flex-shrink-0 overflow-hidden rounded-[3px] bg-[var(--color-surface)]"
      >
        {line.image && (
          <Photo src={line.image} alt="" sizes="72px" className="object-cover" />
        )}
      </Link>

      <div className="flex min-w-0 flex-1 flex-col">
        <div className="flex items-start justify-between gap-2">
          <div className="min-w-0">
            {line.brand && (
              <p className="truncate text-[10px] font-bold uppercase tracking-[0.07em] text-[var(--color-muted)]">
                {line.brand}
              </p>
            )}
            <Link
              href={`/product/${line.slug}`}
              onClick={onNavigate}
              className="mt-0.5 block truncate text-[13px] font-semibold leading-snug hover:underline"
            >
              {line.name}
            </Link>
          </div>
          <button
            type="button"
            onClick={onRemove}
            aria-label={`${line.name} verwijderen`}
            className="-mr-1 -mt-1 flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full text-[var(--color-muted-dark)] transition-colors hover:bg-[var(--color-surface)] hover:text-[var(--color-accent)]"
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" aria-hidden>
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
          </button>
        </div>

        <div className="mt-1.5 flex flex-wrap items-center gap-1.5">
          {line.size && (
            <span className="num rounded-[3px] border border-[var(--color-border-custom)] px-1.5 py-[3px] text-[11px] font-medium">
              Maat {line.size}
            </span>
          )}
          {line.preorder && (
            <span className="rounded-[3px] border border-[var(--color-preorder-line)] bg-[var(--color-preorder-bg)] px-1.5 py-[3px] text-[10.5px] font-semibold text-[var(--color-preorder)]">
              {lead ? fill(cfg.copy.preorder_cart, cfg, { lead_time: lead }) : cfg.copy.stock_preorder}
            </span>
          )}
        </div>

        <div className="mt-auto flex items-end justify-between gap-3 pt-2.5">
          <div className="flex items-center rounded-[3px] border border-[var(--color-border-custom)]">
            <button
              type="button"
              onClick={() => onQty(line.qty - 1)}
              aria-label="Aantal verlagen"
              className="flex h-8 w-8 items-center justify-center text-[var(--color-muted)] transition-colors hover:text-foreground"
            >
              <svg width="12" height="12" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" aria-hidden>
                <path d="M5 12h14" />
              </svg>
            </button>
            <span className="num w-6 text-center text-[12.5px] font-semibold" aria-live="polite">
              {line.qty}
            </span>
            <button
              type="button"
              onClick={() => onQty(line.qty + 1)}
              disabled={capped}
              aria-label="Aantal verhogen"
              className="flex h-8 w-8 items-center justify-center text-[var(--color-muted)] transition-colors hover:text-foreground disabled:opacity-30 disabled:hover:text-[var(--color-muted)]"
            >
              <svg width="12" height="12" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" aria-hidden>
                <path d="M12 5v14M5 12h14" />
              </svg>
            </button>
          </div>

          <div className="text-right">
            {line.originalMinor && line.originalMinor > line.priceMinor && (
              <p className="num text-[11px] leading-none text-[var(--color-muted)] line-through">
                {money(line.originalMinor * line.qty)}
              </p>
            )}
            <p className="num mt-0.5 text-[14px] font-bold leading-none">
              {money(line.priceMinor * line.qty)}
            </p>
          </div>
        </div>

        {capped && (
          <p className="mt-1.5 text-[11px] text-[var(--color-muted)]">
            Dit is alles wat we van maat {line.size} op voorraad hebben.
          </p>
        )}
      </div>
    </li>
  );
}

/**
 * The empty state.
 *
 * It used to be a bag icon pinned to the top of a 700px white panel, with the
 * rest of the panel blank — nothing to look at and nothing to do. Now the
 * message sits in the middle of the space it is given, and the bestsellers
 * that fill the drawer's rail when there IS something in the basket fill it
 * when there is not. Those are the shop's own bestseller selection from the
 * API, so the panel stops being empty without anything being invented.
 */
function EmptyCart({
  onClose,
  picks,
}: {
  onClose: () => void;
  picks: CartSuggestion[];
}) {
  return (
    <div className="flex min-h-full flex-col">
      <div className="flex flex-1 flex-col items-center justify-center px-8 py-12 text-center">
        <span className="relative flex h-[72px] w-[72px] items-center justify-center rounded-full bg-[var(--color-bg-off)]">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.4" strokeLinecap="round" strokeLinejoin="round" aria-hidden className="text-[var(--color-muted-dark)]">
            <path d="M6 7h12l-1 12H7L6 7z" />
            <path d="M9 7V5.5a3 3 0 0 1 6 0V7" />
          </svg>
          <span
            aria-hidden
            className="absolute inset-0 rounded-full ring-1 ring-inset ring-[var(--color-border-custom)]"
          />
        </span>
        <p className="mt-5 text-[15.5px] font-semibold">
          Je winkelwagen is leeg
        </p>
        <p className="mt-2 max-w-[26ch] text-[12.5px] leading-relaxed text-[var(--color-muted)]">
          Alles wat je op de site ziet is op voorraad of op pre-order te
          bestellen.
        </p>
        <Link
          href="/collectie/alle-producten"
          onClick={onClose}
          className="btn btn-dark mt-7"
        >
          Shop de collectie
        </Link>
        <Link
          href="/collectie/sale"
          onClick={onClose}
          className="link-draw mt-4 text-[12.5px] font-semibold text-[var(--color-accent)]"
        >
          Of bekijk de sale &rarr;
        </Link>
      </div>

      {picks.length > 0 && (
        <section className="border-t border-[var(--color-border-custom)] bg-[var(--color-bg-off)] px-5 py-4">
          <h3 className="text-[12px] font-bold tracking-[0.01em]">
            Waar anderen mee begonnen
          </h3>
          <Suggestions picks={picks} onNavigate={onClose} />
        </section>
      )}
    </div>
  );
}

/**
 * The drawer's product rail. One definition, used by both the filled and the
 * empty state — the gutter has to match the section's padding or `.rail`
 * bleeds past the panel, and that is a thing to get right once.
 */
function Suggestions({
  picks,
  onNavigate,
}: {
  picks: CartSuggestion[];
  onNavigate: () => void;
}) {
  return (
    <div
      className="rail scrollbar-hide mt-3"
      style={
        {
          "--rail-gutter": "1.25rem",
          "--cols": "3.1",
        } as React.CSSProperties
      }
    >
      {picks.map((p) => (
        <Link
          key={p.slug}
          href={`/product/${p.slug}`}
          onClick={onNavigate}
          className="group block"
        >
          <span className="relative block aspect-square overflow-hidden rounded-[3px] bg-white">
            {p.image && (
              <Photo
                src={p.image}
                alt=""
                sizes="110px"
                className="object-cover transition-transform duration-500 group-hover:scale-[1.05]"
              />
            )}
          </span>
          <span className="mt-1.5 block truncate text-[10.5px] font-semibold uppercase tracking-[0.05em] text-[var(--color-muted)]">
            {p.brand}
          </span>
          <span className="num block text-[11.5px] font-semibold">
            {p.price}
          </span>
        </Link>
      ))}
    </div>
  );
}
