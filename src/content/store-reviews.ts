/**
 * Reviews of the shop, as the owner publishes them on dripstorebro.com
 * (homepage, "Wat onze klanten van DripStoreBro vinden"): the customer's
 * name as shown there, their headline and their words, verbatim — spelling
 * included — and the five stars the live site gives each of them.
 *
 * They are reviews of the shop, so they are shown as such and never attached
 * to a product photo or a product page they do not name. None is marked
 * "Geverifieerde aankoop": no order has been matched to any of them.
 *
 * One review on the live site is left out on purpose: its text says the shoe
 * "is niet te onderscheiden", which reads as a claim about authenticity that
 * the product data does not make. The owner can still publish it through
 * DSB Store Manager → Reviews.
 *
 * Fallback only: from the first review the plugin publishes, the plugin is
 * the source and this file is not used.
 */
export interface StoreReview {
  id: string;
  name: string;
  title: string;
  text: string;
  rating: number;
}

export const STORE_REVIEWS: StoreReview[] = [
  {
    id: "store-erhan-d",
    name: "Erhan D.",
    title: "Beste dior b30's",
    text: "De Dior B30 sneakers zijn absoluut geweldig! Ze zitten comfortabel en de luxe uitstraling trekt overal complimenten. Zeker de prijs waard!",
    rating: 5,
  },
  {
    id: "store-milo-w",
    name: "Milo W.",
    title: "Binnen 1 dag thuis",
    text: "Perfecte service! Had gisteren de Hermes sneakers besteld en nu al binnen.. Hele goede kwaliteit en komt perfect met doos en toebehoren.",
    rating: 5,
  },
  {
    id: "store-mees-k",
    name: "Mees K.",
    title: "Echte service bestaat nog",
    text: "Nike Travis Scott besteld en ze zien er in het echt nóg beter uit dan op de foto’s. Dit is pure service en het geld meer dan waard!",
    rating: 5,
  },
];
