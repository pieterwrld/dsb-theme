import type { ConfigImage } from "./config";
import { decodeEntities, type Product } from "./woocommerce";
import { hasImage, linkHref, type ConfigLink, type StoreConfig } from "./store-config";

const API = "https://dripstorebro.com/wp-json/wc/store/v1";

/**
 * The navigation, resolved on the server into plain data the client header
 * can render without knowing anything about WooCommerce or the plugin.
 */
export interface NavLinkModel {
  label: string;
  href: string;
  image: string | null;
}

export interface NavItemModel extends NavLinkModel {
  kind: "link" | "brands";
  highlight: boolean;
  children: NavLinkModel[];
}

export interface BrandModel {
  name: string;
  slug: string;
  href: string;
  image: string | null;
  featured: boolean;
  count: number;
}

export interface NavModel {
  genderSwitch: boolean;
  defaultGender: string;
  genders: { id: string; label: string }[];
  /** Per gender id: that gender's menu followed by the common items. */
  menus: Record<string, NavItemModel[]>;
  brands: BrandModel[];
}

interface BrandTerm {
  id: number;
  name: string;
  slug: string;
  count: number;
}

/** Every brand term in the shop, with its product count. */
export async function fetchBrands(): Promise<BrandTerm[]> {
  try {
    const res = await fetch(`${API}/products/brands?per_page=100`, {
      next: { revalidate: 3600, tags: ["products"] },
    });
    if (!res.ok) return [];
    const list = (await res.json()) as BrandTerm[];
    return Array.isArray(list)
      ? list
          .filter((b) => b && typeof b.slug === "string" && b.count > 0)
          .map((b) => ({ ...b, name: decodeEntities(b.name) }))
      : [];
  } catch {
    return [];
  }
}

/**
 * A representative product photo for a link: the first product in the
 * category, collection or brand it points at. WooCommerce's own terms carry
 * no image (0 of 53 categories have one), so the tile borrows its contents'.
 * The thumbnail size, not the original: these are small tiles in a menu.
 */
async function linkThumb(link: ConfigLink, cfg: StoreConfig): Promise<string | null> {
  let query: string | null = null;
  if (link.type === "category" && link.value) query = `category=${encodeURIComponent(link.value)}`;
  if (link.type === "brand" && link.value) query = `brand=${encodeURIComponent(link.value)}`;
  if (link.type === "collection") {
    const col = cfg.collections.find((c) => c.slug === link.value);
    if (col?.categories?.[0]) query = `category=${encodeURIComponent(col.categories.join(","))}`;
    else if (col?.brands?.[0]) query = `brand=${encodeURIComponent(col.brands[0])}`;
  }
  if (!query) return null;
  try {
    const res = await fetch(`${API}/products?per_page=1&${query}`, {
      next: { revalidate: 3600, tags: ["products"] },
    });
    if (!res.ok) return null;
    const list = (await res.json()) as Product[];
    const im = list?.[0]?.images?.[0];
    return im?.thumbnail ?? im?.src ?? null;
  } catch {
    return null;
  }
}

export async function buildNav(cfg: StoreConfig): Promise<NavModel> {
  const nav = cfg.navigation;
  const genders = nav.genders.map((g) => ({ id: g.id, label: g.label }));
  const ids = nav.gender_switch && genders.length > 1 ? genders.map((g) => g.id) : [nav.default_gender];

  /* One thumbnail request per distinct target, shared by both menus. */
  const thumbJobs = new Map<string, Promise<string | null>>();
  const thumb = (link: ConfigLink) => {
    const key = `${link.type}:${link.value}`;
    if (!thumbJobs.has(key)) thumbJobs.set(key, linkThumb(link, cfg));
    return thumbJobs.get(key)!;
  };

  const brandTerms = await fetchBrands();
  const hidden = new Set(nav.brands.hidden);
  const featured = nav.brands.featured.filter((s) => brandTerms.some((b) => b.slug === s) && !hidden.has(s));
  // The plugin stores {brand, image}; accept {slug, image} as well.
  const brandImages = new Map(
    (nav.brands.images as { slug?: string; brand?: string; image: ConfigImage }[])
      .filter((x) => hasImage(x.image) && (x.brand ?? x.slug))
      .map((x) => [(x.brand ?? x.slug) as string, x.image.url])
  );

  const brands: BrandModel[] = await Promise.all(
    brandTerms
      .filter((b) => !hidden.has(b.slug))
      .map(async (b) => ({
        name: b.name,
        slug: b.slug,
        href: `/merk/${b.slug}`,
        featured: featured.includes(b.slug),
        count: b.count,
        image:
          brandImages.get(b.slug) ??
          (featured.includes(b.slug) ? await thumb({ type: "brand", value: b.slug }) : null),
      }))
  );
  brands.sort((a, b) => {
    const fa = featured.indexOf(a.slug);
    const fb = featured.indexOf(b.slug);
    if (fa !== -1 || fb !== -1) return (fa === -1 ? 99 : fa) - (fb === -1 ? 99 : fb);
    return a.name.localeCompare(b.name, "nl");
  });

  const menus: Record<string, NavItemModel[]> = {};
  for (const id of ids) {
    const items = [...(nav.menus[id] ?? []), ...(nav.menus.common ?? [])];
    menus[id] = (
      await Promise.all(
        items.map(async (item): Promise<NavItemModel | null> => {
          const kind = item.link?.type === "brands" ? "brands" : "link";
          const href = linkHref(item.link, item.gender_filter ? id : null);
          if (!href) return null;
          const children = (
            await Promise.all(
              (item.children ?? []).map(async (c) => {
                const ch = linkHref(c.link, c.gender_filter ? id : null);
                return ch ? { label: c.label, href: ch, image: await thumb(c.link) } : null;
              })
            )
          ).filter((c): c is NavLinkModel => c !== null);
          return {
            kind,
            label: item.label,
            href,
            highlight: Boolean(item.highlight),
            image: hasImage(item.image) ? item.image.url : null,
            children,
          };
        })
      )
    ).filter((i): i is NavItemModel => i !== null);
  }

  return {
    genderSwitch: ids.length > 1,
    defaultGender: ids.includes(nav.default_gender) ? nav.default_gender : ids[0],
    genders: genders.filter((g) => ids.includes(g.id)),
    menus,
    brands,
  };
}
