# Size Chart — Interactive Modal Specification

## Overview

This is one of RE:WEAR's strongest conversion features. An interactive size calculator that takes user measurements and recommends a size, combined with full size tables. This reduces returns and builds buyer confidence.

## Modal Structure

### Trigger
- "Maattabel" link next to size selector label
- "Open de maattabel →" link in size advice section
- Opens as a centered modal overlay

### Tab Navigation
3 tabs: **Sneakers** | **Tops** | **Broeken**
Default tab: Sneakers (since DSB is primarily a sneaker store)

---

## Tab 1: Sneakers

### Calculator Section
"Bereken je maat in 30 seconden"

**Instructions:**
1. Zet een vel papier tegen de muur en ga erop staan, hiel tegen de muur.
2. Zet een streepje bij het puntje van je langste teen.
3. Meet van de muur tot het streepje in cm. Meet allebei je voeten en gebruik de langste. Meet het liefst aan het eind van de dag, met sokken aan.

**Inputs:**
- Voetlengte (cm) — number input, 0.1 step
- Je gebruikelijke maat (optioneel) — EU size select

**Logic:**
```
foot_length_cm → EU_size mapping:
21.8 → 35
22.2 → 35.5
22.5 → 36
22.8 → 36.5
23.2 → 37
23.5 → 37.5
23.8 → 38
24.2 → 38.5
24.5 → 39
24.8 → 39.5
25.2 → 40
25.5 → 40.5
25.8 → 41
26.2 → 41.5
26.5 → 42
26.8 → 42.5
27.2 → 43
27.5 → 43.5
27.8 → 44
28.2 → 44.5
28.5 → 45
28.8 → 45.5
29.2 → 46
29.5 → 46.5
29.8 → 47
30.2 → 47.5
30.5 → 48
```

Highlight the recommended row in the table when user enters measurement.
Show "niet in dit model" for sizes not available in the current product.

### Size Table

| EU-maat | Voetlengte (cm) |
|---------|-----------------|
| 35      | 21,8            |
| 35,5    | 22,2            |
| 36      | 22,5            |
| 36,5    | 22,8            |
| 37      | 23,2            |
| ...     | ...             |
| 48      | 30,5            |

### Tips
- "EU-maten zijn voor heren en dames gelijk."
- "De voetlengte is een richtwaarde volgens de Europese maatnorm; de pasvorm kan per merk en model iets verschillen."
- "Twijfel je tussen twee maten? Neem de grotere. Brede voet of dikke sokken: neem een halve maat groter."

---

## Tab 2: Tops

### Calculator Section
"Vind je maat voor tops"

**Inputs:**
- Je lengte (cm) — number input
- Je gewicht (kg) — number input
- Fit preference: Strak / Normaal / Oversized (radio buttons)

**Logic:**
Fit adjustment: Strak = size down, Oversized = size up

### Size Table

| Maat | Borstomtrek    | Je lengte      | Je gewicht  |
|------|----------------|----------------|-------------|
| XS   | 84 – 89 cm    | < 165 cm       | < 58 kg     |
| S    | 89 – 96 cm    | 165 – 172 cm   | 58 – 67 kg  |
| M    | 96 – 104 cm   | 172 – 178 cm   | 67 – 77 kg  |
| L    | 104 – 112 cm  | 178 – 184 cm   | 77 – 87 kg  |
| XL   | 112 – 120 cm  | 184 – 190 cm   | 87 – 97 kg  |
| XXL  | 120 – 128 cm  | > 190 cm       | > 97 kg     |

### Tips
- "Hoe meet je? Leg het meetlint onder je armen, op het breedste punt van je borst, zonder aan te trekken."

---

## Tab 3: Broeken

### Calculator Section
"Vind je maat voor broeken"

**Inputs:**
- Taille (cm) — number input
- Heupomtrek (optioneel) (cm) — number input

### Size Table

| Maat | Jeans (W)   | Taille       | Heupomtrek    |
|------|-------------|--------------|---------------|
| XS   | W28         | 71 – 74 cm  | 86 – 90 cm   |
| S    | W29 – W30   | 74 – 79 cm  | 90 – 95 cm   |
| M    | W31 – W32   | 79 – 84 cm  | 95 – 100 cm  |
| L    | W33 – W34   | 84 – 89 cm  | 100 – 105 cm |
| XL   | W36         | 89 – 97 cm  | 105 – 111 cm |
| XXL  | W38         | 97 – 104 cm | 111 – 117 cm |

### Tips
- "Hoe meet je? Taille: ter hoogte van je navel. Heupen: op het breedste punt."

---

## Footer Text (all tabs)
"Maten kunnen per model iets verschillen. Twijfel je? Stuur ons een bericht voor je bestelt, dan adviseren we je de juiste maat."

WhatsApp link/button here.

## Technical Notes
- Pure vanilla JS, no libraries
- Smooth tab transitions (CSS)
- Keyboard accessible (Escape to close, Tab through inputs)
- Responsive: full-screen on mobile, centered modal on desktop
- Remember last used tab in localStorage
- Close button: × in top right
- Click outside modal to close
