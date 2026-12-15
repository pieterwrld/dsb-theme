import { CUSTOMER_LOOKS } from "@/content/customer-looks";
import { STORE_REVIEWS } from "@/content/store-reviews";
import type { Product } from "./woocommerce";

const REVIEWS_API = "https://dripstorebro.com/wp-json/dsb/v1/reviews";

/**
 * What the review section renders. Every field is optional except the id and
 * the type, because a real review is allowed to be incomplete: a photo
 * without words, words without stars. Nothing missing is ever filled in.
 */
export interface DisplayReview {
  id: string;
  /** "store": about the shop. "product": about the product it names. */
  type: "store" | "product";
  name: string | null;
  /** The customer's own headline, when they wrote one. */
  title: string | null;
  text: string | null;
  /** 1–5 when the customer gave a score, else null. */
  rating: number | null;
  /** Only true when the plugin matched the review to an order. */
  verified: boolean;
  /** "november 2026" */
  date: string | null;
  photo: { src: string; srcset?: string | null; alt: string } | null;
  product: { name: string; slug: string } | null;
}

function monthYear(ymd: unknown): string | null {
  if (typeof ymd !== "string" || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return null;
  const [y, m] = ymd.split("-").map(Number);
  return new Date(Date.UTC(y, m - 1, 15)).toLocaleDateString("nl-NL", {
    month: "long",
    year: "numeric",
    timeZone: "UTC",
  });
}

function str(v: unknown): string | null {
  return typeof v === "string" && v.trim() ? v.trim() : null;
}

/** One review from the plugin, checked field by field. */
function fromApi(raw: unknown): DisplayReview | null {
  if (!raw || typeof raw !== "object") return null;
  const r = raw as Record<string, unknown>;
  const photo = r.photo as Record<string, unknown> | null;
  const product = r.product as Record<string, unknown> | null;
  const rating = Number(r.rating);
  const review: DisplayReview = {
    id: `wp-${Number(r.id) || 0}`,
    type: r.type === "product" ? "product" : "store",
    name: str(r.name),
    title: str(r.title),
    text: str(r.text),
    rating: Number.isFinite(rating) && rating >= 1 && rating <= 5 ? rating : null,
    verified: r.verified === true,
    date: monthYear(r.date),
    photo:
      photo && typeof photo === "object" && str(photo.url)
        ? { src: str(photo.url)!, srcset: str(photo.srcset), alt: str(photo.alt) ?? "Klantfoto" }
        : null,
    product:
      product && typeof product === "object" && str(product.slug)
        ? { name: str(product.name) ?? "", slug: str(product.slug)! }
        : null,
  };
  // A review with neither words nor a photo has nothing to show.
  return review.text || review.photo ? review : null;
}

/**
 * Published reviews from the DSB Store Manager plugin. Null when the plugin
 * is not on the shop (yet), so callers can tell "no plugin" from "no reviews".
 */
async function fetchReviews(params: Record<string, string>): Promise<DisplayReview[] | null> {
  try {
    const res = await fetch(`${REVIEWS_API}?${new URLSearchParams(params)}`, {
      next: { revalidate: 300, tags: ["dsb-reviews"] },
      signal: AbortSignal.timeout(4000),
    });
    if (!res.ok) return null;
    const body = (await res.json()) as unknown;
    if (!Array.isArray(body)) return null;
    return body.map(fromApi).filter((r): r is DisplayReview => r !== null);
  } catch {
    return null;
  }
}

/** The customer photos shipped with the site, as store looks. */
function localLooks(): DisplayReview[] {
  return CUSTOMER_LOOKS.map((l) => ({
    id: l.id,
    type: "store" as const,
    name: null,
    title: null,
    text: null,
    rating: null,
    verified: false,
    date: null,
    photo: { src: l.src, alt: l.alt },
    product: null,
  }));
}

/** The shop's own published reviews, with the customer's name and words. */
function localStoreReviews(): DisplayReview[] {
  return STORE_REVIEWS.map((r) => ({
    id: r.id,
    type: "store" as const,
    name: r.name,
    title: r.title,
    text: r.text,
    rating: r.rating,
    verified: false,
    date: null,
    photo: null,
    product: null,
  }));
}

/**
 * The fallback rail, until the plugin publishes reviews: a named review,
 * then two customer photos, and so on, so names and words are on the first
 * screen and the photos keep the gallery feel. A review never borrows a
 * photo: words and pictures stay separate tiles.
 */
function localFallback(): DisplayReview[] {
  const words = localStoreReviews();
  const looks = localLooks();
  const out: DisplayReview[] = [];
  let w = 0;
  let l = 0;
  while (w < words.length || l < looks.length) {
    if (w < words.length) out.push(words[w++]);
    for (let k = 0; k < 2 && l < looks.length; k++) out.push(looks[l++]);
  }
  return out;
}

/**
 * The homepage section: everything published, product reviews and store
 * reviews alike, each still labelled for what it is about. Until the plugin
 * publishes its first review, the customer photos the owner supplied.
 */
export async function getHomeReviews(): Promise<DisplayReview[]> {
  const live = await fetchReviews({ type: "all", limit: "24" });
  return live && live.length > 0 ? live : localFallback();
}

/**
 * A product page: reviews of THIS product first, then reviews of the shop.
 * A review of another product is never shown here, so a sneaker's review
 * cannot end up under a jacket.
 */
export async function getProductReviews(product: Product): Promise<DisplayReview[]> {
  const [own, store] = await Promise.all([
    fetchReviews({ type: "product", product: String(product.id), limit: "12" }),
    fetchReviews({ type: "store", limit: "12" }),
  ]);
  if (own === null && store === null) return localFallback();
  const list = [
    ...(own ?? []).filter((r) => r.product?.slug === product.slug || r.type === "product"),
    ...(store ?? []),
  ];
  return list.length > 0 ? list : localFallback();
}
