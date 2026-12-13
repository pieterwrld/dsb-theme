import Link from "next/link";
import { Marquee } from "./Marquee";

const BRANDS = [
  { name: "DIOR", slug: "dior" },
  { name: "HERMÈS", slug: "hermes" },
  { name: "LOUIS VUITTON", slug: "louis-vuitton" },
  { name: "TRAVIS SCOTT", slug: "nike-travis-scott" },
  { name: "LORO PIANA", slug: "loro-piana" },
  { name: "PRADA", slug: "prada" },
  { name: "CHANEL", slug: "chanel" },
  { name: "ASICS", slug: "asics" },
  { name: "BRUNELLO CUCINELLI", slug: "brunello-cucinelli" },
  { name: "RICK OWENS", slug: "rick-owens" },
];

export function BrandStrip() {
  return (
    <section className="border-y border-[var(--color-border-custom)] bg-white py-14 md:py-16">
      <div className="shell">
        <h2 className="reveal display display-md text-center text-[#0a0a0a]">
          Onze merken <span className="tone-gold">op voorraad.</span>
        </h2>
      </div>

      <div
        className="reveal mt-10"
        style={{ "--reveal-delay": "120ms" } as React.CSSProperties}
      >
        <Marquee duration={46} gap="4rem">
          {BRANDS.map((b) => (
            <Link
              key={b.slug}
              href={`/collectie/${b.slug}`}
              className="group shrink-0 px-2"
            >
              <span className="block whitespace-nowrap text-[clamp(1.1rem,2.1vw,1.55rem)] font-bold uppercase tracking-[0.02em] text-[#0a0a0a]/25 transition-colors duration-500 group-hover:text-[var(--color-accent)]">
                {b.name}
              </span>
            </Link>
          ))}
        </Marquee>
      </div>
    </section>
  );
}
