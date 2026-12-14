# DripStoreBro — design system

The contract for this site, read off the code that ships, not off a mood board.
`src/app/globals.css` is the source of truth; this file explains the decisions
behind it so a new section can be built without re-deriving them.

If you change a rule here, change `globals.css` in the same commit.

---

## 1. The two rules that hold the whole thing together

**Bordeaux owns one region and one role.** The region is the marquee band welded
under the hero (`AccentBand`). The role is *sale, urgency, primary action* —
discount badges, the last-pair line, the add-to-cart button and its hover.
Nothing else is bordeaux. The moment it decorates a heading or an icon it stops
meaning "act", and the page loses its only strong signal.

The region is *one per page*, and it can be handed over rather than duplicated.
The collection page has no `AccentBand`, so there the masthead (`.coll-head`)
takes the licence: ink with bordeaux blooming out of one corner. A page never
carries both.

**Emphasis is italic, not colour.** `.tone-em` inside a heading — "Dezelfde
*signatuur*", "Maak je outfit *af*". This is what keeps rule 1 affordable: the
page still has emphasis everywhere without spending the accent on it.

Everything else is ink, white and warm neutrals.

---

## 2. Colour

| Token | Value | Used for |
|---|---|---|
| `--color-background` | `#ffffff` | page |
| `--color-bg-off` | `#faf9f7` | alternating sections, inset panels |
| `--color-surface` | `#f4f2ee` | image wells, cards |
| `--color-surface-2` | `#e9e6e0` | tracks, inactive rules |
| `--color-foreground` | `#0a0a0a` | text, dark sections, primary button |
| `--color-ink-2 / -3` | `#121212` / `#1c1c1c` | layered dark surfaces |
| `--color-muted` | `#6f6a63` | secondary text |
| `--color-muted-dark` | `#9a948c` | disabled, struck-through |
| **`--color-accent`** | **`#6e1d2b`** | **bordeaux — see rule 1** |
| `--color-accent-deep` | `#4e101b` | bordeaux pressed/hover |
| `--color-accent-bg` | `#faf3f4` | the one tint of bordeaux allowed, for a highlighted table row |
| `--color-border-custom` | `#e7e4de` | every hairline |
| `--color-urgency` | `#d92d20` | hard errors only, not sale |
| `--color-success` | `#12a150` | in stock, trust ticks |

Contrast: bordeaux is 11.2:1 on white and 11.2:1 for white on bordeaux, so it
passes AA either way round. There is **no gold anywhere** — an earlier version
had it and it was removed on purpose. `grep -ri "gold\|d4af37\|b8860b" src/`
must return nothing.

## 3. Type

Geist Sans for everything, Geist Mono for numbers.

| Class | Size | Where |
|---|---|---|
| `.display-xl` | `clamp(3rem, 10.5vw, 8.75rem)` | hero and footer watermarks |
| `.display-lg` | `clamp(2.4rem, 6.6vw, 5.25rem)` | section headings |
| `.display-md` | `clamp(1.9rem, 4.4vw, 3.25rem)` | sub-section headings |
| `.display-product` | `clamp(1.55rem, 2.6vw, 2.2rem)` | product H1 — a name, not a heading |
| `.display-sm` | `clamp(1.35rem, 2.6vw, 1.9rem)` | modal titles, card headings |
| `.eyebrow` | 11px / 600 / `0.22em` / caps | the label above a heading |
| `.eyebrow-rule` | — | eyebrow with a 1.75rem hairline before it |
| `.label-mono` | 11px mono / `0.14em` / caps | chips, badges, counters |
| `.num` | mono / tabular / `-0.035em` | **every price, size, date, measurement** |

`.display` is the shared base: 800 weight, uppercase, `-0.038em`, line-height
0.86.

**Use `.num`, never bare `font-mono`, for numbers.** Geist Mono puts every glyph
on one advance, so the comma in `199,95` claims a full digit's width and the
price reads `199 , 95`. `.num` claws that back while keeping digits tabular, so
columns still align.

## 4. Motion

The thesis: **one authored focal sequence per page, quiet everywhere else.**

- **The hero owns the choreography.** Masked headline lines rising from behind
  their own baseline (`.line > span`, staggered by `--ld`), then the eyebrow,
  then the intro, then the cards dealing in (`.deal-in`).
- **Section headings get `.reveal-quiet`** — a 0.5s opacity fade, no travel.
  Repeating the hero's staging at every section is what made the first version
  feel cheap.
- **`.reveal` (28px rise, staggered) is only for genuine lists** — the
  collection tiles, the "Zo werkt het" steps. Not for a heading, not for a
  paragraph, not for a single card.

Timing, and stick to it:

| Duration | For |
|---|---|
| 100–150 ms | immediate feedback (button press, chip toggle) |
| 150–300 ms | routine state change (hover, tab underline, size select) |
| 300–500 ms | layout and overlays (accordion, modal, sticky bar) |
| 500–800 ms | the authored entrance — hero only |

**Hover motion never moves a neighbour and never moves its own pointer target.**
`.card-lift` keeps the hovered element still and lifts a child
(`.card-lift__surface`) instead, so the cursor never falls off what it is
pointing at.

Everything is disabled under `prefers-reduced-motion: reduce`, including the
marquees. That block at the end of `globals.css` is not optional.

## 5. Components already in the system

Reach for these before writing new CSS.

| Class | Contract |
|---|---|
| `.shell` | page gutter — `max-width: 82rem`, 1.25rem padding, 2rem from 768px |
| `.btn` + `.btn--lg / --md / --flat` | pill button, caps, `:active` scale 0.97 |
| `.btn-dark` | ink button, hovers to bordeaux — the primary action |
| `.btn-light / -accent / -outline / -outline-dark` | the other four |
| `.btn__badge` | the round arrow inside a button; slides 3px on hover |
| `.accent-fill` | bordeaux block, white text — sale badges, the band |
| `.marquee` / `.marquee-plain` / `.marquee__track` | `--marquee-duration`, `--marquee-gap`; pauses on hover |
| `.swap-img` + `__a` / `__b` | card image swap, `:has()`-guarded so a one-image product never fades to an empty well |
| `.media-zoom` | 1.06 scale over 1.1s on hover |
| `.link-draw` | underline that draws in from the left |
| `.acc-panel` + `data-open` | accordion via `grid-template-rows: 0fr → 1fr` |
| `.pulse-dot` | the last-pair dot, and nothing else |
| `.scrollbar-hide`, `.clamp-2`, `.clamp-3`, `.noise` | utilities |

Radius is small and deliberate: `2–4px` on chips, buttons and wells, `999px` on
pills. There are **no** `--radius-*` tokens — an older set was removed, and
`rounded-[var(--radius-md)]` silently renders as no radius at all. If you see
one, it is a bug.

## 6. Layout

Spacing is a 4px scale. Sections breathe at `py-20 md:py-28`. Grids are
mobile-first: 2 columns on a phone, 3 on a tablet, 4 on a desktop, and the
collection tiles stay 2×2 on mobile by request.

The product page is a two-column grid at `lg:` with the gallery sticky
(`lg:sticky lg:top-24`) and the buy column scrolling beside it.

## 7. Checks before you call a section done

1. `npx tsc --noEmit` and `npm run build` are clean.
2. `grep -ri "gold\|d4af37\|b8860b\|var(--radius\|var(--bg-off)\|var(--accent)" src/`
   returns nothing. Those are all dead tokens.
3. Screenshot it at **1440×900 and 390×844** before saying it works. Not
   optional — building without looking is how the first version shipped broken.
4. Headings reveal once and quietly; only lists stagger.
5. Every price, size and date carries `.num`.
6. Nothing new is bordeaux unless it means sale, urgency, or "press me", and
   the page carries exactly one bordeaux region.
7. Every number on the page came from the API, and means what it says. A price
   of `0` is not a price — `isPriceless()` catches the variable products with
   no published variations (about one in fourteen) and the storefront asks
   instead of printing "€ 0,00".
8. Prices over ~20px use `.price-xl`, not `.num`. Geist Mono gives the comma a
   full digit's advance, which is invisible at 13px and reads as "169 , 95" at
   28.
7. No number on the page that the API did not supply.
