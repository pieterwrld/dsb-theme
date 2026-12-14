/**
 * Customer reviews.
 *
 * THIS FILE IS THE ONLY SOURCE OF REVIEW CONTENT ON THE SITE.
 *
 * It ships empty on purpose. The six reviews that used to live in
 * PhotoReviews.tsx — names, quotes and a "Geverifieerde koop" badge on every
 * one — were written by nobody. WooCommerce reports `review_count: 0` for
 * every product in this catalogue, so there was no real review behind any of
 * them. They have been removed rather than reworded.
 *
 * To put real ones back: paste them in below, word for word as the customer
 * wrote them. Do not edit a review to fit a product better.
 *
 *   productSlug   present  → shown as a review of that product
 *                 absent   → shown as a review of the shop
 *   verified      true     → carries the "Geverifieerde aankoop" label.
 *                            Set it only when the order is actually matched
 *                            to this person. There is no default.
 *
 * The section renders nothing while this list is empty.
 */
export interface CustomerReview {
  /** As the customer signs it, e.g. "Sem V." */
  name: string;
  /** Their words, unedited. */
  text: string;
  /** 1–5, as they gave it. Leave out when no rating was given. */
  rating?: number;
  /** The product this review is about. Leave out for a review of the shop. */
  productSlug?: string;
  /** Only true when the order behind it has been matched to this person. */
  verified?: boolean;
  /** ISO date, e.g. "2026-11-04". */
  date?: string;
}

export const CUSTOMER_REVIEWS: CustomerReview[] = [];
