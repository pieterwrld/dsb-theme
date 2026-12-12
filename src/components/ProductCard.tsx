import Link from "next/link";
import Image from "next/image";
import { Product, getFormattedPrice } from "@/lib/woocommerce";

function extractBrand(product: Product): string {
  const brandCats = [
    "Dior",
    "Louis Vuitton",
    "Hermès",
    "Prada",
    "Nike Travis Scott",
    "Loro Piana",
    "Chanel",
    "Asics",
    "Brunello Cucinelli",
    "Rick Owens",
    "On Cloud",
    "On x Loewe",
    "Salomon",
    "Maison Margiela",
  ];
  for (const cat of product.categories) {
    if (brandCats.includes(cat.name)) return cat.name;
  }
  const name = product.name;
  for (const brand of brandCats) {
    if (name.toLowerCase().startsWith(brand.toLowerCase())) return brand;
  }
  return "";
}

function getProductName(product: Product, brand: string): string {
  if (brand && product.name.toLowerCase().startsWith(brand.toLowerCase())) {
    return product.name.slice(brand.length).replace(/^\s*[-–—]\s*/, "").trim() || product.name;
  }
  return product.name;
}

export function ProductCard({ product }: { product: Product }) {
  const { current, original, discount } = getFormattedPrice(product);
  const brand = extractBrand(product);
  const displayName = getProductName(product, brand);
  const mainImage = product.images[0];
  const hoverImage = product.images[1];
  const productSlug = product.slug || String(product.id);

  return (
    <Link
      href={`/product/${productSlug}`}
      className="group block"
    >
      <div className="relative aspect-square overflow-hidden rounded-[var(--radius-md)] bg-surface mb-3">
        {mainImage && (
          <Image
            src={mainImage.src}
            alt={mainImage.alt || product.name}
            fill
            sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"
            className="object-cover transition-opacity duration-300 group-hover:opacity-0"
          />
        )}
        {hoverImage && (
          <Image
            src={hoverImage.src}
            alt={hoverImage.alt || product.name}
            fill
            sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"
            className="object-cover opacity-0 transition-opacity duration-300 group-hover:opacity-100"
            loading="lazy"
          />
        )}
        {discount && (
          <span className="absolute top-3 left-3 bg-urgency text-white text-xs font-semibold px-2 py-1 rounded-[var(--radius-full)]">
            -{discount}%
          </span>
        )}
      </div>

      <div className="space-y-1">
        {brand && (
          <p className="text-xs font-semibold tracking-[0.06em] uppercase text-muted">
            {brand}
          </p>
        )}
        <h3 className="text-sm font-medium leading-tight line-clamp-2 group-hover:text-accent transition-colors">
          {displayName}
        </h3>
        <div className="flex items-center gap-2 font-mono text-sm">
          <span className="font-semibold">&euro;{current}</span>
          {original && (
            <span className="text-muted line-through text-xs">
              &euro;{original}
            </span>
          )}
        </div>
        <p className="text-[11px] text-success font-medium">
          Gratis verzending
        </p>
        <p className="text-xs font-medium text-accent opacity-0 group-hover:opacity-100 transition-opacity">
          Profiteer nu &rarr;
        </p>
      </div>
    </Link>
  );
}
