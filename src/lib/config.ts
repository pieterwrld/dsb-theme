/**
 * Client-safe helpers for the store configuration: types, template filling,
 * links, images and gender. No data lives here — see store-config.ts for the
 * server-side loader and the defaults.
 */
type Raw = typeof import("../../dsb-plugins/dsb-store-manager/config/defaults.json");

export interface NavChild {
  label: string;
  link: ConfigLink;
  gender_filter: boolean;
}

export interface NavItem extends NavChild {
  highlight: boolean;
  image: ConfigImage;
  children: NavChild[];
}

/** The defaults' shape, with the lists that are empty by default typed. */
export type StoreConfig = Omit<Raw, "commerce" | "navigation" | "homepage"> & {
  commerce: Omit<Raw["commerce"], "closed_dates"> & { closed_dates: string[] };
  navigation: Omit<Raw["navigation"], "menus" | "brands"> & {
    menus: Record<string, NavItem[]>;
    brands: { featured: string[]; hidden: string[]; images: { brand: string; image: ConfigImage }[] };
  };
  homepage: Omit<Raw["homepage"], "bestsellers"> & {
    bestsellers: Omit<Raw["homepage"]["bestsellers"], "product_ids"> & { product_ids: number[] };
  };
};
export type Commerce = StoreConfig["commerce"];

export interface ConfigImage {
  id: number;
  url: string;
  width: number;
  height: number;
  alt: string;
  focal_x: number;
  focal_y: number;
  srcset?: string;
}

export interface ConfigLink {
  type: string;
  value: string;
  url?: string;
}

/** What client components receive: everything but the homepage content. */
export type ClientConfig = Pick<
  StoreConfig,
  "commerce" | "contact" | "pages" | "copy" | "navigation" | "faq" | "product" | "size_sets" | "collections"
>;

type FillSource = Pick<StoreConfig, "commerce" | "contact">;

/* ------------------------------------------------------------------------ */
/* Templates                                                                  */
/* ------------------------------------------------------------------------ */

export function deliveryRange(c: Commerce): string {
  const min = c.delivery_min_days;
  const max = Math.max(c.delivery_max_days, min);
  return min === max ? String(min) : `${min}–${max}`;
}

export function joinNL(items: string[]): string {
  const list = items.filter(Boolean);
  if (list.length <= 1) return list[0] ?? "";
  return `${list.slice(0, -1).join(", ")} en ${list[list.length - 1]}`;
}

export function templateVars(cfg: FillSource, extra: Record<string, string> = {}): Record<string, string> {
  const c = cfg.commerce;
  return {
    cutoff: c.cutoff,
    delivery_min: String(c.delivery_min_days),
    delivery_max: String(c.delivery_max_days),
    delivery_range: deliveryRange(c),
    return_days: String(c.return_days),
    customers: c.customers_served,
    email: cfg.contact.email,
    payment_methods: joinNL(c.payment_methods),
    ...extra,
  };
}

/** Fills {placeholders}; unknown ones stay visible so a typo is noticed. */
export function fill(template: string, cfg: FillSource, extra?: Record<string, string>): string {
  const vars = templateVars(cfg, extra);
  return template.replace(/\{([a-z_]+)\}/g, (m, k: string) => (k in vars ? vars[k] : m));
}

/** "7–10 werkdagen", or "" when no lead time is set. */
export function formatLeadTime(lead: { min: number; max: number } | null | undefined): string {
  if (!lead) return "";
  let { min, max } = lead;
  if (min <= 0 && max <= 0) return "";
  if (min <= 0) min = max;
  if (max < min) max = min;
  return `${min === max ? min : `${min}–${max}`} werkdagen`;
}

/** The shop-wide default pre-order lead time, or null when none is set. */
export function defaultLeadTime(c: Commerce): { min: number; max: number } | null {
  const min = c.preorder_default_min_days;
  const max = c.preorder_default_max_days;
  if (min <= 0 && max <= 0) return null;
  return { min: min > 0 ? min : max, max: Math.max(max, min) };
}

/* ------------------------------------------------------------------------ */
/* Links and images                                                          */
/* ------------------------------------------------------------------------ */

export type GenderId = string;

/**
 * Where a configured link goes. Category and collection pages take an
 * optional gender filter (`?g=heren`); brands go to /merk/<slug>.
 */
export function linkHref(link: ConfigLink | undefined | null, gender?: GenderId | null): string | null {
  if (!link) return null;
  const q = gender ? `?g=${encodeURIComponent(gender)}` : "";
  switch (link.type) {
    case "category":
    case "collection":
      return link.value ? `/collectie/${link.value}${q}` : null;
    case "brand":
      return link.value ? `/merk/${link.value}` : null;
    case "brands":
      return "/merken";
    case "page":
    case "url": {
      const url = link.url || (link.type === "url" ? link.value : "");
      return url || null;
    }
    default:
      return null;
  }
}

export function isExternalHref(href: string): boolean {
  return /^https?:\/\//i.test(href);
}

export function hasImage(img: ConfigImage | undefined | null): img is ConfigImage {
  return !!img && typeof img.url === "string" && img.url.trim() !== "";
}

export function objectPosition(img: Pick<ConfigImage, "focal_x" | "focal_y"> | undefined | null): string {
  const x = Math.min(100, Math.max(0, img?.focal_x ?? 50));
  const y = Math.min(100, Math.max(0, img?.focal_y ?? 50));
  return `${x}% ${y}%`;
}

/** Resolves `[label](page:returns)` targets in FAQ answers. */
export function resolvePageRef(target: string, cfg: Pick<StoreConfig, "pages">): string | null {
  if (target.startsWith("page:")) {
    const key = target.slice(5) as keyof StoreConfig["pages"];
    return cfg.pages[key] ?? null;
  }
  return /^(https?:\/\/|\/(?!\/))/.test(target) ? target : null;
}

/* ------------------------------------------------------------------------ */
/* Gender                                                                    */
/* ------------------------------------------------------------------------ */

export function genderCategories(cfg: Pick<StoreConfig, "navigation">): Map<string, Set<string>> {
  return new Map(cfg.navigation.genders.map((g) => [g.id, new Set(g.categories)]));
}

/**
 * Whether a product belongs in a gender's view: it carries one of that
 * gender's categories, or it carries none of any gender's (clothing and
 * accessories without gender data count as unisex).
 */
export function productInGender(categorySlugs: string[], gender: string, cfg: Pick<StoreConfig, "navigation">): boolean {
  const map = genderCategories(cfg);
  const own = map.get(gender);
  if (!own) return true;
  const slugs = new Set(categorySlugs);
  if ([...own].some((s) => slugs.has(s))) return true;
  for (const [id, cats] of map) {
    if (id !== gender && [...cats].some((s) => slugs.has(s))) return false;
  }
  return true;
}

/* ------------------------------------------------------------------------ */
/* Contact                                                                   */
/* ------------------------------------------------------------------------ */

/** wa.me link for the configured number, optionally with a prefilled message. */
export function whatsappUrl(contact: { whatsapp: string }, message?: string): string {
  const digits = contact.whatsapp.replace(/\D/g, "");
  return `https://wa.me/${digits}${message ? `?text=${encodeURIComponent(message)}` : ""}`;
}
