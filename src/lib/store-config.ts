/**
 * The storefront's single source of editable content and commercial facts.
 *
 * Defaults live in dsb-plugins/dsb-store-manager/config/defaults.json — the
 * same file the WordPress plugin (DSB Store Manager) merges the owner's edits
 * over. In production the plugin serves the merged result at
 * /wp-json/dsb/v1/storefront; when it is not installed (or unreachable) the
 * site renders from the very same defaults, so the two can never disagree.
 *
 * Nothing here is typed into a component: cutoff times, delivery days, the
 * return window, menus and hero copy all come from this object.
 */
import { cache } from "react";
import defaultsJson from "../../dsb-plugins/dsb-store-manager/config/defaults.json";

import type { ClientConfig, StoreConfig } from "./config";

export * from "./config";

export const DEFAULT_CONFIG: StoreConfig = defaultsJson as unknown as StoreConfig;

const WP_API = "https://dripstorebro.com/wp-json/dsb/v1";

/* ------------------------------------------------------------------------ */
/* Validation: a type-guarded merge over the defaults                        */
/* ------------------------------------------------------------------------ */

function isPlainObject(v: unknown): v is Record<string, unknown> {
  return typeof v === "object" && v !== null && !Array.isArray(v);
}

/**
 * Takes the shape from `base` and a value from `over` only where its type
 * matches. Lists of objects are validated item by item against the first
 * default item; extra primitive keys (such as an image's resolved `srcset`)
 * are kept, anything else unknown is dropped.
 */
function guardedMerge(base: unknown, over: unknown): unknown {
  if (Array.isArray(base)) {
    if (!Array.isArray(over)) return base;
    if (base.length === 0) return over;
    const template = base[0];
    if (isPlainObject(template)) {
      return over.filter(isPlainObject).map((item) => guardedMerge(template, item));
    }
    return over.filter((item) => typeof item === typeof template);
  }
  if (isPlainObject(base)) {
    if (!isPlainObject(over)) return base;
    const out: Record<string, unknown> = { ...base };
    for (const key of Object.keys(base)) {
      if (key in over) out[key] = guardedMerge(base[key], over[key]);
    }
    for (const [key, value] of Object.entries(over)) {
      if (!(key in base) && ["string", "number", "boolean"].includes(typeof value)) {
        out[key] = value;
      }
    }
    return out;
  }
  if (typeof base === "number") {
    if (typeof over === "number" && Number.isFinite(over)) return over;
    if (typeof over === "string" && over.trim() !== "" && Number.isFinite(Number(over))) return Number(over);
    return base;
  }
  if (typeof base === "boolean") return typeof over === "boolean" ? over : base;
  if (typeof base === "string") return typeof over === "string" ? over : base;
  return base;
}

export function mergeConfig(remote: unknown): StoreConfig {
  return guardedMerge(DEFAULT_CONFIG, remote) as StoreConfig;
}

/**
 * The live configuration, once per request. Cached for five minutes and
 * tagged so the plugin's revalidation webhook can refresh it at once.
 */
export const getStoreConfig = cache(async (): Promise<StoreConfig> => {
  try {
    const res = await fetch(`${WP_API}/storefront`, {
      next: { revalidate: 300, tags: ["dsb-config"] },
      signal: AbortSignal.timeout(4000),
    });
    if (!res.ok) return DEFAULT_CONFIG;
    const json: unknown = await res.json();
    return isPlainObject(json) ? mergeConfig(json) : DEFAULT_CONFIG;
  } catch {
    return DEFAULT_CONFIG;
  }
});

/** The part of the configuration client components need. */
export function clientConfig(cfg: StoreConfig): ClientConfig {
  const { commerce, contact, pages, copy, navigation, faq, product, size_sets, collections } = cfg;
  return { commerce, contact, pages, copy, navigation, faq, product, size_sets, collections };
}
