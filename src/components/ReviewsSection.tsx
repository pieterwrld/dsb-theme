const REVIEWS = [
  {
    name: "Erhan D.",
    text: "Topkwaliteit sneakers, snelle levering. Ben echt super blij met mijn Dior B30's!",
    rating: 5,
    product: "Dior B30 Black",
  },
  {
    name: "Milo W.",
    text: "Mooie schoenen en goed verpakt. Precies zoals op de foto's. Aanrader!",
    rating: 5,
    product: "Nike Travis Scott",
  },
  {
    name: "Maria L.",
    text: "De Hermès tas is prachtig. Heel goede prijs voor deze kwaliteit. Zeker weer bij DripStoreBro.",
    rating: 5,
    product: "Hermès Bag",
  },
  {
    name: "Mees K.",
    text: "Snelle verzending en goede klantenservice via WhatsApp. Top ervaring!",
    rating: 5,
    product: "Asics Gel Kayano",
  },
];

function Stars({ count }: { count: number }) {
  return (
    <div className="flex gap-0.5">
      {Array.from({ length: 5 }).map((_, i) => (
        <svg
          key={i}
          width="14"
          height="14"
          viewBox="0 0 24 24"
          fill={i < count ? "#B8860B" : "none"}
          stroke="#B8860B"
          strokeWidth="2"
        >
          <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
        </svg>
      ))}
    </div>
  );
}

export function ReviewsSection() {
  return (
    <section className="py-16 md:py-24 bg-bg-off">
      <div className="max-w-7xl mx-auto px-4">
        <h2 className="text-3xl md:text-4xl font-extrabold tracking-tight mb-2">
          Wat onze klanten zeggen
        </h2>
        <p className="text-muted mb-10">
          Echte reviews van echte klanten.
        </p>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {REVIEWS.map((review) => (
            <div
              key={review.name}
              className="bg-background rounded-[var(--radius-md)] p-6 border border-border-custom"
            >
              <Stars count={review.rating} />
              <p className="mt-3 text-sm leading-relaxed">{review.text}</p>
              <div className="mt-4 pt-3 border-t border-border-custom">
                <p className="text-sm font-semibold">{review.name}</p>
                <p className="text-xs text-muted">{review.product}</p>
              </div>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
