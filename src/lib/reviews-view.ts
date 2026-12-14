import { CUSTOMER_REVIEWS, type CustomerReview } from "@/content/reviews";
import { fetchProduct, getBrand, getShortName, type Product } from "./woocommerce";
import type { DisplayReview } from "@/components/PhotoReviews";

/**
 * Turns the stored reviews into what the carousel renders.
 *
 * A review that names a product borrows that product's own photograph. If the
 * page already holds that product it is used directly; otherwise it is fetched
 * once (revalidated for five minutes by `fetchProduct`, so this costs nothing
 * on a warm cache). A review that names no product is a review of the shop and
 * is shown as one — never pinned to whichever photograph happened to be near.
 */
export async function resolveReviews(known: Product[]): Promise<DisplayReview[]> {
  const bySlug = new Map(known.map((p) => [p.slug, p]));

  const missing = [
    ...new Set(
      CUSTOMER_REVIEWS.flatMap((r) =>
        r.productSlug && !bySlug.has(r.productSlug) ? [r.productSlug] : []
      )
    ),
  ];

  if (missing.length) {
    const fetched = await Promise.all(
      missing.map((slug) => fetchProduct(slug).catch(() => null))
    );
    for (const p of fetched) if (p) bySlug.set(p.slug, p);
  }

  return CUSTOMER_REVIEWS.map((r: CustomerReview) => {
    const subject = r.productSlug ? bySlug.get(r.productSlug) : undefined;
    return {
      ...r,
      photo: subject?.images?.[0]?.src ?? null,
      photoSrcset: subject?.images?.[0]?.srcset ?? null,
      productName: subject ? getShortName(subject, getBrand(subject)) : null,
    };
  });
}
