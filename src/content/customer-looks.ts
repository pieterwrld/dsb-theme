/**
 * Customer photos the shop received from buyers, published at the owner's
 * request. Photos only: no names, no star ratings and no quotes were
 * supplied, so none are shown — a look without words is still a real look,
 * and inventing the words would make it a fake review.
 *
 * They are the fallback for the review section until the DSB Store Manager
 * plugin publishes reviews of its own (WordPress → DSB Store Manager →
 * Reviews). From the first published review on, the plugin is the source and
 * these files can be removed or replaced there, with publication consent
 * recorded per photo.
 *
 * Re-encoded from the originals: cropped to 4:5, 640×800 WebP, all EXIF and
 * location metadata stripped.
 */
export interface CustomerLook {
  id: string;
  src: string;
  alt: string;
}

export const CUSTOMER_LOOKS: CustomerLook[] = [
  { id: "look-01", src: "/media/reviews/look-01.webp", alt: "Klantfoto: grijze sneakers aan de voet" },
  { id: "look-02", src: "/media/reviews/look-02.webp", alt: "Klantfoto: lage sneakers in olijf en wit, net uit de doos" },
  { id: "look-03", src: "/media/reviews/look-03.webp", alt: "Klantfoto: lage sneakers in bruin en wit, nog in het folie" },
  { id: "look-04", src: "/media/reviews/look-04.webp", alt: "Klantfoto: zwarte laarzen" },
  { id: "look-05", src: "/media/reviews/look-05.webp", alt: "Klantfoto: sneakers uitgepakt, in de hand" },
  { id: "look-06", src: "/media/reviews/look-06.webp", alt: "Klantfoto: een sneakerdoos bij aankomst" },
  { id: "look-07", src: "/media/reviews/look-07.webp", alt: "Klantfoto: lichtblauwe sneakers aan de voet" },
  { id: "look-08", src: "/media/reviews/look-08.webp", alt: "Klantfoto: een geopende sneakerdoos" },
  { id: "look-09", src: "/media/reviews/look-09.webp", alt: "Klantfoto: meerdere bestellingen, uitgepakt" },
  { id: "look-10", src: "/media/reviews/look-10.webp", alt: "Klantfoto: beige sneakers, uitgepakt in de auto" },
  { id: "look-11", src: "/media/reviews/look-11.webp", alt: "Klantfoto: gele en blauwe sneakers in de doos" },
  { id: "look-12", src: "/media/reviews/look-12.webp", alt: "Klantfoto: suède loafers in bordeauxrood, in de doos" },
];
