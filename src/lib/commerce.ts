/**
 * The delivery date engine. It holds no facts of its own: the cutoff, the
 * shipping and delivery weekdays, the delivery window and the closed dates all
 * come from the store configuration (see store-config.ts), which the owner
 * edits in WordPress under DSB Store Manager → Winkelinstellingen.
 *
 * Everything is computed on the Amsterdam clock, on civil dates held at UTC
 * midnight so a daylight-saving change can never move a date by one.
 */
import type { Commerce } from "./store-config";

const DAYS_NL = ["zo", "ma", "di", "wo", "do", "vr", "za"];
const MONTHS_NL = ["jan", "feb", "mrt", "apr", "mei", "jun", "jul", "aug", "sep", "okt", "nov", "dec"];

function amsterdamNow(now: Date, timeZone: string) {
  const parts = new Intl.DateTimeFormat("en-GB", {
    timeZone,
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
  }).formatToParts(now);
  const get = (type: string) => Number(parts.find((p) => p.type === type)?.value ?? "0");
  return {
    year: get("year"),
    month: get("month"),
    day: get("day"),
    // "24" at midnight in some engines; fold it back to 0.
    hour: get("hour") % 24,
    minute: get("minute"),
  };
}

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

/** ISO weekday: 1 = Monday … 7 = Sunday. */
function isoDay(date: Date): number {
  return ((date.getUTCDay() + 6) % 7) + 1;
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

/** Dutch public holidays: no parcels leave and none are delivered. */
function dutchHolidays(year: number): Set<string> {
  const cached = holidayCache.get(year);
  if (cached) return cached;
  const easter = easterSunday(year);
  const kingsDay = civil(year, 4, 27);
  // Koningsdag moves to the Saturday when the 27th falls on a Sunday.
  const kings = kingsDay.getUTCDay() === 0 ? civil(year, 4, 26) : kingsDay;
  const set = new Set(
    [
      civil(year, 1, 1),
      addDays(easter, 1),
      kings,
      addDays(easter, 39),
      addDays(easter, 50),
      civil(year, 12, 25),
      civil(year, 12, 26),
    ].map(key)
  );
  holidayCache.set(year, set);
  return set;
}

interface Calendar {
  isShippingDay(d: Date): boolean;
  isDeliveryDay(d: Date): boolean;
}

function calendar(c: Commerce): Calendar {
  const closed = new Set(c.closed_dates.filter((s) => /^\d{4}-\d{2}-\d{2}$/.test(s)));
  const holiday = (d: Date) => c.dutch_holidays && dutchHolidays(d.getUTCFullYear()).has(key(d));
  const shipDays = new Set(c.shipping_days.length ? c.shipping_days : [1, 2, 3, 4, 5]);
  const deliveryDays = new Set(c.delivery_days.length ? c.delivery_days : [1, 2, 3, 4, 5, 6]);
  return {
    isShippingDay: (d) => shipDays.has(isoDay(d)) && !holiday(d) && !closed.has(key(d)),
    isDeliveryDay: (d) => deliveryDays.has(isoDay(d)) && !holiday(d),
  };
}

function next(from: Date, ok: (d: Date) => boolean): Date {
  let d = addDays(from, 1);
  for (let i = 0; i < 60 && !ok(d); i++) d = addDays(d, 1);
  return d;
}

/** "Vandaag" / "Morgen" / "di 16 dec". */
export function formatDateNL(date: Date, today: Date): string {
  const diff = Math.round((+date - +today) / 86_400_000);
  if (diff === 0) return "Vandaag";
  if (diff === 1) return "Morgen";
  return `${DAYS_NL[date.getUTCDay()]} ${date.getUTCDate()} ${MONTHS_NL[date.getUTCMonth()]}`;
}

/** "wo 17 dec" or "wo 17 – do 18 dec" or "Morgen – do 18 dec". */
function formatRange(from: Date, to: Date, today: Date): string {
  if (+from === +to) return formatDateNL(from, today);
  const a = formatDateNL(from, today);
  const b = formatDateNL(to, today);
  // "wo 17 dec – do 18 dec" reads heavy: drop the first month when shared.
  if (/^\w\w \d+ \w+$/.test(a) && /^\w\w \d+ \w+$/.test(b) && from.getUTCMonth() === to.getUTCMonth()) {
    return `${a.replace(/ \w+$/, "")} – ${b}`;
  }
  return `${a} – ${b}`;
}

function parseCutoff(cutoff: string): number {
  const m = /^(\d{1,2}):(\d{2})$/.exec(cutoff.trim());
  if (!m) return 17 * 60 + 30;
  return Math.min(23, Number(m[1])) * 60 + Math.min(59, Number(m[2]));
}

export interface DeliveryPlan {
  /** Today is a shipping day and the clock has not passed the cutoff. */
  beforeCutoff: boolean;
  /** Minutes left before today's cutoff, or null once it has passed. */
  minutesLeft: number | null;
  /** The parcel leaves today. */
  shipsToday: boolean;
  /** "Vandaag" / "Morgen" / "ma 21 dec" */
  shipLabel: string;
  /** "wo 17 – do 18 dec": the expected delivery window, never a promise. */
  deliveryLabel: string;
  /** ISO dates, for structured data and tests. */
  shipDate: string;
  deliveryFrom: string;
  deliveryTo: string;
}

/**
 * When an in-stock order placed now leaves and when it is expected.
 * Ship: today when it is a shipping day before the cutoff, else the next
 * shipping day. Delivery: the configured window of delivery days after that.
 */
export function getDeliveryPlan(c: Commerce, now: Date = new Date()): DeliveryPlan {
  const cal = calendar(c);
  const { year, month, day, hour, minute } = amsterdamNow(now, c.timezone || "Europe/Amsterdam");
  const today = civil(year, month, day);

  const minutesNow = hour * 60 + minute;
  const cutoff = parseCutoff(c.cutoff);
  const beforeCutoff = cal.isShippingDay(today) && minutesNow < cutoff;
  const ship = beforeCutoff ? today : next(today, cal.isShippingDay);

  const minDays = Math.max(1, c.delivery_min_days);
  const maxDays = Math.max(minDays, c.delivery_max_days);
  let d = ship;
  let from = ship;
  for (let i = 1; i <= maxDays; i++) {
    d = next(d, cal.isDeliveryDay);
    if (i === minDays) from = d;
  }
  const to = d;

  return {
    beforeCutoff,
    minutesLeft: beforeCutoff ? cutoff - minutesNow : null,
    shipsToday: +ship === +today,
    shipLabel: formatDateNL(ship, today),
    deliveryLabel: formatRange(from, to, today),
    shipDate: key(ship),
    deliveryFrom: key(from),
    deliveryTo: key(to),
  };
}

export interface PreorderPlan {
  /** "di 5 – vr 8 jan" */
  label: string;
  from: string;
  to: string;
}

/**
 * The expected window for a pre-order: the configured lead time in working
 * (shipping) days from today, landing on a day the carrier delivers.
 */
export function getPreorderPlan(c: Commerce, lead: { min: number; max: number }, now: Date = new Date()): PreorderPlan {
  const cal = calendar(c);
  const { year, month, day } = amsterdamNow(now, c.timezone || "Europe/Amsterdam");
  const today = civil(year, month, day);
  const advance = (workingDays: number): Date => {
    let d = today;
    for (let i = 0; i < workingDays; i++) d = next(d, cal.isShippingDay);
    while (!cal.isDeliveryDay(d)) d = addDays(d, 1);
    return d;
  };
  const from = advance(Math.max(1, lead.min));
  const to = advance(Math.max(lead.min, lead.max, 1));
  return { label: formatRange(from, to, today), from: key(from), to: key(to) };
}

/** "3 u 12 m" / "48 m" — the time left before today's cutoff. */
export function formatCountdown(minutes: number): string {
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  return h > 0 ? `${h} u ${m} m` : `${m} m`;
}
