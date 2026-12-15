import { Fragment } from "react";
import { Photo } from "./Photo";
import Link from "next/link";
import { Stars } from "./Stars";
import { getRating } from "@/lib/ratings";
import {
  decodeEntities,
  getBrand,
  getFormattedPrice,
  isPriceless,
  getShortName,
  normSize,
  sizeRank,
  type CardProduct,
} from "@/lib/woocommerce";

interface ProductCardProps {
  product: CardProduct;
  priority?: boolean;
  className?: string;
  /** Orderable sizes, for collection grids. Sold-out sizes never come in. */
  sizes?: { inStock: string[]; preorder: string[] } | null;
  /** Sizes the shopper filtered on: the strip keeps them in view, bold. */
  highlight?: string[];
  /** The per-size truth, when the caller knows better than is_in_stock. */
  soldOut?: boolean;
}

export function ProductCard({
  product,
  priority = false,
  className = "",
  sizes = null,
  highlight = [],
  soldOut: soldOutProp,
}: ProductCardProps) {
  const { current, original, discount } = getFormattedPrice(product);
  // A variable product with no published variations reports "0". Showing that
  // as € 0,00 reads as a giveaway, so the card asks instead of inventing one.
  const noPrice = isPriceless(product);
  const brand = getBrand(product);
  const rating = getRating(product);
  const name = getShortName(product, brand);
  const primary = product.images?.[0];
  const secondary = product.images?.[1];
  const href = `/product/${product.slug}`;
  const soldOut = soldOutProp ?? product.is_in_stock === false;

  return (
    <article className={`group ${className}`}>
      <Link href={href} className="block">
        {/* Media */}
        <div
          className={`media-zoom relative aspect-square overflow-hidden rounded-[14px] bg-[var(--color-surface)] ${
            secondary ? "swap-img" : ""
          }`}
        >
          {primary && (
            <Photo
              src={primary.src}
              srcset={primary.srcset}
              alt={decodeEntities(primary.alt || product.name)}
              sizes="(max-width: 640px) 48vw, (max-width: 1024px) 32vw, 23vw"
              priority={priority}
              className="swap-img__a object-cover"
            />
          )}
          {secondary && (
            <Photo
              src={secondary.src}
              srcset={secondary.srcset}
              alt=""
              sizes="(max-width: 640px) 48vw, (max-width: 1024px) 32vw, 23vw"
              className="swap-img__b object-cover"
            />
          )}

          {/* Badges */}
          <div className="absolute left-3 top-3 flex flex-col gap-1.5">
            {discount !== null && (
              <span className="accent-fill rounded-full px-2.5 py-1 font-mono text-[10px] font-bold">
                ✦ −{discount}%
              </span>
            )}
            {soldOut && (
              <span className="rounded-full bg-[#0a0a0a] px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-white">
                Uitverkocht
              </span>
            )}
          </div>

          {/* Hover arrow */}
          <span className="pointer-events-none absolute bottom-3 right-3 grid h-9 w-9 translate-y-2 place-items-center rounded-full bg-white text-[#0a0a0a] opacity-0 shadow-lg transition-all duration-500 group-hover:translate-y-0 group-hover:opacity-100">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
            </svg>
          </span>
        </div>

        {/* Meta */}
        <div className="pt-3.5">
          {rating && (
            <p className="mb-1.5">
              <Stars rating={rating.rating} count={rating.count} size={13} />
            </p>
          )}

          <p className="text-[10.5px] font-semibold uppercase tracking-[0.16em] text-[var(--color-muted)]">
            {brand}
          </p>
          <h3 className="clamp-2 mt-1 text-[13.5px] font-medium leading-snug text-[#0a0a0a] transition-colors duration-300 group-hover:text-[var(--color-muted)]">
            {name}
          </h3>

          <div className="mt-2 flex items-baseline gap-2">
            {noPrice ? (
              <span className="text-[13px] font-semibold text-[var(--color-muted)]">
                Prijs op aanvraag
              </span>
            ) : (
              <>
                <span className="num text-[14px] font-bold text-[#0a0a0a]">
                  €{current}
                </span>
                {original && (
                  <span className="num text-[11.5px] text-[var(--color-muted)] line-through">
                    €{original}
                  </span>
                )}
              </>
            )}
          </div>

          {sizes && !soldOut && <SizeStrip {...sizes} highlight={highlight} />}
        </div>
      </Link>
    </article>
  );
}

const ONE_SIZE = /^(ONE ?SIZE|OS|TU)$/i;
const SHOWN = 4;

/**
 * "40 · 41 · 42 · 43 · +3": the sizes this card can actually be ordered in.
 * Pre-order sizes are drawn in the pre-order amber with a dotted underline,
 * so they never pass for stock. With a size filter on, the window slides so
 * the shopper's size is always in it.
 */
function SizeStrip({
  inStock,
  preorder,
  highlight,
}: {
  inStock: string[];
  preorder: string[];
  highlight: string[];
}) {
  const stock = new Set(inStock.map(normSize));
  const all = [
    ...inStock.map((s) => ({ s: normSize(s), pre: false })),
    ...preorder.map((s) => ({ s: normSize(s), pre: true })).filter((x) => !stock.has(x.s)),
  ].sort((a, b) => sizeRank(a.s) - sizeRank(b.s));
  if (all.length === 0 || (all.length === 1 && ONE_SIZE.test(all[0].s))) return null;

  const wanted = new Set(highlight.map(normSize));
  // Never end on "+1": show the last size instead.
  const room = all.length <= SHOWN + 1 ? all.length : SHOWN;
  const first = all.findIndex((x) => wanted.has(x.s));
  const start = first < 0 ? 0 : Math.max(0, Math.min(first - 1, all.length - room));
  const shown = all.slice(start, start + room);
  const rest = all.length - shown.length;

  return (
    <p className="num mt-1.5 flex flex-wrap items-baseline gap-x-1 text-[11px] leading-snug text-[var(--color-muted)]">
      <span className="sr-only">Te bestellen in maat </span>
      {shown.map((x, i) => (
        <Fragment key={x.s}>
          {i > 0 && (
            <span aria-hidden="true" className="text-[var(--color-muted-dark)]">
              ·
            </span>
          )}
          <span
            title={x.pre ? "Beschikbaar als pre-order" : undefined}
            className={[
              wanted.has(x.s) ? "font-bold text-[#0a0a0a]" : "",
              x.pre ? "text-[var(--color-preorder)] underline decoration-dotted underline-offset-[3px]" : "",
            ].join(" ")}
          >
            {x.s}
            {x.pre && <span className="sr-only"> (pre-order)</span>}
          </span>
        </Fragment>
      ))}
      {rest > 0 && (
        <>
          <span aria-hidden="true" className="text-[var(--color-muted-dark)]">
            ·
          </span>
          <span>
            +{rest}
            <span className="sr-only"> meer</span>
          </span>
        </>
      )}
    </p>
  );
}
