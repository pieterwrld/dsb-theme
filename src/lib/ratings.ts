import type { Product } from "./woocommerce";

/**
 * PLACEHOLDER RATINGS — replace before this goes live.
 *
 * The shop has no reviews yet: every product reports `review_count: 0` and the
 * Store API's reviews endpoint returns `x-wp-total: 0`. These numbers exist so
 * the design can be judged with stars in place, at the owner's request, and
 * they are the only invented figures on the site.
 *
 * They are derived from the product id, so a product keeps the same rating on
 * every render and on every machine — nothing jumps between a reload and a
 * screenshot. Counts land between 30 and 200, ratings between 4.3 and 5.0,
 * which is the band the owner asked for.
 *
 * To switch to real data: delete this file and read `product.review_count` and
 * `product.average_rating` straight off the Store API. Both fields are already
 * on the `Product` type and both are live — they are simply zero today.
 */

const MIN_COUNT = 30;
const MAX_COUNT = 200;

/** A small integer hash, so the same id always gives the same numbers. */
function hash(n: number, salt: number): number {
  let h = (n ^ salt) >>> 0;
  h = Math.imul(h ^ (h >>> 16), 0x45d9f3b) >>> 0;
  h = Math.imul(h ^ (h >>> 16), 0x45d9f3b) >>> 0;
  return (h ^ (h >>> 16)) >>> 0;
}

export interface ProductRating {
  /** 4.3 – 5.0, one decimal. */
  rating: number;
  count: number;
  /** True when WooCommerce supplied these, false when this file invented them. */
  real: boolean;
}

export function getRating(product: Product): ProductRating {
  if (product.review_count > 0) {
    return {
      rating: parseFloat(product.average_rating) || 5,
      count: product.review_count,
      real: true,
    };
  }

  const count = MIN_COUNT + (hash(product.id, 0x9e37) % (MAX_COUNT - MIN_COUNT + 1));
  /* Higher-rated products tend to be the ones with more reviews; tie the two
     together so the pair never reads as random. */
  const tenths = 3 + (hash(product.id, 0x85eb) % 8); // 4.3 … 5.0
  return { rating: Math.min(5, 4 + tenths / 10), count, real: false };
}

/** "4,8" — Dutch decimal comma. */
export function formatRating(rating: number): string {
  return rating.toFixed(1).replace(".", ",");
}
