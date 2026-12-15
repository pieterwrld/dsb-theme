import Link from "next/link";
import { Marquee } from "./Marquee";
import { fetchBrands } from "@/lib/nav-data";
import { getStoreConfig } from "@/lib/store-config";

/**
 * The bordeaux band: the ONE region the accent colour owns. No heading, it
 * just runs. The brands are the shop's own brand terms, featured first, so a
 * brand the owner adds in WooCommerce appears here without a code change.
 */
export async function BrandStrip({ className = "" }: { className?: string }) {
  const [cfg, brands] = await Promise.all([getStoreConfig(), fetchBrands()]);
  const hidden = new Set(cfg.navigation.brands.hidden);
  const featured = cfg.navigation.brands.featured;
  const list = brands
    .filter((b) => !hidden.has(b.slug))
    .sort((a, b) => {
      const fa = featured.indexOf(a.slug);
      const fb = featured.indexOf(b.slug);
      return (fa === -1 ? 99 : fa) - (fb === -1 ? 99 : fb) || b.count - a.count;
    });
  if (list.length === 0) return null;

  return (
    <div className={`accent-fill relative overflow-hidden py-4 md:py-[1.15rem] ${className}`}>
      <Marquee duration={22} gap="3.25rem">
        {list.map((b) => (
          <Link key={b.slug} href={`/merk/${b.slug}`} className="group shrink-0 px-1">
            <span className="flex items-center gap-[3.25rem] whitespace-nowrap">
              <span className="text-[clamp(0.95rem,1.5vw,1.2rem)] font-bold uppercase tracking-[0.04em] text-white/70 transition-colors duration-300 group-hover:text-white">
                {b.name}
              </span>
              <span aria-hidden className="text-[0.6rem] text-white/30">
                ◆
              </span>
            </span>
          </Link>
        ))}
      </Marquee>
    </div>
  );
}
