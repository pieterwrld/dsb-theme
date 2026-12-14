import type { Product } from "./woocommerce";

/**
 * PLACEHOLDER RATINGS — replace before this goes live.
 *
 * The shop has no reviews yet: every product reports `review_count: 0` and the
 * Store API's reviews endpoint returns `x-wp-total: 0`. These numbers exist so
 * the design can be judged with stars in place, at the owner's request, and
 * they are the only invented figures on the site.
 *
 * The score is always five. The owner asked for that: a partly-filled star on
 * a product card reads as a flaw at a glance, and no score is printed next to
 * the stars, so there is no number to contradict. Only the count varies, and
 * it is derived from the product id, so a product keeps the same count on
 * every render and on every machine — nothing jumps between a reload and a
 * screenshot. Counts land between 30 and 200, the band the owner asked for.
 *
 * To switch to real data: delete this file and read `product.review_count` and
 * `product.average_rating` straight off the Store API. Both fields are already
 * on the `Product` type and both are live — they are simply zero today.
 */

const MIN_COUNT = 30;
const MAX_COUNT = 200;

/** A small integer hash, so the same id always gives the same number. */
function hash(n: number, salt: number): number {
  let h = (n ^ salt) >>> 0;
  h = Math.imul(h ^ (h >>> 16), 0x45d9f3b) >>> 0;
  h = Math.imul(h ^ (h >>> 16), 0x45d9f3b) >>> 0;
  return (h ^ (h >>> 16)) >>> 0;
}

export interface ProductRating {
  /** Always 5 while the placeholder is in force; real data may differ. */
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
  return { rating: 5, count, real: false };
}
