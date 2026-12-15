import { revalidateTag } from "next/cache";
import { timingSafeEqual } from "node:crypto";

/**
 * Called by the DSB Store Manager plugin when the owner saves something:
 * POST with header x-dsb-secret and body {"tags": ["dsb-config", ...]}.
 * Only known tags are accepted, and without a configured secret the route
 * refuses everything, so it can never be used to flush the cache at will.
 */
const ALLOWED = new Set(["dsb-config", "dsb-reviews", "products"]);

function same(a: string, b: string): boolean {
  const x = Buffer.from(a);
  const y = Buffer.from(b);
  return x.length === y.length && timingSafeEqual(x, y);
}

export async function POST(req: Request) {
  const secret = process.env.DSB_REVALIDATE_SECRET;
  if (!secret) return Response.json({ ok: false, error: "not_configured" }, { status: 503 });
  if (!same(req.headers.get("x-dsb-secret") ?? "", secret)) {
    return Response.json({ ok: false, error: "forbidden" }, { status: 401 });
  }
  let tags: string[] = [];
  try {
    const body = (await req.json()) as { tags?: unknown };
    tags = Array.isArray(body.tags) ? body.tags.filter((t): t is string => typeof t === "string" && ALLOWED.has(t)) : [];
  } catch {
    return Response.json({ ok: false, error: "bad_json" }, { status: 400 });
  }
  if (tags.length === 0) tags = ["dsb-config"];
  for (const t of tags) revalidateTag(t, "max");
  return Response.json({ ok: true, revalidated: tags });
}
