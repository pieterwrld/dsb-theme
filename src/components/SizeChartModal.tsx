"use client";

import { useEffect, useRef, useState } from "react";

type Tab = "sneakers" | "tops" | "broeken";

/** EU size against foot length in cm. A table, not a formula: feet aren't linear. */
const SNEAKER_ROWS: { eu: string; cm: number }[] = [
  { eu: "36", cm: 22.5 },
  { eu: "37", cm: 23.2 },
  { eu: "38", cm: 24.0 },
  { eu: "39", cm: 24.7 },
  { eu: "40", cm: 25.4 },
  { eu: "41", cm: 26.1 },
  { eu: "42", cm: 26.8 },
  { eu: "43", cm: 27.5 },
  { eu: "44", cm: 28.2 },
  { eu: "45", cm: 29.0 },
  { eu: "46", cm: 29.7 },
];

const TOP_ROWS = [
  { size: "S", chest: "88–96", length: "168–176" },
  { size: "M", chest: "96–104", length: "174–182" },
  { size: "L", chest: "104–112", length: "180–188" },
  { size: "XL", chest: "112–120", length: "186–194" },
  { size: "XXL", chest: "120–128", length: "192–200" },
];

const PANT_ROWS = [
  { size: "S", waist: "76–81", eu: "46–48" },
  { size: "M", waist: "81–86", eu: "48–50" },
  { size: "L", waist: "86–94", eu: "50–52" },
  { size: "XL", waist: "94–102", eu: "52–54" },
  { size: "XXL", waist: "102–110", eu: "54–56" },
];

function recommendSneaker(cm: number): { eu: string; note: string } | null {
  if (!cm || cm < 19 || cm > 34) return null;
  // Round up: a shoe that is a touch long beats one that pinches.
  const hit =
    SNEAKER_ROWS.find((r) => cm <= r.cm + 0.35) ??
    SNEAKER_ROWS[SNEAKER_ROWS.length - 1];
  const exact = Math.abs(hit.cm - cm) <= 0.2;
  return {
    eu: hit.eu,
    note: exact
      ? "Dit is jouw maat."
      : cm > hit.cm
        ? "Zit aan de krappe kant — bij een brede voet een halve maat groter."
        : "Iets ruimte over, precies goed met een sok.",
  };
}

function recommendTop(lengthCm: number, weightKg: number): string | null {
  if (!lengthCm || !weightKg) return null;
  if (lengthCm < 120 || lengthCm > 230 || weightKg < 35 || weightKg > 200)
    return null;
  // Weight drives the chest; length only nudges it at the extremes.
  let i = weightKg < 65 ? 0 : weightKg < 78 ? 1 : weightKg < 92 ? 2 : weightKg < 108 ? 3 : 4;
  if (lengthCm >= 190 && i < 4) i += 1;
  if (lengthCm <= 170 && i > 0) i -= 1;
  return TOP_ROWS[i].size;
}

function recommendPant(waistCm: number): string | null {
  if (!waistCm || waistCm < 60 || waistCm > 130) return null;
  const hit = PANT_ROWS.find((r) => {
    const [lo, hi] = r.waist.split("–").map(Number);
    return waistCm >= lo && waistCm <= hi;
  });
  return hit?.size ?? (waistCm < 76 ? "S" : "XXL");
}

export function SizeChartModal({
  open,
  onClose,
  initialTab = "sneakers",
}: {
  open: boolean;
  onClose: () => void;
  initialTab?: Tab;
}) {
  const [tab, setTab] = useState<Tab>(initialTab);
  const [foot, setFoot] = useState("");
  const [bodyLength, setBodyLength] = useState("");
  const [weight, setWeight] = useState("");
  const [waist, setWaist] = useState("");
  const panelRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
    };
    document.addEventListener("keydown", onKey);
    const prev = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    panelRef.current?.focus();
    return () => {
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = prev;
    };
  }, [open, onClose]);

  if (!open) return null;

  const sneaker = recommendSneaker(parseFloat(foot.replace(",", ".")));
  const top = recommendTop(
    parseFloat(bodyLength.replace(",", ".")),
    parseFloat(weight.replace(",", "."))
  );
  const pant = recommendPant(parseFloat(waist.replace(",", ".")));

  return (
    <div
      className="fixed inset-0 z-[90] flex items-end sm:items-center justify-center"
      role="dialog"
      aria-modal="true"
      aria-label="Maattabel"
    >
      <button
        aria-label="Sluiten"
        onClick={onClose}
        className="absolute inset-0 bg-[rgba(10,10,10,0.5)] fade-in"
        style={{ ["--delay" as string]: "0ms" }}
      />

      <div
        ref={panelRef}
        tabIndex={-1}
        className="relative w-full sm:max-w-[560px] max-h-[92vh] sm:max-h-[86vh] overflow-y-auto bg-background rounded-t-[10px] sm:rounded-[6px] outline-none rise-in"
      >
        <div className="sticky top-0 z-10 bg-background border-b border-[var(--color-border-custom)]">
          <div className="flex items-center justify-between px-5 pt-5 pb-3">
            <h2 className="display display-sm">Maattabel</h2>
            <button
              onClick={onClose}
              aria-label="Sluiten"
              className="w-8 h-8 -mr-1 flex items-center justify-center text-muted hover:text-foreground transition-colors"
            >
              <svg
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
              >
                <path d="M18 6L6 18M6 6l12 12" />
              </svg>
            </button>
          </div>
          <div className="flex px-5 gap-5">
            {(
              [
                ["sneakers", "Sneakers"],
                ["tops", "Tops"],
                ["broeken", "Broeken"],
              ] as const
            ).map(([key, label]) => (
              <button
                key={key}
                onClick={() => setTab(key)}
                aria-current={tab === key}
                className={`relative pb-2.5 text-[13px] font-semibold transition-colors ${
                  tab === key ? "text-foreground" : "text-muted hover:text-foreground"
                }`}
              >
                {label}
                <span
                  className={`absolute left-0 right-0 -bottom-px h-[2px] transition-transform duration-200 origin-left ${
                    tab === key ? "bg-foreground scale-x-100" : "scale-x-0"
                  }`}
                />
              </button>
            ))}
          </div>
        </div>

        <div className="px-5 py-5">
          {tab === "sneakers" && (
            <>
              <Calculator
                label="Meet je voet van hiel tot langste teen"
                suffix="cm"
                value={foot}
                onChange={setFoot}
                placeholder="26,5"
                result={sneaker && { big: `EU ${sneaker.eu}`, note: sneaker.note }}
              />
              <Table
                head={["EU maat", "Voetlengte"]}
                rows={SNEAKER_ROWS.map((r) => [
                  r.eu,
                  `${r.cm.toFixed(1).replace(".", ",")} cm`,
                ])}
                highlight={sneaker?.eu}
              />
              <Tips
                items={[
                  "Meet aan het eind van de dag — je voet is dan op zijn grootst.",
                  "Brede voet? Neem een halve maat groter.",
                  "Twijfel je tussen twee maten? Neem de grotere.",
                ]}
              />
            </>
          )}

          {tab === "tops" && (
            <>
              <div className="grid grid-cols-2 gap-3">
                <Field
                  label="Lengte"
                  suffix="cm"
                  value={bodyLength}
                  onChange={setBodyLength}
                  placeholder="182"
                />
                <Field
                  label="Gewicht"
                  suffix="kg"
                  value={weight}
                  onChange={setWeight}
                  placeholder="78"
                />
              </div>
              {top && <Result big={top} note="Op basis van lengte en gewicht." />}
              <Table
                head={["Maat", "Borstomvang", "Lengte"]}
                rows={TOP_ROWS.map((r) => [r.size, `${r.chest} cm`, `${r.length} cm`])}
                highlight={top ?? undefined}
              />
              <Tips
                items={[
                  "Onze tops vallen regular fit.",
                  "Wil je hem oversized dragen? Neem een maat groter.",
                ]}
              />
            </>
          )}

          {tab === "broeken" && (
            <>
              <Calculator
                label="Meet je taille op de smalste plek"
                suffix="cm"
                value={waist}
                onChange={setWaist}
                placeholder="84"
                result={pant ? { big: pant, note: "Op basis van je taille." } : null}
              />
              <Table
                head={["Maat", "Taille", "EU"]}
                rows={PANT_ROWS.map((r) => [r.size, `${r.waist} cm`, r.eu])}
                highlight={pant ?? undefined}
              />
              <Tips
                items={[
                  "Meet over je onderbroek, niet over een spijkerbroek.",
                  "Tussen twee maten in? Neem de grotere — de band geeft mee.",
                ]}
              />
            </>
          )}
        </div>
      </div>
    </div>
  );
}

function Calculator({
  label,
  suffix,
  value,
  onChange,
  placeholder,
  result,
}: {
  label: string;
  suffix: string;
  value: string;
  onChange: (v: string) => void;
  placeholder: string;
  result: { big: string; note: string } | null | undefined;
}) {
  return (
    <>
      <Field
        label={label}
        suffix={suffix}
        value={value}
        onChange={onChange}
        placeholder={placeholder}
      />
      {result && <Result big={result.big} note={result.note} />}
    </>
  );
}

function Field({
  label,
  suffix,
  value,
  onChange,
  placeholder,
}: {
  label: string;
  suffix: string;
  value: string;
  onChange: (v: string) => void;
  placeholder: string;
}) {
  return (
    <label className="block">
      <span className="block text-[12px] text-muted mb-1.5">{label}</span>
      <span className="relative flex items-center">
        <input
          type="text"
          inputMode="decimal"
          value={value}
          placeholder={placeholder}
          onChange={(e) => onChange(e.target.value)}
          className="w-full h-11 px-3 pr-10 text-[14px] num bg-background border border-[var(--color-border-custom)] rounded-[3px] outline-none transition-colors focus:border-foreground"
        />
        <span className="absolute right-3 label-mono text-[11px] text-muted">
          {suffix}
        </span>
      </span>
    </label>
  );
}

function Result({ big, note }: { big: string; note: string }) {
  return (
    <div className="mt-3 flex items-center gap-3 px-4 py-3 rounded-[4px] bg-[var(--color-bg-off)] border border-[var(--color-border-custom)]">
      <span className="display text-[22px] leading-none text-[var(--color-accent)]">
        {big}
      </span>
      <span className="text-[12px] text-muted leading-snug">{note}</span>
    </div>
  );
}

function Table({
  head,
  rows,
  highlight,
}: {
  head: string[];
  rows: string[][];
  highlight?: string;
}) {
  return (
    <table className="w-full mt-5 text-[13px] border-collapse">
      <thead>
        <tr>
          {head.map((h) => (
            <th
              key={h}
              className="text-left eyebrow text-muted pb-2 border-b border-[var(--color-border-custom)] font-semibold"
            >
              {h}
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {rows.map((r) => {
          const on = highlight !== undefined && r[0] === highlight;
          return (
            <tr
              key={r[0]}
              className={on ? "bg-[var(--color-accent-bg)]" : undefined}
            >
              {r.map((cell, i) => (
                <td
                  key={i}
                  className={`py-2 border-b border-[var(--color-border-custom)] num ${
                    i === 0 ? "font-semibold" : "text-muted"
                  } ${on ? "text-[var(--color-accent)]" : ""}`}
                >
                  {cell}
                </td>
              ))}
            </tr>
          );
        })}
      </tbody>
    </table>
  );
}

function Tips({ items }: { items: string[] }) {
  return (
    <ul className="mt-4 space-y-1.5">
      {items.map((t) => (
        <li key={t} className="flex gap-2 text-[12px] text-muted leading-relaxed">
          <span aria-hidden="true" className="text-foreground">
            &middot;
          </span>
          {t}
        </li>
      ))}
    </ul>
  );
}
