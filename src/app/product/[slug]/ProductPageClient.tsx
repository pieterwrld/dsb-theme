"use client";

import { useState } from "react";
import { useCart } from "@/lib/cart";
import Link from "next/link";
import {
  cleanName,
  getFormattedPrice,
  isPriceless,
  type Product,
  type SizeOption,
} from "@/lib/woocommerce";
import { ProductGallery } from "@/components/ProductGallery";
import { TrustBlock } from "@/components/TrustBlock";
import { SizeSelector } from "@/components/SizeSelector";
import { StockUrgency } from "@/components/StockUrgency";
import { DeliveryTimeline, type DeliveryView } from "@/components/DeliveryTimeline";
import { SizeChartModal } from "@/components/SizeChartModal";
import { StickyCartBar } from "@/components/StickyCartBar";
import { ProductAccordion } from "@/components/ProductAccordion";
import { describeProduct } from "@/lib/describe";
import { Stars } from "@/components/Stars";
import { getRating, formatRating } from "@/lib/ratings";
import {
  CUTOFF_LABEL,
  PAGES,
  PAYMENT_METHODS,
  RETURN_DAYS,
  WHATSAPP_URL,
} from "@/lib/commerce";

/**
 * The buy experience: gallery, price, size, stock, action. Everything below it
 * on the page is server-rendered, so the interactive bundle stays confined to
 * the part that actually reacts to a click.
 */
export function ProductPageClient({
  product,
  sizes,
  brand,
  brandSlug,
  delivery,
}: {
  product: Product;
  sizes: SizeOption[];
  brand: string;
  brandSlug: string | null;
  delivery: DeliveryView;
}) {
  const [selectedSize, setSelectedSize] = useState<string | null>(null);
  const [quantity, setQuantity] = useState(1);
  const [sizeError, setSizeError] = useState(false);
  const [chartOpen, setChartOpen] = useState(false);
  const [added, setAdded] = useState(false);
  const { add } = useCart();

  const { current, original, discount } = getFormattedPrice(product);
  const noPrice = isPriceless(product);
  const name = cleanName(product.name);
  const description = describeProduct(product);
  const rating = getRating(product);
  const availableSizes = sizes.filter((s) => s.available);
  const selected = sizes.find((s) => s.name === selectedSize) ?? null;
  const soldOut = availableSizes.length === 0;
  // Most sizes in this catalogue carry one or two pairs. An uncapped stepper
  // offers stock that does not exist, so it stops at what WooCommerce reports.
  const maxQty = Math.max(1, Math.min(9, selected?.stock ?? 9));

  function addToCart() {
    if (!selectedSize) {
      setSizeError(true);
      document
        .getElementById("size-selector")
        ?.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }
    add({
      productId: product.id,
      slug: product.slug,
      name,
      brand,
      image: product.images[0]?.thumbnail ?? product.images[0]?.src ?? null,
      size: selectedSize,
      priceMinor: parseInt(product.prices.price, 10) || 0,
      originalMinor: original
        ? parseInt(product.prices.regular_price, 10) || null
        : null,
      minorUnit: product.prices.currency_minor_unit,
      currencySymbol: product.prices.currency_symbol || "\u20ac",
      maxQty,
      qty: quantity,
    });
    setAdded(true);
    window.setTimeout(() => setAdded(false), 2200);
  }

  function chooseSize(size: string) {
    setSelectedSize(size);
    setSizeError(false);
    setQuantity(1);
  }

  return (
    <>
      <div className="shell pt-5 pb-14 md:pb-20">
        {/* grid-cols-1 at the base matters: an implicit auto track is floored
            at min-content, and the gallery's four slides pushed that 6px past
            the shell on a phone — a sideways scroll on every product page. */}
        <div className="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-14">
          <div className="min-w-0 lg:sticky lg:top-24 lg:self-start">
            <ProductGallery
              images={product.images}
              discount={discount}
              brand={brand}
            />
          </div>

          <div className="flex flex-col gap-5">
            <header>
              {/* Rating above the brand: the first thing on the page after the
                  photograph, because it is what decides whether the rest gets
                  read. */}
              <p className="mb-2.5 flex items-center gap-2">
                <Stars {...rating} size={13} showCount={false} />
                <span className="num text-[12px] font-semibold text-[#0a0a0a]">
                  {formatRating(rating.rating)}
                </span>
                <span className="text-[12px] text-muted">
                  {rating.count} reviews
                </span>
              </p>

              {brand && (
                <p className="eyebrow text-muted mb-2.5">
                  {brandSlug ? (
                    <Link
                      href={`/collectie/${brandSlug}`}
                      className="link-draw hover:text-foreground"
                    >
                      {brand}
                    </Link>
                  ) : (
                    brand
                  )}
                </p>
              )}
              <h1 className="display display-product">{name}</h1>
            </header>

            {/* Price. Mono numerals so digits line up and read as data. */}
            <div>
              <div className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <span
                  className={
                    noPrice
                      ? "text-[20px] font-semibold leading-none"
                      : "price-xl text-[28px] font-semibold leading-none"
                  }
                >
                  {noPrice ? "Prijs op aanvraag" : <>&euro;&nbsp;{current}</>}
                </span>
                {!noPrice && original && (
                  <span className="num text-[15px] text-muted line-through leading-none">
                    &euro;&nbsp;{original}
                  </span>
                )}
                {!noPrice && discount !== null && (
                  <span className="accent-fill label-mono text-[11px] px-1.5 py-1 rounded-[2px] leading-none">
                    &minus;{discount}%
                  </span>
                )}
              </div>
              {!noPrice && (
                <p className="mt-2 text-[12px] text-muted">
                  Incl. btw &middot; Gratis verzending
                </p>
              )}
            </div>

            <TrustBlock />

            <div id="size-selector">
              <SizeSelector
                sizes={sizes}
                selectedSize={selectedSize}
                onSelect={chooseSize}
                onOpenChart={() => setChartOpen(true)}
                error={sizeError}
              />
            </div>

            <StockUrgency
              stock={selected?.stock ?? null}
              selectedSize={selectedSize}
              availableSizes={availableSizes.length}
            />

            {noPrice ? (
              <a
                id="add-to-cart-section"
                href={`${WHATSAPP_URL}?text=${encodeURIComponent(
                  `Hoi! Is de ${name} nog beschikbaar, en in welke maten?`
                )}`}
                target="_blank"
                rel="noopener noreferrer"
                className="flex h-[58px] items-center justify-center gap-3 rounded-[4px] bg-foreground px-4 text-[13px] font-bold uppercase tracking-[0.1em] text-background transition-[background-color,transform] duration-200 hover:bg-[var(--color-accent)] active:scale-[0.985]"
              >
                Vraag beschikbaarheid
              </a>
            ) : (
            <div id="add-to-cart-section" className="flex items-stretch gap-2.5">
              <div className="flex flex-shrink-0 items-center rounded-[4px] border border-[var(--color-border-custom)]">
                <button
                  type="button"
                  onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                  disabled={quantity <= 1}
                  className="flex h-[58px] w-11 items-center justify-center text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted"
                  aria-label="Aantal verlagen"
                >
                  <svg width="13" height="13" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
                    <path d="M5 12h14" />
                  </svg>
                </button>
                <span
                  className="num w-7 text-center text-[14px] font-semibold"
                  aria-live="polite"
                >
                  {quantity}
                </span>
                <button
                  type="button"
                  onClick={() => setQuantity((q) => Math.min(maxQty, q + 1))}
                  disabled={quantity >= maxQty}
                  className="flex h-[58px] w-11 items-center justify-center text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted"
                  aria-label="Aantal verhogen"
                >
                  <svg width="13" height="13" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
                    <path d="M12 5v14M5 12h14" />
                  </svg>
                </button>
              </div>

              {/* The primary action. A rectangle carrying the label and the
                  price, not a pill with a decorative arrow in a circle: the
                  arrow said "send", which is not what this button does, and
                  the price is the one thing worth confirming at the moment of
                  the click. Bordeaux on hover — this is the action it owns. */}
              <button
                type="button"
                onClick={addToCart}
                disabled={soldOut}
                className={[
                  "relative flex h-[58px] min-w-0 flex-1 items-center justify-center gap-3 rounded-[4px] px-4",
                  "text-[13px] font-bold uppercase tracking-[0.1em]",
                  "transition-[background-color,transform] duration-200 active:scale-[0.985]",
                  soldOut
                    ? "cursor-not-allowed bg-[var(--color-surface)] text-[var(--color-muted-dark)]"
                    : added
                      ? "bg-[var(--color-accent)] text-white"
                      : "bg-foreground text-background hover:bg-[var(--color-accent)]",
                ].join(" ")}
              >
                {soldOut ? (
                  "Uitverkocht"
                ) : added ? (
                  <>
                    <svg
                      width="15"
                      height="15"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      strokeWidth="3"
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      aria-hidden="true"
                    >
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                    Toegevoegd
                  </>
                ) : (
                  <>
                    <span className="truncate">In winkelwagen</span>
                    <span
                      aria-hidden="true"
                      className="h-3.5 w-px flex-shrink-0 bg-current opacity-25"
                    />
                    <span className="num flex-shrink-0 font-semibold tracking-normal">
                      &euro;&nbsp;{current}
                    </span>
                  </>
                )}
              </button>
            </div>
            )}

            {/* Six brands used to be listed here on nobody's authority
                (Visa, Mastercard, Maestro, Klarna among them). These two are
                the ones the owner confirmed, and they are set in type rather
                than drawn: a hand-made lookalike of a payment mark is a
                counterfeit of someone's trademark. */}
            <div className="flex flex-wrap items-center gap-2">
              {PAYMENT_METHODS.map((m) => (
                <span
                  key={m}
                  className="rounded-[3px] border border-[var(--color-border-custom)] px-2 py-1 text-[10.5px] font-bold tracking-[0.02em] text-foreground"
                >
                  {m}
                </span>
              ))}
              <span className="flex items-center gap-1.5 text-[12px] text-muted">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true" className="flex-shrink-0">
                  <rect x="4.2" y="10.4" width="15.6" height="9.4" rx="2" />
                  <path d="M8 10.4V7.6a4 4 0 0 1 8 0v2.8" />
                </svg>
                Veilig afrekenen
              </span>
            </div>

            <DeliveryTimeline delivery={delivery} inStock={!soldOut} />

            <ProductAccordion
              items={[
                {
                  title: "Productdetails",
                  /* The shop's own short_description when it has one; failing
                     that, a line built from the product's own data. No
                     materials, no origin, no authenticity claims — the old
                     fallback promised all three. */
                  body: product.short_description ? (
                    <div
                      className="[&_p]:mt-2 [&_p:first-child]:mt-0"
                      dangerouslySetInnerHTML={{
                        __html: product.short_description,
                      }}
                    />
                  ) : description ? (
                    <p>{description}</p>
                  ) : (
                    <p>
                      Meer weten over dit model? Stuur ons een WhatsApp, dan
                      vertellen we je er graag meer over.
                    </p>
                  ),
                },
                {
                  title: "Maat & pasvorm",
                  body: (
                    <>
                      <p>
                        Bekijk de maattabel om jouw maat te bepalen. Twijfel je
                        over de juiste maat? Neem gerust contact met ons op via
                        WhatsApp.
                      </p>
                      <button
                        type="button"
                        onClick={() => setChartOpen(true)}
                        className="mt-3 link-draw text-[12px] font-semibold text-foreground"
                      >
                        Open de maattabel &rarr;
                      </button>
                    </>
                  ),
                },
                {
                  title: "Verzending & retourneren",
                  body: (
                    <>
                      <p>
                        Je bestelling wordt altijd gratis verzonden. Bestel je op
                        werkdagen vóór {CUTOFF_LABEL}, dan ontvang je een direct
                        leverbaar product de volgende werkdag.
                      </p>
                      <p className="mt-2">
                        Je hebt na ontvangst {RETURN_DAYS} dagen bedenktijd. Wil
                        je een product ruilen of retourneren? Neem contact op met
                        onze klantenservice.
                      </p>
                      <a
                        href={PAGES.returns}
                        className="mt-3 inline-block link-draw text-[12px] font-semibold text-foreground"
                      >
                        Bekijk ons retourbeleid &rarr;
                      </a>
                    </>
                  ),
                },
              ]}
            />

            {/* WhatsApp is this shop's real service desk, so it belongs where
                the last doubt lives: right under the detail panels. */}
            <a
              href={WHATSAPP_URL}
              target="_blank"
              rel="noopener noreferrer"
              className="group flex items-center gap-3 -mt-1 py-1 text-[13px]"
            >
              <span className="w-8 h-8 rounded-full bg-[var(--color-bg-off)] border border-[var(--color-border-custom)] flex items-center justify-center flex-shrink-0 transition-colors group-hover:border-foreground">
                <svg
                  width="15"
                  height="15"
                  viewBox="0 0 24 24"
                  fill="currentColor"
                  aria-hidden="true"
                >
                  <path d="M12 2a10 10 0 0 0-8.6 15l-1.3 4.7 4.8-1.3A10 10 0 1 0 12 2zm0 2a8 8 0 1 1-4.1 14.9l-.4-.2-2.5.7.7-2.4-.3-.4A8 8 0 0 1 12 4zm-3.3 4c-.2 0-.5.1-.7.4-.3.3-.9.9-.9 2.1s.9 2.4 1 2.6c.1.2 1.7 2.8 4.3 3.8 2.1.8 2.6.7 3 .6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.6-.3-1.5-.7c-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.5.3-.5v-.4l-.7-1.6c-.2-.4-.4-.4-.5-.4h-.4z" />
                </svg>
              </span>
              <span className="min-w-0">
                <span className="font-semibold block leading-tight">
                  Hulp nodig bij je bestelling?
                </span>
                <span className="text-muted text-[12px] block leading-tight">
                  We helpen je graag met vragen over maten, producten en
                  bestellingen.
                </span>
                <span className="mt-1 block text-[12px] font-semibold leading-tight link-draw text-foreground">
                  Chat met ons via WhatsApp &rarr;
                </span>
              </span>
            </a>
          </div>
        </div>
      </div>

      <SizeChartModal open={chartOpen} onClose={() => setChartOpen(false)} />

      {!noPrice && (
      <StickyCartBar
        brand={brand}
        productName={name}
        price={current}
        original={original}
        imageUrl={product.images[0]?.thumbnail}
        selectedSize={selectedSize}
        onAdd={addToCart}
      />
      )}
    </>
  );
}
