/**
 * The shop's commercial terms, in one place.
 *
 * Before this file the cutoff time, the returns window and the delivery
 * promise were written out by hand in more than twenty components, and they
 * had already drifted apart: 17:30 in one place and 17:00 in another, "30
 * dagen" beside "14 dagen", an express tier that the shop does not sell.
 * Anything a customer could hold the shop to lives here now, so there is one
 * thing to change when the terms change.
 */

export const TIME_ZONE = "Europe/Amsterdam";

/** Orders placed before this time on a shipping day go out the same day. */
export const CUTOFF_HOUR = 17;
export const CUTOFF_MINUTE = 0;
export const CUTOFF_LABEL = "17:00";

export const RETURN_DAYS = 14;

export const WHATSAPP_NUMBER = "+31 6 8560 9553";
export const WHATSAPP_URL = "https://wa.me/31685609553";
export const EMAIL = "info@dripstorebro.com";

/**
 * The payment methods this shop actually takes, confirmed by the owner.
 * Named here once so the footer, the product page and the cart cannot drift.
 */
export const PAYMENT_METHODS = ["iDEAL", "Wero"] as const;

/** The owner's own figure. Shown as given, never dressed up. */
export const CUSTOMERS_SERVED = "6.500+ tevreden klanten";

/** The carrier. Its delivery calendar is already modelled below (Mon–Sat). */
export const CARRIER = "PostNL";

/**
 * Pages that exist on the live WordPress site, verified against
 * /wp-json/wp/v2/pages. Nothing here is invented: every slug below is a
 * published page. The demo runs on its own domain, so these are absolute;
 * in the WordPress theme they become relative permalinks.
 *
 * NOTE FOR THE OWNER: /verzendbeleid currently states shipping costs of
 * €9,99 / €14,99 / €15 and a 1–2 working day dispatch window, which
 * contradicts the free-shipping, order-before-17:00 promise on this site.
 * That page needs updating; it is not edited from here.
 */
export const PAGES = {
  shipping: "https://dripstorebro.com/verzendbeleid",
  returns: "https://dripstorebro.com/retourbeleid",
  terms: "https://dripstorebro.com/algemene-voorwaarden",
  privacy: "https://dripstorebro.com/privacybeleid",
  contact: "https://dripstorebro.com/contact",
  about: "https://dripstorebro.com/over-ons",
  account: "https://dripstorebro.com/mijn-account",
  checkout: "https://dripstorebro.com/shop-checkout",
} as const;

/** Shared sentences. Section headings stay in their sections; these are the
 *  claims that must read the same wherever they appear. */
export const DELIVERY_PROMISE =
  "Op werkdagen vóór 17:00 besteld, de volgende werkdag in huis.";
export const DELIVERY_PROMISE_SHORT = "Voor 17:00 besteld, morgen in huis";
export const DELIVERY_CONDITIONS =
  "Geldt voor direct leverbare producten en toepasselijke bestemmingen.";
export const SHIPPING_LINE =
  "Verzending is altijd gratis, ongeacht het bedrag van je bestelling.";
/**
 * Pre-order: a size the shop has sold out of can still be ordered, and the
 * owner's window for getting it in is 10 to 15 working days. Stated as the
 * owner states it; the dates below are computed from it, never written down.
 */
export const PREORDER_MIN_DAYS = 10;
export const PREORDER_MAX_DAYS = 15;
export const PREORDER_LINE =
  "Dit item is op pre-order. Deze heb je binnen 10 tot 15 werkdagen in huis.";
export const PREORDER_SHORT = "Pre-order \u00b7 10 tot 15 werkdagen";

export const RETURNS_LINE =
  "Je hebt na ontvangst 14 dagen bedenktijd. Neem contact op met onze klantenservice wanneer je een product wilt ruilen of retourneren.";

/* ────────────────────────────────────────────────────────────────────────
   Delivery dates

   Computed, never written down. Two separate calendars: a parcel leaves on a
   working day (Mon–Fri), and PostNL delivers Mon–Sat, so an order that ships
   on Friday arrives on Saturday rather than waiting for Monday. Dutch public
   holidays close both.
   ──────────────────────────────────────────────────────────────────────── */

const MONTHS_NL = ["jan", "feb", "mrt", "apr", "mei", "jun", "jul", "aug", "sep", "okt", "nov", "dec"];
const DAYS_NL = ["zo", "ma", "di", "wo", "do", "vr", "za"];

/** Y/M/D/H/M as they read in Amsterdam, whatever zone the server runs in. */
function amsterdamNow(now: Date) {
  const parts = new Intl.DateTimeFormat("en-GB", {
    timeZone: TIME_ZONE,
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
  }).formatToParts(now);

  const get = (type: string) =>
    Number(parts.find((p) => p.type === type)?.value ?? "0");

  return {
    year: get("year"),
    month: get("month"),
    day: get("day"),
    // "24" at midnight in some engines; fold it back to 0.
    hour: get("hour") % 24,
    minute: get("minute"),
  };
}

/**
 * A calendar day held at UTC midnight. Day arithmetic on a civil date must not
 * carry a time of day with it, or a DST change moves the date by one.
 */
function civil(year: number, month: number, day: number): Date {
  return new Date(Date.UTC(year, month - 1, day));
}

function addDays(date: Date, days: number): Date {
  const next = new Date(date);
  next.setUTCDate(next.getUTCDate() + days);
  return next;
}

function key(date: Date): string {
  return date.toISOString().slice(0, 10);
}

/** Anonymous Gregorian computus. Returns Easter Sunday for the year. */
function easterSunday(year: number): Date {
  const a = year % 19;
  const b = Math.floor(year / 100);
  const c = year % 100;
  const d = Math.floor(b / 4);
  const e = b % 4;
  const f = Math.floor((b + 8) / 25);
  const g = Math.floor((b - f + 1) / 3);
  const h = (19 * a + b - d - g + 15) % 30;
  const i = Math.floor(c / 4);
  const k = c % 4;
  const l = (32 + 2 * e + 2 * i - h - k) % 7;
  const m = Math.floor((a + 11 * h + 22 * l) / 451);
  const month = Math.floor((h + l - 7 * m + 114) / 31);
  const day = ((h + l - 7 * m + 114) % 31) + 1;
  return civil(year, month, day);
}

const holidayCache = new Map<number, Set<string>>();

/** The Dutch public holidays on which neither PostNL nor the shop works. */
function holidays(year: number): Set<string> {
  const cached = holidayCache.get(year);
  if (cached) return cached;

  const easter = easterSunday(year);
  const kingsDay = civil(year, 4, 27);
  // Koningsdag moves to the Saturday when the 27th falls on a Sunday.
  const kings = kingsDay.getUTCDay() === 0 ? civil(year, 4, 26) : kingsDay;

  const set = new Set(
    [
      civil(year, 1, 1), // Nieuwjaarsdag
      addDays(easter, 1), // Tweede paasdag
      kings,
      addDays(easter, 39), // Hemelvaartsdag
      addDays(easter, 50), // Tweede pinksterdag
      civil(year, 12, 25),
      civil(year, 12, 26),
    ].map(key)
  );

  holidayCache.set(year, set);
  return set;
}

function isHoliday(date: Date): boolean {
  return holidays(date.getUTCFullYear()).has(key(date));
}

/** A day the shop hands parcels over: Monday to Friday, no public holiday. */
export function isShippingDay(date: Date): boolean {
  const dow = date.getUTCDay();
  return dow >= 1 && dow <= 5 && !isHoliday(date);
}

/** A day the carrier delivers: Monday to Saturday, no public holiday. */
function isDeliveryDay(date: Date): boolean {
  const dow = date.getUTCDay();
  return dow >= 1 && dow <= 6 && !isHoliday(date);
}

function nextShippingDay(from: Date): Date {
  let d = addDays(from, 1);
  while (!isShippingDay(d)) d = addDays(d, 1);
  return d;
}

function nextDeliveryDay(from: Date): Date {
  let d = addDays(from, 1);
  while (!isDeliveryDay(d)) d = addDays(d, 1);
  return d;
}

export interface DeliveryPlan {
  /** Today is a shipping day and the clock has not passed the cutoff. */
  beforeCutoff: boolean;
  /** Minutes left before today's cutoff, or null once it has passed. */
  minutesLeft: number | null;
  shipDate: Date;
  deliveryDate: Date;
  /** "Vandaag" / "Morgen" / "di 16 dec" */
  shipLabel: string;
  deliveryLabel: string;
  /** Deliverable tomorrow — the claim the announcement bar makes. */
  nextDay: boolean;
}

export function formatDateNL(date: Date, today: Date): string {
  const diff = Math.round((+date - +today) / 86_400_000);
  if (diff === 0) return "Vandaag";
  if (diff === 1) return "Morgen";
  return `${DAYS_NL[date.getUTCDay()]} ${date.getUTCDate()} ${MONTHS_NL[date.getUTCMonth()]}`;
}

/**
 * When a parcel ordered right now leaves and when it lands.
 *
 * Nothing here is written down in advance: the dates follow from the clock in
 * Amsterdam, the 17:00 cutoff, the weekend and the public-holiday calendar.
 */
export function getDeliveryPlan(now: Date = new Date()): DeliveryPlan {
  const { year, month, day, hour, minute } = amsterdamNow(now);
  const today = civil(year, month, day);

  const minutesNow = hour * 60 + minute;
  const cutoff = CUTOFF_HOUR * 60 + CUTOFF_MINUTE;
  const beforeCutoff = isShippingDay(today) && minutesNow < cutoff;

  const shipDate = beforeCutoff ? today : nextShippingDay(today);
  const deliveryDate = nextDeliveryDay(shipDate);

  return {
    beforeCutoff,
    minutesLeft: beforeCutoff ? cutoff - minutesNow : null,
    shipDate,
    deliveryDate,
    shipLabel: formatDateNL(shipDate, today),
    deliveryLabel: formatDateNL(deliveryDate, today),
    nextDay: Math.round((+deliveryDate - +today) / 86_400_000) === 1,
  };
}

export interface PreorderPlan {
  minDate: Date;
  maxDate: Date;
  /** "ma 5 jan" — the near end of the window. */
  minLabel: string;
  maxLabel: string;
}

/**
 * The two ends of the pre-order window, counted in working days from today
 * and landing on days the carrier actually delivers. Same calendar as
 * getDeliveryPlan, so the two can never disagree about a holiday.
 */
export function getPreorderPlan(now: Date = new Date()): PreorderPlan {
  const { year, month, day } = amsterdamNow(now);
  const today = civil(year, month, day);

  const advance = (workingDays: number): Date => {
    let d = today;
    for (let i = 0; i < workingDays; i++) d = nextShippingDay(d);
    /* Land on a day the carrier delivers — a Saturday counts, a Sunday does not. */
    while (!isDeliveryDay(d)) d = addDays(d, 1);
    return d;
  };

  const minDate = advance(PREORDER_MIN_DAYS);
  const maxDate = advance(PREORDER_MAX_DAYS);

  return {
    minDate,
    maxDate,
    minLabel: formatDateNL(minDate, today),
    maxLabel: formatDateNL(maxDate, today),
  };
}

/** "3 u 12 m" / "48 m" — the time left before today's cutoff. */
export function formatCountdown(minutes: number): string {
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  return h > 0 ? `${h} u ${m} m` : `${m} m`;
}
