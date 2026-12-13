import { Carousel } from "./Carousel";
import { ProductCard } from "./ProductCard";
import { SectionHead } from "./SectionHead";
import type { Product } from "@/lib/woocommerce";

interface ProductRailProps {
  products: Product[];
  eyebrow?: string;
  title: React.ReactNode;
  intro?: string;
  link?: { label: string; href: string };
  tone?: "light" | "off";
}

export function ProductRail({
  products,
  eyebrow,
  title,
  intro,
  link,
  tone = "light",
}: ProductRailProps) {
  if (!products.length) return null;

  return (
    <section
      className={`py-20 md:py-28 ${
        tone === "off" ? "bg-[var(--color-bg-off)]" : "bg-white"
      }`}
    >
      <div className="shell">
        <SectionHead
          eyebrow={eyebrow}
          title={title}
          intro={intro}
          link={link}
        />

        <div
          className="reveal mt-12"
          style={{ "--reveal-delay": "100ms" } as React.CSSProperties}
        >
          <Carousel>
            {products.map((p) => (
              <ProductCard key={p.id} product={p} />
            ))}
          </Carousel>
        </div>
      </div>
    </section>
  );
}
