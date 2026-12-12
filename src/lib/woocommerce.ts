const API_BASE = "https://dripstorebro.com/wp-json/wc/store/v1";

export interface ProductImage {
  id: number;
  src: string;
  thumbnail: string;
  name: string;
  alt: string;
}

export interface ProductPrice {
  price: string;
  regular_price: string;
  sale_price: string;
  currency_code: string;
  currency_symbol: string;
  currency_minor_unit: number;
}

export interface ProductAttribute {
  id: number;
  name: string;
  taxonomy: string;
  has_variations: boolean;
  terms: { id: number; name: string; slug: string; default: boolean }[];
}

export interface ProductVariation {
  id: number;
  attributes: { name: string; value: string }[];
  price: string;
  regular_price: string;
  sale_price: string;
}

export interface Product {
  id: number;
  name: string;
  slug: string;
  type: string;
  permalink: string;
  on_sale: boolean;
  prices: ProductPrice;
  price_html: string;
  images: ProductImage[];
  categories: { id: number; name: string; slug: string }[];
  attributes: ProductAttribute[];
  variations: ProductVariation[];
  short_description: string;
  description: string;
  average_rating: string;
  review_count: number;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  description: string;
  parent: number;
  count: number;
  image?: { src: string; thumbnail: string; name: string; alt: string };
}

function formatPrice(priceStr: string, minorUnit: number): string {
  const num = parseInt(priceStr, 10) / Math.pow(10, minorUnit);
  return num.toLocaleString("nl-NL", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

export function getFormattedPrice(product: Product): {
  current: string;
  original: string | null;
  discount: number | null;
} {
  const unit = product.prices.currency_minor_unit;
  const current = formatPrice(product.prices.price, unit);
  const regular = parseInt(product.prices.regular_price, 10);
  const sale = parseInt(product.prices.sale_price, 10);

  if (product.on_sale && regular > sale) {
    const original = formatPrice(product.prices.regular_price, unit);
    const discount = Math.round(((regular - sale) / regular) * 100);
    return { current, original, discount };
  }

  return { current, original: null, discount: null };
}

export async function fetchProducts(params?: {
  per_page?: number;
  page?: number;
  category?: string;
  orderby?: string;
  order?: string;
  on_sale?: boolean;
}): Promise<Product[]> {
  const searchParams = new URLSearchParams();
  if (params?.per_page) searchParams.set("per_page", String(params.per_page));
  if (params?.page) searchParams.set("page", String(params.page));
  if (params?.category) searchParams.set("category", params.category);
  if (params?.orderby) searchParams.set("orderby", params.orderby);
  if (params?.order) searchParams.set("order", params.order);

  const url = `${API_BASE}/products?${searchParams.toString()}`;
  const res = await fetch(url, { next: { revalidate: 300 } });
  if (!res.ok) throw new Error(`WooCommerce API error: ${res.status}`);
  return res.json();
}

export async function fetchProduct(idOrSlug: string): Promise<Product | null> {
  const isNumeric = /^\d+$/.test(idOrSlug);

  if (isNumeric) {
    const res = await fetch(`${API_BASE}/products/${idOrSlug}`, {
      next: { revalidate: 300 },
    });
    if (!res.ok) return null;
    return res.json();
  }

  const products = await fetchProducts({ per_page: 1 });
  const all = await fetchProducts({ per_page: 100 });
  const found = all.find((p) => p.slug === idOrSlug);
  return found || null;
}

export async function fetchProductById(id: number): Promise<Product | null> {
  const res = await fetch(`${API_BASE}/products/${id}`, {
    next: { revalidate: 300 },
  });
  if (!res.ok) return null;
  return res.json();
}

export async function fetchCategories(): Promise<Category[]> {
  const res = await fetch(`${API_BASE}/products/categories?per_page=100`, {
    next: { revalidate: 600 },
  });
  if (!res.ok) throw new Error(`WooCommerce API error: ${res.status}`);
  return res.json();
}

export async function fetchCategoryBySlug(
  slug: string
): Promise<Category | null> {
  const categories = await fetchCategories();
  return categories.find((c) => c.slug === slug) || null;
}

export const BRAND_SLUGS = [
  "dior",
  "louis-vuitton",
  "hermes",
  "prada",
  "nike-travis-scott",
  "loro-piana",
  "chanel",
  "asics",
  "brunello-cucinelli",
  "rick-owens",
] as const;

export const BRAND_DISPLAY_NAMES: Record<string, string> = {
  dior: "Dior",
  "louis-vuitton": "Louis Vuitton",
  hermes: "Hermès",
  prada: "Prada",
  "nike-travis-scott": "Nike Travis Scott",
  "loro-piana": "Loro Piana",
  chanel: "Chanel",
  asics: "Asics",
  "brunello-cucinelli": "Brunello Cucinelli",
  "rick-owens": "Rick Owens",
};
