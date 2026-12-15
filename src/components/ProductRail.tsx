import { Carousel } from "./Carousel";
import { FilteredRail } from "./FilteredRail";
import { ProductCard } from "./ProductCard";
import { SectionHead } from "./SectionHead";
import { toCard, type Product } from "@/lib/woocommerce";

interface ProductRailProps {
  products: Product[];
  eyebrow?: string;
  title: React.ReactNode;
  intro?: string;
  link?: { label: string; href: string };
  tone?: "light" | "off";
  /** Show a brand filter above the rail. */
  filterByBrand?: boolean;
}

export function ProductRail({
  products,
  eyebrow,
  title,
  intro,
  link,
  tone = "light",
  filterByBrand = false,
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

        {filterByBrand ? (
          <FilteredRail products={products.map(toCard)} maxBrands={8} />
        ) : (
          <div className="mt-12">
            <Carousel>
              {products.map((p) => (
                <ProductCard key={p.id} product={p} />
              ))}
            </Carousel>
          </div>
        )}
      </div>
    </section>
  );
}
