import Link from "next/link";
import Image from "next/image";
import { Product } from "@/lib/woocommerce";

interface Collection {
  name: string;
  slug: string;
  image?: string;
}

const COLLECTIONS: Collection[] = [
  { name: "Dior B27", slug: "b27" },
  { name: "Dior B30", slug: "dior-b30" },
  { name: "Hermès Bags", slug: "hermes-bouncing" },
  { name: "Nike Travis Scott", slug: "travis-scott" },
  { name: "Louis Vuitton", slug: "louis-vuitton" },
  { name: "Asics", slug: "asics" },
  { name: "Loro Piana", slug: "loro-piana" },
  { name: "Prada", slug: "prada" },
  { name: "Chanel", slug: "chanel" },
  { name: "Rick Owens", slug: "rick-owens" },
];

export function CollectionGrid({
  categoryImages,
}: {
  categoryImages: Record<string, string>;
}) {
  return (
    <section className="py-16 md:py-24 bg-background">
      <div className="max-w-7xl mx-auto px-4">
        <h2 className="text-3xl md:text-4xl font-extrabold tracking-tight mb-2">
          Vind jouw stijl.
        </h2>
        <p className="text-muted mb-10">
          Ontdek onze collecties van premium designer merken.
        </p>

        <div className="flex gap-4 overflow-x-auto pb-4 scrollbar-hide snap-x snap-mandatory">
          {COLLECTIONS.map((collection, i) => {
            const imageUrl = categoryImages[collection.slug];
            return (
              <Link
                key={collection.slug}
                href={`/collectie/${collection.slug}`}
                className="group flex-shrink-0 w-[200px] md:w-[240px] snap-start"
              >
                <div className="relative aspect-[3/4] rounded-[var(--radius-lg)] overflow-hidden bg-surface mb-3">
                  {imageUrl ? (
                    <Image
                      src={imageUrl}
                      alt={collection.name}
                      fill
                      sizes="240px"
                      className="object-cover group-hover:scale-105 transition-transform duration-500"
                    />
                  ) : (
                    <div className="w-full h-full bg-gradient-to-br from-surface to-surface-2" />
                  )}
                  <div className="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent" />
                  <span className="absolute top-3 left-3 text-white/40 font-mono text-sm font-bold">
                    {String(i + 1).padStart(2, "0")}
                  </span>
                  <div className="absolute bottom-4 left-4 right-4">
                    <h3 className="text-white font-semibold text-sm mb-1">
                      {collection.name}
                    </h3>
                    <span className="text-white/70 text-xs group-hover:text-accent-light transition-colors">
                      Bekijken &rarr;
                    </span>
                  </div>
                </div>
              </Link>
            );
          })}
        </div>
      </div>
    </section>
  );
}
