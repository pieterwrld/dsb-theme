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
  type Product,
} from "@/lib/woocommerce";

interface ProductCardProps {
  product: Product;
  priority?: boolean;
  className?: string;
}

export function ProductCard({
  product,
  priority = false,
  className = "",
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
  const soldOut = product.is_in_stock === false;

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
          <Stars count={rating.count} size={13} />

          <p className="mt-1.5 text-[10.5px] font-semibold uppercase tracking-[0.16em] text-[var(--color-muted)]">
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

        </div>
      </Link>
    </article>
  );
}
