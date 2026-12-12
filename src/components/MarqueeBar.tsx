"use client";

const messages = [
  "Gratis verzending op alle orders",
  "Voor 17:30 besteld, vandaag verzonden",
  "30 dagen retour",
  "Veilig betalen met iDEAL",
  "24/7 WhatsApp support",
];

export function MarqueeBar() {
  const items = [...messages, ...messages, ...messages, ...messages];

  return (
    <div className="bg-foreground text-background overflow-hidden py-2">
      <div className="marquee-track">
        {items.map((msg, i) => (
          <span
            key={i}
            className="flex-shrink-0 px-8 text-xs tracking-[0.06em] uppercase font-medium whitespace-nowrap"
          >
            {msg}
            <span className="mx-6 text-accent-light">&#9830;</span>
          </span>
        ))}
      </div>
    </div>
  );
}
