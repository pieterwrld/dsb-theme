export interface CustomerReview {
  name: string;
  text: string;
  /** Present when the review is of a product. The site draws five stars
   *  whatever the value: see src/components/Stars.tsx for why. */
  rating?: number;
  /** The product this review is about. Omit for a review of the shop itself. */
  productSlug?: string;
  /** Only true once an order has actually been matched to this review. */
  verified?: boolean;
  /** "november 2026" */
  date?: string;
}

/**
 * PLACEHOLDER REVIEWS — replace before this goes live.
 *
 * The shop has none yet: every product reports `review_count: 0` and the Store
 * API's reviews endpoint returns `x-wp-total: 0`. These exist so the review
 * section can be judged in place, at the owner's request. They are written as
 * plainly as possible and none carries `verified: true`, because no order has
 * been matched to any of them.
 *
 * Replacing them: keep the shape, swap the contents. A review with a
 * `productSlug` is shown against that product and borrows its photograph; one
 * without is presented as a review of the shop. Nothing is ever attached to a
 * product it does not name.
 */
export const CUSTOMER_REVIEWS: CustomerReview[] = [
  {
    name: "Daan V.",
    rating: 5,
    productSlug: "loro-piana-weekend-walk-sneakers-evo-grey-mesh",
    text: "Maandag voor vijven besteld, dinsdag binnen. Precies de maat die ik verwachtte en de doos was netjes ingepakt.",
    date: "november 2026",
  },
  {
    name: "Sem K.",
    rating: 5,
    productSlug: "nike-air-jordan-1-low-travis-scott-reverse-mocha",
    text: "Twijfelde over mijn maat, even geappt en binnen een paar uur antwoord. Zit perfect.",
    date: "november 2026",
  },
  {
    name: "Noa B.",
    rating: 5,
    productSlug: "dior-b30-baby-blue",
    text: "Kleur klopt met de foto's, wat ik niet van elke webshop kan zeggen. Draag hem nu bijna dagelijks.",
    date: "oktober 2026",
  },
  {
    name: "Milan R.",
    rating: 5,
    productSlug: "on-cloud-black-white",
    text: "Goede prijs en snel geleverd. Had zelf een halve maat groter gewild, maar dat lag aan mij.",
    date: "oktober 2026",
  },
  {
    name: "Jesse T.",
    rating: 5,
    text: "Derde bestelling hier. Altijd op voorraad wat er staat en je krijgt gewoon een mens aan de lijn.",
    date: "november 2026",
  },
  {
    name: "Lars M.",
    rating: 5,
    productSlug: "chanel-trainers-oversized-white",
    text: "Netjes verpakt en de track & trace kwam dezelfde avond nog binnen.",
    date: "september 2026",
  },
];
