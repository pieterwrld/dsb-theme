import Image from "next/image";
import { Carousel } from "./Carousel";

export interface DisplayReview {
  name: string;
  text: string;
  rating?: number;
  verified?: boolean;
  date?: string;
  /** The product's own photograph, when the review names a product. */
  photo: string | null;
  /** The product's short name, when the review names a product. */
  productName: string | null;
}

/**
 * Customer reviews.
 *
 * Everything shown here comes from src/content/reviews.ts, which is empty
 * until the shop pastes real ones in — so this section renders nothing rather
 * than invent a customer. Three rules follow from that and are enforced here
 * rather than left to whoever fills the file:
 *
 *   · a review that names no product is presented as a review of the shop,
 *     never dressed up with a product photo it never mentioned;
 *   · the star count is the rating the customer gave, not a decorative five;
 *   · "Geverifieerde aankoop" appears only where `verified` is true.
 */
function Stars({ rating }: { rating: number }) {
  const whole = Math.round(Math.min(5, Math.max(0, rating)));
  return (
    <span className="flex gap-[2px]" aria-label={`${whole} van 5 sterren`}>
      {Array.from({ length: 5 }).map((_, i) => (
        <svg
          key={i}
          width="12"
          height="12"
          viewBox="0 0 24 24"
          fill={i < whole ? "currentColor" : "none"}
          stroke="currentColor"
          strokeWidth="1.5"
          className="text-[#0a0a0a]"
          aria-hidden="true"
        >
          <path d="M12 2.5l2.9 6.1 6.6.9-4.8 4.6 1.2 6.6L12 17.6 6.1 20.7l1.2-6.6L2.5 9.5l6.6-.9L12 2.5z" />
        </svg>
      ))}
    </span>
  );
}

export function PhotoReviews({ reviews }: { reviews: DisplayReview[] }) {
  if (!reviews.length) return null;

  return (
    <section className="bg-[var(--color-bg-off)] py-20 md:py-28">
      <div className="shell">
        <div className="reveal-quiet max-w-2xl">
          <h2 className="display display-lg text-[#0a0a0a]">
            Wat onze klanten <span className="tone-em">zeggen</span>
          </h2>
          <p className="mt-4 text-[14.5px] leading-relaxed text-[var(--color-muted)]">
            Ervaringen van klanten die eerder bij DripStoreBro hebben besteld.
          </p>
        </div>

        <div
          className="reveal-quiet mt-12"
          style={{ "--reveal-delay": "100ms" } as React.CSSProperties}
        >
          <Carousel cols={{ base: 1.2, sm: 2.1, lg: 3.2 }}>
            {reviews.map((r, i) => (
              <figure
                key={`${r.name}-${i}`}
                className="flex h-full flex-col overflow-hidden rounded-[18px] border border-[var(--color-border-custom)] bg-white"
              >
                {r.photo && (
                  <div className="media-zoom relative aspect-[4/3] overflow-hidden bg-[var(--color-surface)]">
                    <Image
                      src={r.photo}
                      alt=""
                      fill
                      sizes="(max-width: 640px) 78vw, (max-width: 1024px) 48vw, 30vw"
                      className="object-cover"
                    />
                    {r.productName && (
                      <span className="absolute left-3.5 top-3.5 max-w-[80%] truncate rounded-full bg-black/55 px-2.5 py-1 font-mono text-[10px] text-white backdrop-blur-sm">
                        {r.productName}
                      </span>
                    )}
                  </div>
                )}

                <figcaption className="flex flex-1 flex-col p-5">
                  <div className="flex items-start justify-between">
                    {typeof r.rating === "number" ? (
                      <Stars rating={r.rating} />
                    ) : (
                      <span className="eyebrow text-[var(--color-muted)]">
                        {r.productName ? "Over dit product" : "Over de winkel"}
                      </span>
                    )}
                    <span
                      aria-hidden
                      className="-mt-2 font-serif text-[32px] leading-none text-[var(--color-accent)]/25"
                    >
                      &rdquo;
                    </span>
                  </div>

                  <p className="mt-3 flex-1 text-[13.5px] leading-relaxed text-[#2a2a2a]">
                    {r.text}
                  </p>

                  <div className="mt-5 flex items-center gap-2.5 border-t border-[var(--color-border-custom)] pt-4">
                    <span className="grid h-8 w-8 place-items-center rounded-full bg-[#0a0a0a] text-[11px] font-bold text-white">
                      {r.name.charAt(0)}
                    </span>
                    <div className="min-w-0">
                      <p className="text-[12.5px] font-semibold text-[#0a0a0a]">
                        {r.name}
                      </p>
                      {r.verified ? (
                        <p className="flex items-center gap-1 text-[10.5px] text-[var(--color-success)]">
                          <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3" aria-hidden="true">
                            <path d="M20 6L9 17l-5-5" strokeLinecap="round" strokeLinejoin="round" />
                          </svg>
                          Geverifieerde aankoop
                        </p>
                      ) : (
                        r.date && (
                          <p className="text-[10.5px] text-[var(--color-muted)]">
                            {r.date}
                          </p>
                        )
                      )}
                    </div>
                  </div>
                </figcaption>
              </figure>
            ))}
          </Carousel>
        </div>
      </div>
    </section>
  );
}
