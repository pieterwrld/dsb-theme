import Link from "next/link";
import Image from "next/image";
import { Product } from "@/lib/woocommerce";

export function HeroSection({ products }: { products: Product[] }) {
  const heroProduct = products[0];

  return (
    <section className="relative bg-accent-bg overflow-hidden">
      <div className="max-w-7xl mx-auto px-4 py-16 md:py-24 lg:py-32">
        <div className="grid lg:grid-cols-2 gap-8 items-center">
          <div className="space-y-6 z-10">
            <h1 className="text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.1]">
              De sneakers van
              <br />
              <em className="gold-text not-italic">het moment</em>
            </h1>
            <p className="text-lg text-muted max-w-md">
              Dior, Hermès, Louis Vuitton… de modellen waar iedereen het over
              heeft. Beperkte voorraad, gratis verzending.
            </p>
            <Link
              href="/collectie/bestsellers"
              className="gold-accent inline-flex items-center gap-2 text-foreground font-semibold px-8 py-3.5 rounded-[var(--radius-sm)] text-sm transition-transform hover:scale-[1.02]"
            >
              Ontdekken
              <svg
                width="16"
                height="16"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
              >
                <path d="M5 12h14M12 5l7 7-7 7" />
              </svg>
            </Link>
          </div>

          <div className="relative">
            <div className="grid grid-cols-2 gap-3">
              {products.slice(0, 4).map((product) => (
                <Link
                  key={product.id}
                  href={`/product/${product.slug}`}
                  className="relative aspect-square rounded-[var(--radius-lg)] overflow-hidden bg-white shadow-lg hover:shadow-xl transition-shadow group"
                >
                  {product.images[0] && (
                    <Image
                      src={product.images[0].src}
                      alt={product.name}
                      fill
                      sizes="(max-width: 768px) 45vw, 25vw"
                      className="object-cover group-hover:scale-105 transition-transform duration-500"
                      priority
                    />
                  )}
                </Link>
              ))}
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
