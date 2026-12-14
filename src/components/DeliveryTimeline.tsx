const MONTHS_NL = [
  "jan",
  "feb",
  "mrt",
  "apr",
  "mei",
  "jun",
  "jul",
  "aug",
  "sep",
  "okt",
  "nov",
  "dec",
];

function addBusinessDays(date: Date, days: number): Date {
  const result = new Date(date);
  let added = 0;
  while (added < days) {
    result.setDate(result.getDate() + 1);
    const dow = result.getDay();
    if (dow !== 0 && dow !== 6) added++;
  }
  return result;
}

function nextBusinessDay(date: Date): Date {
  const result = new Date(date);
  result.setDate(result.getDate() + 1);
  while (result.getDay() === 0 || result.getDay() === 6) {
    result.setDate(result.getDate() + 1);
  }
  return result;
}

function formatDateNL(date: Date): string {
  return `${date.getDate()} ${MONTHS_NL[date.getMonth()]}`;
}

/**
 * Real dates beat "een paar werkdagen": the customer can picture the parcel
 * arriving. Weekends are skipped and the 17:30 cutoff decides whether today
 * still counts as a shipping day.
 *
 * Delivery is 1–2 business days after dispatch — one shipping speed, no
 * express tier. Nothing here is padded: the dates are what the shop promises.
 */
export function DeliveryTimeline() {
  const now = new Date();
  const dow = now.getDay();
  const isWeekday = dow >= 1 && dow <= 5;
  const beforeCutoff =
    isWeekday && (now.getHours() < 17 || (now.getHours() === 17 && now.getMinutes() < 30));

  const shipDate = beforeCutoff ? now : nextBusinessDay(now);
  const deliveryMin = addBusinessDays(shipDate, 1);
  const deliveryMax = addBusinessDays(shipDate, 2);

  const steps = [
    {
      label: "Besteld",
      date: "Vandaag",
      state: "done" as const,
    },
    {
      label: "Verzonden",
      date: beforeCutoff ? "Vandaag nog" : formatDateNL(shipDate),
      state: "active" as const,
    },
    {
      label: "Bezorgd",
      // Same month: "18–23 dec" rather than "18 dec – 23 dec", which wraps on
      // a phone and pushes the two neighbouring columns out of line.
      date:
        deliveryMin.getMonth() === deliveryMax.getMonth()
          ? `${deliveryMin.getDate()}–${formatDateNL(deliveryMax)}`
          : `${formatDateNL(deliveryMin)} – ${formatDateNL(deliveryMax)}`,
      state: "todo" as const,
    },
  ];

  return (
    <div className="border border-[var(--color-border-custom)] rounded-[4px]">
      <div className="flex items-baseline justify-between gap-3 px-4 pt-3.5">
        <p className="eyebrow text-foreground">Bezorging</p>
        <p className="text-[12px] text-muted">
          {beforeCutoff ? (
            <>
              Nog{" "}
              <span className="num text-foreground">
                voor 17:30
              </span>{" "}
              besteld
            </>
          ) : (
            "Verzonden op de eerstvolgende werkdag"
          )}
        </p>
      </div>

      <div className="px-4 pt-4 pb-1">
        <div className="relative">
          {/* Track sits behind the nodes; the filled part stops at step 2. */}
          <div
            aria-hidden="true"
            className="absolute top-[7px] left-[12%] right-[12%] h-px bg-[var(--color-surface-2)]"
          />
          <div
            aria-hidden="true"
            className="absolute top-[7px] left-[12%] h-px bg-foreground"
            style={{ width: "38%" }}
          />

          <ol className="relative grid grid-cols-3">
            {steps.map((s) => (
              <li key={s.label} className="flex flex-col items-center text-center">
                <span
                  className={[
                    "w-[15px] h-[15px] rounded-full flex items-center justify-center",
                    s.state === "done"
                      ? "bg-foreground text-background"
                      : s.state === "active"
                        ? "bg-[var(--color-accent)] text-white"
                        : "bg-background border border-[var(--color-surface-2)]",
                  ].join(" ")}
                >
                  {s.state === "done" && (
                    <svg
                      width="8"
                      height="8"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      strokeWidth="4"
                      strokeLinecap="round"
                      strokeLinejoin="round"
                    >
                      <polyline points="20 6 9 17 4 12" />
                    </svg>
                  )}
                  {s.state === "active" && (
                    <span className="w-[5px] h-[5px] rounded-full bg-white" />
                  )}
                </span>
                <span className="mt-2 text-[12px] font-semibold leading-tight">
                  {s.label}
                </span>
                <span className="label-mono text-[11px] text-muted mt-0.5 leading-tight">
                  {s.date}
                </span>
              </li>
            ))}
          </ol>
        </div>
      </div>

      <p className="px-4 pb-3.5 pt-2 text-[12px] text-muted leading-relaxed">
        Gratis verzending op &aacute;lle orders. Voor 17:30 besteld op een
        werkdag gaat je pakket dezelfde dag de deur uit en ligt het binnen{" "}
        <span className="num text-foreground">1&ndash;2 werkdagen</span> bij je
        op de mat.
      </p>
    </div>
  );
}
