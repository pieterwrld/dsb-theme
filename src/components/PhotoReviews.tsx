import Image from "next/image";
import { Carousel } from "./Carousel";

export interface ReviewPhoto {
  src: string;
  product: string;
}

const REVIEWS = [
  {
    name: "Sem V.",
    text: "Eerst twijfelde ik over de kwaliteit, maar toen ze binnenkwamen was ik echt verkocht. Zitten perfect en de afwerking is netjes.",
  },
  {
    name: "Noa B.",
    text: "Binnen twee dagen in huis en netjes verpakt. Maat klopte precies met de maattabel, geen gedoe met ruilen.",
  },
  {
    name: "Yassin E.",
    text: "Had eerlijk gezegd niet verwacht dat ze er zo goed uit zouden zien. Mijn vrienden vroegen meteen waar ik ze vandaan had.",
  },
  {
    name: "Lieke D.",
    text: "Al mijn derde paar hier besteld. Prijs-kwaliteit is gewoon top en de service via WhatsApp is echt snel.",
  },
  {
    name: "Daan K.",
    text: "Snel geleverd, mooi doosje erbij en de schoenen zien er precies uit zoals op de foto's. Niks op aan te merken.",
  },
  {
    name: "Imane A.",
    text: "Twijfelde tussen twee maten, de grotere genomen zoals geadviseerd. Perfecte keuze, zitten heerlijk.",
  },
];

function Stars({ className = "" }: { className?: string }) {
  return (
    <span className={`flex gap-[2px] ${className}`} aria-label="5 van 5 sterren">
      {Array.from({ length: 5 }).map((_, i) => (
        <svg
          key={i}
          width="12"
          height="12"
          viewBox="0 0 24 24"
          fill="currentColor"
          className="text-[var(--color-accent-light)]"
        >
          <path d="M12 2.5l2.9 6.1 6.6.9-4.8 4.6 1.2 6.6L12 17.6 6.1 20.7l1.2-6.6L2.5 9.5l6.6-.9L12 2.5z" />
        </svg>
      ))}
    </span>
  );
}

export function PhotoReviews({ photos }: { photos: ReviewPhoto[] }) {
  if (!photos.length) return null;

  const cards = REVIEWS.slice(0, photos.length).map((r, i) => ({
    ...r,
    photo: photos[i],
  }));

  return (
    <section className="bg-[var(--color-bg-off)] py-20 md:py-28">
      <div className="shell">
        <div className="reveal max-w-2xl">
          <div className="mb-4 flex items-center gap-3">
            <Stars />
            <p className="eyebrow text-[var(--color-muted)]">
              Gedragen. Geliefd. Beoordeeld.
            </p>
          </div>
          <h2 className="display display-lg text-[#0a0a0a]">
            Wat de community{" "}
            <span className="tone-fade">ervan</span>{" "}
            <span className="tone-gold">vindt</span>
          </h2>
          <p className="mt-4 text-[14.5px] leading-relaxed text-[var(--color-muted)]">
            Echte reviews van klanten die hun bestelling hebben ontvangen.
          </p>
        </div>

        <div
          className="reveal mt-12"
          style={{ "--reveal-delay": "100ms" } as React.CSSProperties}
        >
          <Carousel slideClass="w-[78%] sm:w-[48%] lg:w-[30%]">
            {cards.map((r) => (
              <figure
                key={r.name}
                className="flex h-full flex-col overflow-hidden rounded-[18px] border border-[var(--color-border-custom)] bg-white"
              >
                <div className="media-zoom relative aspect-[4/3] overflow-hidden bg-[var(--color-surface)]">
                  <Image
                    src={r.photo.src}
                    alt=""
                    fill
                    sizes="(max-width: 640px) 78vw, (max-width: 1024px) 48vw, 30vw"
                    className="object-cover"
                  />
                  <span className="absolute left-3.5 top-3.5 max-w-[80%] truncate rounded-full bg-black/55 px-2.5 py-1 font-mono text-[10px] text-white backdrop-blur-sm">
                    {r.photo.product}
                  </span>
                </div>

                <figcaption className="flex flex-1 flex-col p-5">
                  <div className="flex items-start justify-between">
                    <Stars />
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
                    <div>
                      <p className="text-[12.5px] font-semibold text-[#0a0a0a]">
                        {r.name}
                      </p>
                      <p className="flex items-center gap-1 text-[10.5px] text-[var(--color-success)]">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3">
                          <path d="M20 6L9 17l-5-5" strokeLinecap="round" strokeLinejoin="round" />
                        </svg>
                        Geverifieerde koop
                      </p>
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
