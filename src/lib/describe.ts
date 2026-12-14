import { decodeEntities, getBrand, type Product } from "./woocommerce";

/**
 * A short product description built only from what WooCommerce actually holds.
 *
 * This runs when a product has no short_description of its own, which is most
 * of the catalogue. The temptation is to write around the gap with words like
 * "premium leer", "handgemaakt" or "zorgvuldig gecontroleerd" — all of which
 * the previous copy did, and none of which the data supports.
 *
 * So the sentence is assembled from three things that are in the data and
 * nowhere else: the department the product sits in, the colour word the owner
 * himself put in the product name, and the brand category. Everything after
 * that is a styling remark about the type of item, which is an opinion rather
 * than a claim about the goods.
 */

const COLOURS: [RegExp, string][] = [
  [/\b(black|zwart|noir)\b/i, "zwarte"],
  [/\b(white|wit|blanc)\b/i, "witte"],
  [/\b(grey|gray|grijs|grijze)\b/i, "grijze"],
  [/\b(beige|sand|zand)\b/i, "beige"],
  [/\b(cream|crème|creme|ivory|ecru)\b/i, "crèmekleurige"],
  [/\b(taupe)\b/i, "taupekleurige"],
  [/\b(camel)\b/i, "camelkleurige"],
  [/\b(cognac)\b/i, "cognackleurige"],
  [/\b(brown|bruin|bruine)\b/i, "bruine"],
  [/\b(navy|blue|blauw|blauwe)\b/i, "blauwe"],
  [/\b(green|groen|groene|olive|khaki)\b/i, "groene"],
  [/\b(bordeaux|burgundy)\b/i, "bordeauxrode"],
  [/\b(red|rood|rode)\b/i, "rode"],
  [/\b(pink|roze|rosé|rose)\b/i, "roze"],
  [/\b(yellow|geel|gele|mustard)\b/i, "gele"],
  [/\b(purple|paars|paarse|lila)\b/i, "paarse"],
  [/\b(silver|zilver|zilveren)\b/i, "zilverkleurige"],
  [/\b(gold|goud|gouden)\b/i, "goudkleurige"],
  [/\b(multicolor|multi)\b/i, "meerkleurige"],
];

type Kind = "sneaker" | "slipper" | "bag" | "outer" | "accessory" | "item";

const KIND_BY_SLUG: [string, Kind][] = [
  ["slippers", "slipper"],
  ["sandal", "slipper"],
  ["sandalen", "slipper"],
  ["tassen", "bag"],
  ["bags", "bag"],
  ["jassen", "outer"],
  ["mutsen", "accessory"],
  ["cap", "accessory"],
  ["accessoires", "accessory"],
  ["shoes", "sneaker"],
  ["trainers", "sneaker"],
  ["loafers", "sneaker"],
  ["boots", "sneaker"],
];

/* Dutch gender decides the adjective: de sneaker, de tas, but het accessoire. */
const NOUN: Record<Kind, { word: string; neuter?: true }> = {
  sneaker: { word: "sneaker" },
  slipper: { word: "slipper" },
  bag: { word: "tas" },
  outer: { word: "jas" },
  accessory: { word: "accessoire", neuter: true },
  item: { word: "item", neuter: true },
};

/* One styling line per kind, so two products of different types never read
   like the same template. */
const STYLING: Record<Kind, string> = {
  sneaker:
    "Het ingetogen design combineert gemakkelijk met zowel casual als nette outfits.",
  slipper:
    "Een comfortabele keuze voor warme dagen en relaxte dagen thuis.",
  bag: "Ruim genoeg voor dagelijks gebruik en afgestemd op een verzorgde look.",
  outer: "Een laag die je outfit afmaakt, zowel over een trui als over een shirt.",
  accessory: "Een subtiele toevoeging die je look afmaakt.",
  item: "Een veelzijdige toevoeging aan je garderobe.",
};

function kindOf(product: Product): Kind {
  const slugs = (product.categories ?? []).map((c) => c.slug.toLowerCase());
  for (const [needle, kind] of KIND_BY_SLUG) {
    if (slugs.some((s) => s.includes(needle))) return kind;
  }
  return "item";
}

/**
 * Returns a two-sentence description, or null when the data is too thin to say
 * anything true — in which case the accordion shows nothing rather than filler.
 */
export function describeProduct(product: Product): string | null {
  const kind = kindOf(product);
  if (kind === "item") return null;

  const name = decodeEntities(product.name);
  const colour = COLOURS.find(([re]) => re.test(name))?.[1] ?? null;
  const brand = getBrand(product);

  const noun = NOUN[kind];
  const parts = [noun.neuter ? "Een veelzijdig" : "Een veelzijdige", noun.word];
  if (brand) parts.push(`van ${brand}`);
  if (colour) {
    /* "crèmekleurige kleurstelling" reads like a stutter; those colours
       already carry the word, so they take a different noun. */
    parts.push(
      colour.endsWith("kleurige")
        ? `in een ${colour} uitvoering`
        : `in een ${colour} kleurstelling`
    );
  }

  return `${parts.join(" ")}. ${STYLING[kind]}`;
}
