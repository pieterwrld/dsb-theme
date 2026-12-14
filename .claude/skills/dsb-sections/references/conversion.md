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
minimum, ordered before 17:30 ships the same day, 30 days to return, WhatsApp
answered in minutes, every item in stock and ready now.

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
- `maat 42`, `4–7 werkdagen`, `voor 17:30 besteld`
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

**Sizes:** "Doorgestreepte maten zijn uitverkocht." · "Nog 2 maten op voorraad
— deze gaan snel." · "Kies eerst een maat."

**Trust block:** Veilig betalen / iDEAL, Wero, creditcard — Gratis verzending /
Altijd, zonder minimum — Express mogelijk / Binnen 1–2 werkdagen — 30 dagen
retour / Niet goed? Retour.

**Delivery:** "Gratis standaardbezorging in 4–7 werkdagen. Haast? Kies bij het
afrekenen Express (€9,99) en je hebt hem binnen 1–2 werkdagen."

**Fit:** "Dit model valt normaal. Twijfel je tussen twee maten? Neem de
grotere." · "Brede voet? Kies een halve maat groter." · "Meet aan het eind van
de dag — je voet is dan op zijn grootst."

Some products run a size small. When that is known, say it where the size is
chosen, not in a tab further down.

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
