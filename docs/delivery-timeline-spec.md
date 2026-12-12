# Delivery Timeline — Visual Component Specification

## Overview

A visual 3-step delivery timeline shown on the product page. This is one of RE:WEAR's most effective conversion elements — it makes the abstract "4-7 werkdagen" concrete by showing actual dates.

## Visual Design

```
  ✓ Besteld          → Verzonden          ○ Bezorgd
  Vandaag              16 dec               19 dec – 24 dec
  ●━━━━━━━━━━━━━━━━━━━●━━━━━━━━━━━━━━━━━━━○
```

### Steps
1. **Besteld** — green checkmark, "Vandaag" — always current state
2. **Verzonden** — arrow icon, calculated ship date — next business day after order (or same day if before cutoff)
3. **Bezorgd** — open circle, calculated delivery range — ship date + 4 to 7 business days

### Visual States
- Step 1 (Besteld): Green filled circle, green text
- Step 2 (Verzonden): Gold/accent circle, dark text
- Step 3 (Bezorgd): Grey open circle, muted text
- Progress line: solid from step 1 to 2, dashed from step 2 to 3

## Date Calculation Logic

### Rules
1. **Cutoff time:** 17:30 (the site says "Voor 17:30 besteld, vandaag verzonden")
2. **Business days only:** Skip weekends (Saturday, Sunday)
3. **Ship date:** If ordered before 17:30 on a weekday → ships today. If after 17:30 or on weekend → next business day
4. **Standard delivery:** Ship date + 4 to 7 business days
5. **Express delivery:** Ship date + 1 to 2 business days

### Date Format
Dutch format: "16 dec", "19 dec – 24 dec"
Month abbreviations: jan, feb, mrt, apr, mei, jun, jul, aug, sep, okt, nov, dec

### PHP Implementation Outline
```php
function dsb_delivery_dates() {
    $now = new DateTime('now', new DateTimeZone('Europe/Amsterdam'));
    $hour = (int) $now->format('H');
    $minute = (int) $now->format('i');
    $is_weekday = !in_array($now->format('N'), ['6', '7']);

    // Ship date
    if ($is_weekday && ($hour < 17 || ($hour === 17 && $minute < 30))) {
        $ship_date = clone $now;
    } else {
        $ship_date = dsb_next_business_day($now);
    }

    // Delivery range (4-7 business days from ship date)
    $delivery_min = dsb_add_business_days($ship_date, 4);
    $delivery_max = dsb_add_business_days($ship_date, 7);

    // Express range (1-2 business days)
    $express_min = dsb_add_business_days($ship_date, 1);
    $express_max = dsb_add_business_days($ship_date, 2);

    return [
        'ordered'      => $now->format('j M'),
        'shipped'      => $ship_date->format('j M'),
        'delivered_min' => $delivery_min->format('j M'),
        'delivered_max' => $delivery_max->format('j M'),
        'express_min'   => $express_min->format('j M'),
        'express_max'   => $express_max->format('j M'),
    ];
}

function dsb_next_business_day(DateTime $date) {
    $next = clone $date;
    $next->modify('+1 day');
    while (in_array($next->format('N'), ['6', '7'])) {
        $next->modify('+1 day');
    }
    return $next;
}

function dsb_add_business_days(DateTime $start, int $days) {
    $date = clone $start;
    $added = 0;
    while ($added < $days) {
        $date->modify('+1 day');
        if (!in_array($date->format('N'), ['6', '7'])) {
            $added++;
        }
    }
    return $date;
}
```

## Text Below Timeline

```
Gratis standaardbezorging in 4–7 werkdagen.
Haast? Kies bij het afrekenen Express (€9,99) en heb je bestelling binnen 1–2 werkdagen.
```

## JavaScript Enhancement (optional)

If the user is on the page past 17:30 and the dates were calculated server-side before cutoff, a small JS can update the dates client-side. This is optional — most users won't sit on the page that long.

## Responsive Design

- Mobile: stack vertically with connecting line
- Desktop: horizontal with connecting line
- Always visible — no collapsible/accordion
