# Conversion patterns and Dutch copy

What actually moves someone from browsing to buying on this shop, and how it
should sound. Drawn from the RE:WEAR and Ryan Fashion teardowns in `docs/`, and
from what this catalogue can honestly claim.

---

## The one principle

**The truth converts here, so never fabricate.** Most variations in this
catalogue hold one or two pairs. That is real scarcity — stronger than any
invented countdown, and it survives a customer checking. Every urgency line on
this site is read off `low_stock_remaining`.

Things that are therefore banned: invented stock counts, star ratings with no
reviews behind them (every product reports `review_count: 0`), "X mensen
bekijken dit nu", countdown timers that reset on reload, strikethrough prices
against a "was" that never was.

Things that are true and worth repeating: free shipping on everything with no
minimum, ordered before 17:30 on a working day ships the same day, expected
delivery in 1–2 working days, 14 days to change your mind, WhatsApp answered
by a person. Pre-orders are separate: they carry their own lead time and
never the same-day promise.

**Never retype these facts.** They live in
`dsb-plugins/dsb-store-manager/config/defaults.json` (served and edited by the
plugin) — the cutoff, the delivery window, the return window, every promise
sentence, the WhatsApp number, the policy page URLs. `src/lib/commerce.ts`
holds the date engine behind `DeliveryTimeline`. Read them from the config. The previous
copy carried "17:30", "30 dagen" and a €9,99 express tier across twenty files,
none of which the shop offers, and fixing it meant twenty edits.

There is no express shipping. There is one speed and it is free.

## Where doubt lives, and what answers it

| Moment | The doubt | The answer, in place |
|---|---|---|
| Landing | "Is this a real shop?" | Brand marquee, the comparison table, photo reviews |
| Product, first look | "Is this legit at this price?" | `TrustBlock` directly under the price |
| Choosing a size | "What if it doesn't fit?" | Size chart with the cm calculator, "valt normaal", 30-day return |
| Hesitating | "Shall I think about it?" | Real remaining-stock line on the chosen size |
| Before pressing | "When does it arrive?" | Delivery timeline with actual dates, not "4–7 days" |
| Scrolled past the button | — | Sticky bar carrying the size and the price |
| Still unsure | "Can I ask someone?" | WhatsApp line under the detail panels |

That order is the product page's order. It is not decorative.

## Voice

Dutch, informal `je`, short sentences, no exclamation marks, no hype. Confident
rather than loud — the photography carries the glamour.

- `€ 199,95` — comma decimals, space after the symbol, `.num` class
- `maat 42`, `vandaag verzonden`, `voor 17:30 besteld`
- en dash in ranges: `18–23 dec`, `1–2 werkdagen`
- lowercase after a bullet, no full stop on a label

Headlines take italic emphasis, never colour: *Dezelfde drip. Niet dezelfde
prijs.* · *Maak je outfit af.* · *Vragen? Snel geregeld.*

## Lines that are in use, and work

**Stock**, by what the API reports for the chosen size:

| Stock | Line |
|---|---|
| 0 sizes | "Tijdelijk uitverkocht — stuur ons een WhatsApp voor je maat." |
| none chosen | "Op voorraad · klaar voor verzending" |
| 1 | "Laatste paar in maat 43 — wees er snel bij." |
| 2 | "Nog 2 in maat 43 — twijfel niet te lang." |
| 3–6 | "Bijna uitverkocht in maat 43" |
| 7+ | "Maat 43 op voorraad · klaar voor verzending" |

**Sizes:** "Selecteer je maat" · "Uitverkochte maten zijn niet selecteerbaar."
· "Kies eerst een maat."

**Trust block** ("Jouw voordelen bij DSB", under the buy button): Vandaag
verzonden / Op werkdagen vóór 17:30 besteld — Binnen 1–2 werkdagen in huis —
Gratis verzending — 14 dagen bedenktijd. A pre-order size swaps the block for
its own lead time.

**Delivery:** "Voor 17:30 besteld, vandaag verzonden." then "Binnen 1–2
werkdagen in huis." and under
the timeline "Je bestelling wordt gratis verzonden. Zodra je pakket onderweg
is, ontvang je een track & trace per e-mail."

**Fit:** "Bekijk de maattabel om jouw maat te bepalen. Twijfel je over de
juiste maat? Neem gerust contact met ons op via WhatsApp."

Do not write that a model "valt normaal" or that everyone should size up: that
was asserted for all 234 products and measured for none. Say it only where the
product data says it.

**Payment:** name no brands. The Store API reports one active gateway and it
is not iDEAL, so "Veilig afrekenen met de beschikbare betaalmethoden" is the
honest line until the owner confirms the live list.

**Help:** "Twijfel je nog over je maat? Stuur ons een WhatsApp — meestal binnen
een paar minuten antwoord." → `https://wa.me/31685609553`

**Buttons:** "In winkelwagen" with the arrow badge · "Toegevoegd ✓" ·
"Ontdekken" · "Bekijk de collectie" · "Profiteer nu". Never "Klik hier",
never "Submit".

## Patterns worth copying from the references

**RE:WEAR** — the trust checklist above the fold; the delivery timeline with
calculated dates; the size calculator; the sticky add-to-cart; the repeating
category name as a collection header; inline trust badges between rows of
products.

**Ryan Fashion** — the editorial grid that breaks rhythm instead of repeating a
4-up; typography doing the work colour usually does.

What not to copy from either: a second accent colour, a shimmer, a
fade-and-rise on every section.

## Mobile

Most of the traffic. The thumb owns the bottom third, so the sticky bar is the
primary action and it carries the price. The size grid is five across. The
gallery swipes natively with scroll-snap, no library. Nothing important sits
behind a hover.

## What to measure once it is live

Add-to-cart rate by whether a size was chosen first; size-chart opens against
return rate; sticky-bar presses against in-page presses; drop-off on products
where every size is sold out — that one is the back-in-stock capture in
`catalogue.md`.
