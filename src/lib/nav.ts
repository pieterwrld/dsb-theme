/**
 * Primary navigation, as plain data.
 *
 * It lives outside Header.tsx on purpose: Header is a "use client" module, and
 * every export of a client module becomes a client *reference* when a server
 * component imports it — not the value. The layout needs the real slug list to
 * fetch the drawer thumbnails, so the data has to come from a shared module.
 */
export interface NavItem {
  label: string;
  href: string;
  children?: { label: string; href: string }[];
}

export const NAV: NavItem[] = [
  {
    label: "Sneakers",
    href: "/collectie/men-shoes",
    children: [
      { label: "Heren", href: "/collectie/men-shoes" },
      { label: "Dames", href: "/collectie/women-shoes" },
      { label: "Trainers", href: "/collectie/trainers" },
      { label: "Kids", href: "/collectie/kids" },
    ],
  },
  {
    label: "Dior",
    href: "/collectie/dior",
    children: [
      { label: "Dior B30", href: "/collectie/dior-b30" },
      { label: "Dior B27", href: "/collectie/dior-b27" },
      { label: "Dior B25", href: "/collectie/dior-b25" },
    ],
  },
  { label: "Travis Scott", href: "/collectie/nike-travis-scott" },
  { label: "Louis Vuitton", href: "/collectie/louis-vuitton" },
  {
    label: "Hermès",
    href: "/collectie/hermes",
    children: [
      { label: "Hermès Sneakers", href: "/collectie/hermes" },
      { label: "Hermès Bouncing", href: "/collectie/hermes-bouncing" },
      { label: "Dames tassen", href: "/collectie/dames-tassen" },
    ],
  },
  { label: "Loro Piana", href: "/collectie/loro-piana" },
  { label: "Prada", href: "/collectie/prada" },
  { label: "Chanel", href: "/collectie/chanel" },
  { label: "Asics", href: "/collectie/asics" },
  { label: "Sale", href: "/collectie/sale" },
];

/** Every sub-slug that needs a drawer thumbnail. */
export const NAV_THUMB_SLUGS = NAV.flatMap((i) =>
  (i.children ?? []).map((c) => c.href.replace("/collectie/", ""))
);
