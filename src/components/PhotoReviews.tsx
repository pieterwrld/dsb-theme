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
    <figure className="flex aspect-[4/5] flex-col rounded-[16px] border border-[var(--color-border-custom)] bg-white p-5">
      <div className="flex items-start justify-between gap-3">
        <Subject r={r} light={false} />
        <span aria-hidden className="-mt-1 font-serif text-[34px] leading-none text-[var(--color-accent)]/25">
          &rdquo;
        </span>
      </div>
      {r.rating && (
        <p className="mt-4">
          <Stars rating={r.rating} size={15} showCount={false} />
        </p>
      )}
      <blockquote className="mt-3 flex-1 overflow-hidden text-[13.5px] leading-relaxed text-[#2a2a2a]">
        <p className="clamp-6">{r.text}</p>
      </blockquote>
      <Byline r={r} light={false} />
    </figure>
  );
}
