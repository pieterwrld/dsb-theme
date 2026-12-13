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

/**
 * The bordeaux band. This is the ONE region the accent colour owns —
 * no heading, no explanation, it just runs. Welded to the foot of the
 * hero so the light stage ends on a hard saturated edge.
 */
export function BrandStrip({ className = "" }: { className?: string }) {
  return (
    <div
      className={`accent-fill relative overflow-hidden py-4 md:py-[1.15rem] ${className}`}
    >
      <Marquee duration={22} gap="3.25rem">
        {BRANDS.map((b) => (
          <Link
            key={b.slug}
            href={`/collectie/${b.slug}`}
            className="group shrink-0 px-1"
          >
            <span className="flex items-center gap-[3.25rem] whitespace-nowrap">
              <span className="text-[clamp(0.95rem,1.5vw,1.2rem)] font-bold uppercase tracking-[0.04em] text-white/70 transition-colors duration-300 group-hover:text-white">
                {b.name}
              </span>
              <span
                aria-hidden
                className="text-[0.6rem] text-white/30"
              >
                ◆
              </span>
            </span>
          </Link>
        ))}
      </Marquee>
    </div>
  );
}
