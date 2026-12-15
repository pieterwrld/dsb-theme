"use client";

import { useState } from "react";
import Link from "next/link";
import { useCart } from "@/lib/cart";
import {
  cleanName,
  getFormattedPrice,
  isPriceless,
  type Product,
  type SizeOption,
} from "@/lib/woocommerce";
import { formatLeadTime, whatsappUrl } from "@/lib/config";
import { useStoreConfig } from "@/lib/config-context";
import type { ProductRating } from "@/lib/ratings";
import { ProductGallery } from "@/components/ProductGallery";
import { TrustBlock } from "@/components/TrustBlock";
import { SizeSelector } from "@/components/SizeSelector";
import { BuyStatus, type DeliveryView } from "@/components/BuyStatus";
import { DeliveryTimeline } from "@/components/DeliveryTimeline";
import { SizeChartModal } from "@/components/SizeChartModal";
import { StickyCartBar } from "@/components/StickyCartBar";
import { ProductAccordion } from "@/components/ProductAccordion";
import { RichText } from "@/components/RichText";
import { describeProduct } from "@/lib/describe";
import { Stars } from "@/components/Stars";
import { PaymentMarks } from "@/components/Marks";

/**
 * The buy experience, in the order the owner set:
 *
 *   brand and title · price · size · stock or pre-order status · expected
 *   shipping · the button · payment methods · "Jouw voordelen bij DSB"
 *
 * then the delivery timeline and the product information. Everything below
 * this block is server-rendered, so the interactive bundle stays confined to
 * the part that reacts to a click.
 */
export function ProductPageClient({
  product,
  sizes,
  brand,
  brandHref,
  delivery,
  preorderWindows,
  referencePrice,
  rating,
}: {
  product: Product;
  sizes: SizeOption[];
  brand: string;
  brandHref: string | null;
  delivery: DeliveryView;
  /** Expected delivery window per lead time, keyed "min-max". */
  preorderWindows: Record<string, string>;
  /** Lowest price of the 30 days before a running campaign, formatted. */
  referencePrice: string | null;
  rating: ProductRating | null;
}) {
  const cfg = useStoreConfig();
  const orderable = sizes.filter((s) => s.status !== "sold_out");
  const [selectedSize, setSelectedSize] = useState<string | null>(
    /* One orderable size and nothing else: choosing it is not a decision. */
    sizes.length === 1 && orderable.length === 1 ? sizes[0].name : null
  );
  const [quantity, setQuantity] = useState(1);
  const [sizeError, setSizeError] = useState(false);
  const [chartOpen, setChartOpen] = useState(false);
  const [added, setAdded] = useState(false);
  const { add } = useCart();

  const { current, original, discount } = getFormattedPrice(product);
  const noPrice = isPriceless(product);
  const name = cleanName(product.name);
  const description = describeProduct(product);

  const needsSize = sizes.length > 0;
  const selected = sizes.find((s) => s.name === selectedSize) ?? null;
  const isPreorder = selected?.status === "preorder";
  const unavailable =
    (selected?.status === "sold_out") || (needsSize && orderable.length === 0);
  const leadText = isPreorder ? formatLeadTime(selected?.leadTime) : null;
  const preorderWindow =
    isPreorder && selected?.leadTime
      ? preorderWindows[`${selected.leadTime.min}-${selected.leadTime.max}`] ?? null
      : null;

  /* The stepper stops at what the shop reports for the size. A pre-order has
     no shelf count, so it gets a sober ceiling; the shop checks it again at
     checkout either way. */
  const maxQty = isPreorder ? 2 : Math.max(1, Math.min(9, selected?.stock ?? 9));
  const buttonLabel = isPreorder
    ? cfg.copy.button_preorder
    : unavailable
      ? cfg.copy.button_unavailable
      : cfg.copy.button_add;

  const askHref = whatsappUrl(
    cfg.contact,
    selected
      ? `Hoi! Komt de ${name} in maat ${selected.name} nog terug?`
      : `Hoi! Komt de ${name} nog terug?`
  );

  function addToCart() {
    if (needsSize && !selected) {
      setSizeError(true);
      document
        .getElementById("size-selector")
        ?.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }
    if (unavailable) return;
    add({
      productId: product.id,
      slug: product.slug,
      name,
      brand,
      image: product.images[0]?.thumbnail ?? product.images[0]?.src ?? null,
      size: selected?.name ?? null,
      priceMinor: parseInt(product.prices.price, 10) || 0,
      originalMinor: original
        ? parseInt(product.prices.regular_price, 10) || null
        : null,
      minorUnit: product.prices.currency_minor_unit,
      currencySymbol: product.prices.currency_symbol || "€",
      maxQty,
      qty: Math.min(quantity, maxQty),
      preorder: isPreorder,
      leadTime: isPreorder ? (selected?.leadTime ?? null) : null,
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
            at min-content, and the gallery pushed that past the shell on a
            phone — a sideways scroll on every product page. */}
        <div className="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-14">
          <div className="min-w-0 lg:sticky lg:top-24 lg:self-start">
            <ProductGallery images={product.images} discount={discount} brand={brand} />
          </div>

          <div className="flex min-w-0 flex-col gap-5">
            <header>
              {rating && (
                <p className="mb-3">
                  <Stars rating={rating.rating} count={rating.count} size={17} label />
                </p>
              )}
              {brand && (
                <p className="eyebrow mb-2.5 text-muted">
                  {brandHref ? (
                    <Link href={brandHref} className="link-draw hover:text-foreground">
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
                  <span className="num text-[15px] leading-none text-muted line-through">
                    &euro;&nbsp;{original}
                  </span>
                )}
                {!noPrice && discount !== null && (
                  <span className="accent-fill label-mono rounded-[2px] px-1.5 py-1 text-[11px] leading-none">
                    &minus;{discount}%
                  </span>
                )}
              </div>
              {!noPrice && (
                <p className="mt-2 text-[12px] text-muted">
                  Incl. btw{cfg.commerce.free_shipping ? <> &middot; {cfg.copy.free_shipping}</> : null}
                </p>
              )}
              {/* The price-reduction rule: next to a struck-through price,
                  the lowest price of the 30 days before the reduction. The
                  shop's plugin records it; without it nothing is claimed. */}
              {!noPrice && original && referencePrice && (
                <p className="mt-1 text-[11.5px] text-muted">
                  Laagste prijs van de afgelopen 30 dagen:{" "}
                  <span className="num">&euro;&nbsp;{referencePrice}</span>
                </p>
              )}
            </div>

            {needsSize && (
              <div id="size-selector">
                <SizeSelector
                  sizes={sizes}
                  selectedSize={selectedSize}
                  onSelect={chooseSize}
                  onOpenChart={() => setChartOpen(true)}
                  error={sizeError}
                />
              </div>
            )}

            {!noPrice && (
              <BuyStatus
                sizes={sizes}
                selected={selected}
                delivery={delivery}
                leadTime={leadText}
                askHref={askHref}
              />
            )}

            {noPrice ? (
              <a
                id="add-to-cart-section"
                href={whatsappUrl(cfg.contact, `Hoi! Is de ${name} nog beschikbaar, en in welke maten?`)}
                target="_blank"
                rel="noopener noreferrer"
                className="flex h-[58px] items-center justify-center gap-3 rounded-[4px] bg-foreground px-4 text-[13px] font-bold uppercase tracking-[0.1em] text-background transition-[background-color,transform] duration-200 hover:bg-[var(--color-accent)] active:scale-[0.985]"
              >
                Vraag beschikbaarheid
              </a>
            ) : (
              <div id="add-to-cart-section" className="flex items-stretch gap-2.5">
                {!unavailable && (
                  <div className="flex flex-shrink-0 items-center rounded-[4px] border border-[var(--color-border-custom)]">
                    <button
                      type="button"
                      onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                      disabled={quantity <= 1}
                      className="flex h-[58px] w-9 items-center justify-center text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted sm:w-11"
                      aria-label="Aantal verlagen"
                    >
                      <svg width="13" height="13" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
                        <path d="M5 12h14" />
                      </svg>
                    </button>
                    <span className="num w-7 text-center text-[14px] font-semibold" aria-live="polite">
                      {quantity}
                    </span>
                    <button
                      type="button"
                      onClick={() => setQuantity((q) => Math.min(maxQty, q + 1))}
                      disabled={quantity >= maxQty}
                      className="flex h-[58px] w-9 items-center justify-center text-muted transition-colors hover:text-foreground disabled:opacity-35 disabled:hover:text-muted sm:w-11"
                      aria-label="Aantal verhogen"
                    >
                      <svg width="13" height="13" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
                        <path d="M12 5v14M5 12h14" />
                      </svg>
                    </button>
                  </div>
                )}

                {/* The primary action: a rectangle carrying the label and the
                    price — the one thing worth confirming at the moment of the
                    click. Bordeaux on hover, the action it owns. A pre-order
                    says so on the button itself. */}
                <button
                  type="button"
                  onClick={addToCart}
                  disabled={unavailable}
                  className={[
                    "relative flex h-[58px] min-w-0 flex-1 items-center justify-center rounded-[4px]",
                    "gap-2 px-3 sm:gap-3 sm:px-4",
                    "text-[12px] tracking-[0.05em] sm:text-[13px] sm:tracking-[0.1em]",
                    "font-bold uppercase",
                    "transition-[background-color,transform] duration-200 enabled:active:scale-[0.985]",
                    unavailable
                      ? "cursor-not-allowed bg-[var(--color-surface-2)] text-[var(--color-muted)]"
                      : added
                        ? "bg-[var(--color-accent)] text-white"
                        : isPreorder
                          ? "bg-[var(--color-preorder)] text-white hover:bg-[var(--color-accent)]"
                          : "bg-foreground text-background hover:bg-[var(--color-accent)]",
                  ].join(" ")}
                >
                  {added ? (
                    <>
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12" />
                      </svg>
                      Toegevoegd
                    </>
                  ) : (
                    <>
                      <span className="truncate">{buttonLabel}</span>
                      {!unavailable && (
                        <>
                          <span aria-hidden="true" className="h-3.5 w-px flex-shrink-0 bg-current opacity-25" />
                          <span className="num flex-shrink-0 font-semibold tracking-normal">
                            &euro;&nbsp;{current}
                          </span>
                        </>
                      )}
                    </>
                  )}
                </button>
              </div>
            )}

            <div className="flex flex-wrap items-center justify-center gap-x-3 gap-y-2">
              <PaymentMarks methods={cfg.commerce.payment_methods} />
              <span className="flex items-center gap-1.5 text-[12px] text-muted">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true" className="flex-shrink-0">
                  <rect x="4.2" y="10.4" width="15.6" height="9.4" rx="2" />
                  <path d="M8 10.4V7.6a4 4 0 0 1 8 0v2.8" />
                </svg>
                Veilig afrekenen
              </span>
            </div>

            <TrustBlock preorderLead={leadText} />

            {!noPrice && !unavailable && (
              <DeliveryTimeline
                delivery={delivery}
                preorder={
                  isPreorder && leadText && preorderWindow
                    ? { window: preorderWindow, leadTime: leadText }
                    : null
                }
              />
            )}

            <ProductAccordion
              items={[
                {
                  title: "Productdetails",
                  /* The shop's own short description when it has one; failing
                     that, a line built from the product's own data. No
                     materials, no origin, no authenticity claims. */
                  body: product.short_description ? (
                    <div
                      className="[&_p:first-child]:mt-0 [&_p]:mt-2"
                      dangerouslySetInnerHTML={{ __html: product.short_description }}
                    />
                  ) : description ? (
                    <p>{description}</p>
                  ) : (
                    <p>
                      Meer weten over dit model? Stuur ons een WhatsApp, dan vertellen we je er
                      graag meer over.
                    </p>
                  ),
                },
                {
                  title: "Maat & pasvorm",
                  body: (
                    <>
                      <p>
                        <RichText text={cfg.copy.size_info} cfg={cfg} />
                      </p>
                      <button
                        type="button"
                        onClick={() => setChartOpen(true)}
                        className="link-draw mt-3 text-[12px] font-semibold text-foreground"
                      >
                        Open de maattabel &rarr;
                      </button>
                    </>
                  ),
                },
                {
                  title: "Verzending",
                  body: (
                    <p>
                      <RichText text={cfg.copy.shipping_info} cfg={cfg} linkClassName="link-draw font-semibold text-foreground" />
                    </p>
                  ),
                },
                {
                  title: "Ruilen & retourneren",
                  body: (
                    <p>
                      <RichText text={cfg.copy.returns_info} cfg={cfg} linkClassName="link-draw font-semibold text-foreground" />
                    </p>
                  ),
                },
              ]}
            />

            {/* WhatsApp is this shop's real service desk, so it belongs where
                the last doubt lives: right under the detail panels. */}
            <a
              href={whatsappUrl(cfg.contact, `Hoi! Ik heb een vraag over de ${name}.`)}
              target="_blank"
              rel="noopener noreferrer"
              className="group -mt-1 flex items-center gap-3 py-1 text-[13px]"
            >
              <span className="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full border border-[var(--color-border-custom)] bg-[var(--color-bg-off)] transition-colors group-hover:border-foreground">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <path d="M12 2a10 10 0 0 0-8.6 15l-1.3 4.7 4.8-1.3A10 10 0 1 0 12 2zm0 2a8 8 0 1 1-4.1 14.9l-.4-.2-2.5.7.7-2.4-.3-.4A8 8 0 0 1 12 4zm-3.3 4c-.2 0-.5.1-.7.4-.3.3-.9.9-.9 2.1s.9 2.4 1 2.6c.1.2 1.7 2.8 4.3 3.8 2.1.8 2.6.7 3 .6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.6-.3-1.5-.7c-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.5.3-.5v-.4l-.7-1.6c-.2-.4-.4-.4-.5-.4h-.4z" />
                </svg>
              </span>
              <span className="min-w-0">
                <span className="block font-semibold leading-tight">Hulp nodig bij je bestelling?</span>
                <span className="block text-[12px] leading-tight text-muted">
                  We helpen je graag met vragen over maten, producten en bestellingen.
                </span>
                <span className="link-draw mt-1 block text-[12px] font-semibold leading-tight text-foreground">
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
          preorder={isPreorder}
          label={buttonLabel}
          disabled={unavailable}
          onAdd={addToCart}
        />
      )}
    </>
  );
}
