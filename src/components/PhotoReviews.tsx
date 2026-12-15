import Link from "next/link";
import { Photo } from "./Photo";
import { Carousel } from "./Carousel";
import { Stars } from "./Stars";
import { getStoreConfig } from "@/lib/store-config";
import type { DisplayReview } from "@/lib/reviews-view";

/**
 * "Gedragen door onze klanten." — real photos from real orders.
 *
 * Every tile is the same 4:5 shape, whatever it holds, so the rail reads as
 * one gallery: a customer's photo on its own, a photo with the customer's own
 * words over a soft scrim, or words alone on paper. Nothing is ever filled in:
 * no name, star or quote appears unless the customer gave it, "Geverifieerde
 * aankoop" only where the plugin matched an order, and a review of the shop is
 * labelled as such instead of borrowing a product it never mentioned.
 */
export async function PhotoReviews({ reviews }: { reviews: DisplayReview[] }) {
  if (!reviews.length) return null;
  const cfg = await getStoreConfig();
  const title = cfg.homepage.reviews.title.replace(/\.$/, "");
  const words = title.split(" ");
  const last = words.pop();

  return (
    <section className="bg-[var(--color-bg-off)] py-20 md:py-28" aria-labelledby="reviews-title">
      <div className="shell">
        <div className="reveal-quiet max-w-2xl">
          <h2 id="reviews-title" className="display display-lg text-[#0a0a0a]">
            {words.join(" ")} <span className="tone-em">{last}</span>
          </h2>
          {cfg.homepage.reviews.text && (
            <p className="mt-4 text-[14.5px] leading-relaxed text-[var(--color-muted)]">
              {cfg.homepage.reviews.text}
            </p>
          )}
        </div>

        <div className="reveal-quiet mt-10 md:mt-12" style={{ "--reveal-delay": "100ms" } as React.CSSProperties}>
          <Carousel cols={{ base: 1.55, sm: 2.6, lg: 4.2 }}>
            {reviews.map((r) => (
              <ReviewTile key={r.id} review={r} />
            ))}
          </Carousel>
        </div>
      </div>
    </section>
  );
}

function Byline({ r, light }: { r: DisplayReview; light: boolean }) {
  const muted = light ? "text-white/70" : "text-[var(--color-muted)]";
  if (!r.name && !r.date && !r.verified) return null;
  return (
    <div className="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11.5px]">
      {r.name && <span className={`font-semibold ${light ? "text-white" : "text-[#0a0a0a]"}`}>{r.name}</span>}
      {r.date && <span className={muted}>{r.date}</span>}
      {r.verified && (
        <span className={`flex items-center gap-1 font-medium ${light ? "text-white" : "text-[var(--color-success)]"}`}>
          <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3" aria-hidden="true">
            <path d="M20 6L9 17l-5-5" strokeLinecap="round" strokeLinejoin="round" />
          </svg>
          Geverifieerde aankoop
        </span>
      )}
    </div>
  );
}

function Subject({ r, light }: { r: DisplayReview; light: boolean }) {
  const base = `inline-flex max-w-full items-center truncate rounded-full px-2.5 py-1 text-[10.5px] font-semibold ${
    light ? "bg-black/45 text-white backdrop-blur-sm" : "bg-white text-[#0a0a0a] ring-1 ring-[var(--color-border-custom)]"
  }`;
  if (r.product) {
    return (
      <Link href={`/product/${r.product.slug}`} className={`${base} hover:underline`}>
        {r.product.name}
      </Link>
    );
  }
  return <span className={base}>{r.text ? "Over de winkel" : "Klantfoto"}</span>;
}

function ReviewTile({ review: r }: { review: DisplayReview }) {
  if (r.photo) {
    return (
      <figure className="group relative aspect-[4/5] overflow-hidden rounded-[16px] bg-[var(--color-surface)]">
        <Photo
          src={r.photo.src}
          srcset={r.photo.srcset ?? undefined}
          alt={r.photo.alt}
          sizes="(max-width: 640px) 64vw, (max-width: 1024px) 38vw, 24vw"
          className="object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]"
        />
        <div className="absolute left-3 top-3 right-3">
          <Subject r={r} light />
        </div>
        {(r.text || r.rating || r.name) && (
          <figcaption className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/45 to-transparent px-4 pb-4 pt-16">
            {r.rating && <Stars rating={r.rating} size={13} showCount={false} tone="light" />}
            {r.text && <p className="clamp-3 mt-2 text-[13px] leading-snug text-white">{r.text}</p>}
            <Byline r={r} light />
          </figcaption>
        )}
      </figure>
    );
  }

  return (
    <figure className="flex aspect-[4/5] flex-col rounded-[16px] border border-[var(--color-border-custom)] bg-white p-4 sm:p-5">
      <div className="flex items-center justify-between gap-3">
        {r.rating ? <Stars rating={r.rating} size={14} showCount={false} /> : <span />}
        <Subject r={r} light={false} />
      </div>
      {r.title && <p className="mt-3.5 text-[14px] font-semibold leading-snug tracking-[-0.01em] text-[#0a0a0a] sm:mt-4 sm:text-[15px]">{r.title}</p>}
      <blockquote className={`${r.title ? "mt-1.5 sm:mt-2" : "mt-4"} min-h-0 flex-1 overflow-hidden text-[12.5px] leading-[1.55] text-[#3a3733] sm:text-[13.5px] sm:leading-relaxed`}>
        <p className="clamp-6">{r.text}</p>
      </blockquote>
      {r.name ? (
        <figcaption className="mt-3 flex items-center gap-2.5 border-t border-[var(--color-border-custom)] pt-3 sm:mt-4 sm:pt-3.5">
          <span aria-hidden="true" className="grid h-8 w-8 flex-shrink-0 place-items-center rounded-full bg-[#0a0a0a] text-[12px] font-bold text-white sm:h-9 sm:w-9 sm:text-[12.5px]">
            {r.name.charAt(0)}
          </span>
          <span className="min-w-0">
            <span className="block truncate text-[14px] font-semibold text-[#0a0a0a]">{r.name}</span>
            {(r.verified || r.date) && (
              <span className={`block text-[11px] ${r.verified ? "text-[var(--color-success)]" : "text-[var(--color-muted)]"}`}>
                {r.verified ? "Geverifieerde aankoop" : r.date}
              </span>
            )}
          </span>
        </figcaption>
      ) : (
        <Byline r={r} light={false} />
      )}
    </figure>
  );
}
