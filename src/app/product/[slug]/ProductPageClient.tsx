"use client";

import { useState } from "react";
import { Product, getFormattedPrice } from "@/lib/woocommerce";
import { ProductGallery } from "@/components/ProductGallery";
import { TrustBlock } from "@/components/TrustBlock";
import { SizeSelector } from "@/components/SizeSelector";
import { StockUrgency } from "@/components/StockUrgency";
import { DeliveryTimeline } from "@/components/DeliveryTimeline";
import { StickyCartBar } from "@/components/StickyCartBar";
import { ProductCard } from "@/components/ProductCard";
import { BrandStrip } from "@/components/BrandStrip";

function extractSizes(
  product: Product
): { name: string; available: boolean }[] {
  const sizeAttr = product.attributes.find(
    (a) =>
      a.name.toLowerCase() === "maat" ||
      a.name.toLowerCase() === "size" ||
      a.name.toLowerCase() === "pa_maat"
  );

  if (sizeAttr && sizeAttr.terms.length > 0) {
    return sizeAttr.terms.map((t) => ({
      name: t.name,
      available: true,
    }));
  }

  const defaultSizes = [
    "36",
    "36.5",
    "37",
    "37.5",
    "38",
    "38.5",
    "39",
    "39.5",
    "40",
    "40.5",
    "41",
    "41.5",
    "42",
    "42.5",
    "43",
    "43.5",
    "44",
    "44.5",
    "45",
    "46",
  ];
  return defaultSizes.map((s) => ({ name: s, available: true }));
}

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
  ];
  for (const cat of product.categories) {
    if (brandCats.includes(cat.name)) return cat.name;
  }
  return "";
}

export function ProductPageClient({
  product,
  relatedProducts,
}: {
  product: Product;
  relatedProducts: Product[];
}) {
  const [selectedSize, setSelectedSize] = useState<string | null>(null);
  const [quantity, setQuantity] = useState(1);
  const { current, original, discount } = getFormattedPrice(product);
  const sizes = extractSizes(product);
  const brand = extractBrand(product);
  const stock = 5;

  const brandProducts = relatedProducts.filter((p) => {
    const pBrand = extractBrand(p);
    return pBrand === brand && p.id !== product.id;
  });

  return (
    <>
      <div className="max-w-7xl mx-auto px-4 py-6 md:py-10">
        <div className="grid md:grid-cols-2 gap-8 lg:gap-12">
          <ProductGallery images={product.images} discount={discount} />

          <div className="space-y-6">
            <div>
              {brand && (
                <p className="text-xs font-semibold tracking-[0.06em] uppercase text-muted mb-1">
                  {brand}
                </p>
              )}
              <h1 className="text-2xl md:text-3xl font-extrabold tracking-tight">
                {product.name}
              </h1>
            </div>

            <div>
              <div className="flex items-baseline gap-3">
                <span className="text-2xl font-bold font-mono">
                  &euro;{current}
                </span>
                {original && (
                  <span className="text-base text-muted line-through font-mono">
                    &euro;{original}
                  </span>
                )}
                {discount && (
                  <span className="text-sm font-semibold text-urgency">
                    -{discount}%
                  </span>
                )}
              </div>
              <p className="text-xs text-muted mt-1">
                Incl. btw &middot; Gratis verzending
              </p>
            </div>

            <TrustBlock />

            <SizeSelector
              sizes={sizes}
              onSelect={setSelectedSize}
              selectedSize={selectedSize}
            />

            <StockUrgency stock={stock} />

            <div id="add-to-cart-section" className="space-y-3">
              <div className="flex items-center gap-3">
                <div className="flex items-center border border-border-custom rounded-[var(--radius-sm)]">
                  <button
                    onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                    className="w-10 h-10 flex items-center justify-center text-lg font-medium hover:bg-surface transition-colors"
                    aria-label="Minder"
                  >
                    &minus;
                  </button>
                  <span className="w-10 h-10 flex items-center justify-center text-sm font-semibold font-mono">
                    {quantity}
                  </span>
                  <button
                    onClick={() => setQuantity((q) => q + 1)}
                    className="w-10 h-10 flex items-center justify-center text-lg font-medium hover:bg-surface transition-colors"
                    aria-label="Meer"
                  >
                    +
                  </button>
                </div>
              </div>

              <button className="accent-fill w-full py-4 rounded-[var(--radius-sm)] text-base font-semibold transition-colors hover:bg-[var(--color-accent-deep)]">
                In winkelwagen &#10148;
              </button>
            </div>

            <DeliveryTimeline />

            <div className="flex items-center gap-3 pt-2">
              {["iDEAL", "Visa", "MC", "Maestro", "AMEX", "Wero"].map(
                (method) => (
                  <span
                    key={method}
                    className="text-[10px] font-mono text-muted border border-border-custom rounded px-1.5 py-0.5"
                  >
                    {method}
                  </span>
                )
              )}
            </div>

            <div className="pt-4 border-t border-border-custom">
              <h3 className="text-sm font-semibold mb-1">
                Maat &amp; pasvorm
              </h3>
              <p className="text-sm text-muted">
                Valt normaal. Twijfel je tussen twee maten? Neem de grotere
                maat.
              </p>
              <button className="text-xs text-[var(--color-accent)] hover:text-[var(--color-accent-deep)] font-medium mt-2 underline underline-offset-2">
                Open de maattabel &rarr;
              </button>
            </div>
          </div>
        </div>
      </div>

      {brandProducts.length > 0 && (
        <section className="py-12 bg-[var(--bg-off)]">
          <div className="max-w-7xl mx-auto px-4">
            <h2 className="text-xl font-bold mb-6">
              Meer van {brand} &rarr;
            </h2>
            <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
              {brandProducts.slice(0, 4).map((p) => (
                <ProductCard key={p.id} product={p} />
              ))}
            </div>
          </div>
        </section>
      )}

      {relatedProducts.length > 0 && (
        <section className="py-12">
          <div className="max-w-7xl mx-auto px-4">
            <h2 className="text-xl font-bold mb-6">
              Maak je outfit compleet
            </h2>
            <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
              {relatedProducts
                .filter((p) => p.id !== product.id)
                .slice(0, 4)
                .map((p) => (
                  <ProductCard key={p.id} product={p} />
                ))}
            </div>
          </div>
        </section>
      )}

      <BrandStrip />

      <StickyCartBar
        productName={product.name}
        price={current}
        imageUrl={product.images[0]?.thumbnail}
        selectedSize={selectedSize}
      />
    </>
  );
}
