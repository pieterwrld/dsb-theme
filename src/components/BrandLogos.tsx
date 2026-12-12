import Link from "next/link";

const BRANDS = [
  { name: "Dior", slug: "dior" },
  { name: "Louis Vuitton", slug: "louis-vuitton" },
  { name: "Hermès", slug: "hermes" },
  { name: "Prada", slug: "prada" },
  { name: "Nike", slug: "nike-travis-scott" },
  { name: "Loro Piana", slug: "loro-piana" },
  { name: "Chanel", slug: "chanel" },
  { name: "Asics", slug: "asics" },
  { name: "Brunello Cucinelli", slug: "brunello-cucinelli" },
  { name: "Rick Owens", slug: "rick-owens" },
];

export function BrandLogos() {
  const items = [...BRANDS, ...BRANDS, ...BRANDS, ...BRANDS];

  return (
    <section className="py-12 bg-background overflow-hidden border-y border-border-custom">
      <p className="text-center text-xs tracking-[0.06em] uppercase text-muted font-medium mb-6">
        Onze merken op voorraad
      </p>
      <div className="marquee-track">
        {items.map((brand, i) => (
          <Link
            key={`${brand.slug}-${i}`}
            href={`/collectie/${brand.slug}`}
            className="flex-shrink-0 px-8 md:px-12 text-2xl md:text-3xl font-bold tracking-tight text-foreground/20 hover:text-foreground transition-colors whitespace-nowrap"
          >
            {brand.name}
          </Link>
        ))}
      </div>
    </section>
  );
}
