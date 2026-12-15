import type { Product } from "./woocommerce";

/**
 * A product's rating, read straight off WooCommerce. No figure is ever made
 * up: until a product has real reviews it has no rating, and the storefront
 * shows no stars for it.
 */
export interface ProductRating {
  /** Average score, 0–5. */
  rating: number;
  count: number;
}

export function getRating(product: Pick<Product, "review_count" | "average_rating">): ProductRating | null {
  if (!(product.review_count > 0)) return null;
  const rating = Math.min(5, Math.max(0, parseFloat(product.average_rating) || 0));
  if (rating <= 0) return null;
  return { rating, count: product.review_count };
}
