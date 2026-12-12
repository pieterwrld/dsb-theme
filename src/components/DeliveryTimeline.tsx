"use client";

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

function formatDateNL(date: Date): string {
  return `${date.getDate()} ${MONTHS_NL[date.getMonth()]}`;
}

export function DeliveryTimeline() {
  const now = new Date();
  const hours = now.getHours();
  const minutes = now.getMinutes();
  const dow = now.getDay();
  const isWeekday = dow >= 1 && dow <= 5;
  const beforeCutoff =
    isWeekday && (hours < 17 || (hours === 17 && minutes < 30));

  const shipDate = beforeCutoff ? now : nextBusinessDay(now);
  const deliveryMin = addBusinessDays(shipDate, 4);
  const deliveryMax = addBusinessDays(shipDate, 7);

  const steps = [
    {
      label: "Besteld",
      date: "Vandaag",
      status: "done" as const,
    },
    {
      label: "Verzonden",
      date: formatDateNL(shipDate),
      status: "current" as const,
    },
    {
      label: "Bezorgd",
      date: `${formatDateNL(deliveryMin)} – ${formatDateNL(deliveryMax)}`,
      status: "pending" as const,
    },
  ];

  return (
    <div className="py-4">
      <div className="flex items-center justify-between relative">
        <div className="absolute top-3 left-6 right-6 h-0.5 bg-border-custom" />
        <div
          className="absolute top-3 left-6 h-0.5 bg-success"
          style={{ width: "33%" }}
        />

        {steps.map((step) => (
          <div key={step.label} className="relative z-10 flex flex-col items-center text-center w-1/3">
            <div
              className={`w-6 h-6 rounded-full flex items-center justify-center text-white text-xs ${
                step.status === "done"
                  ? "bg-success"
                  : step.status === "current"
                    ? "bg-accent"
                    : "bg-surface-2 border-2 border-border-custom"
              }`}
            >
              {step.status === "done" && (
                <svg
                  width="12"
                  height="12"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="3"
                >
                  <polyline points="20 6 9 17 4 12" />
                </svg>
              )}
              {step.status === "current" && (
                <svg
                  width="12"
                  height="12"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="3"
                >
                  <path d="M5 12h14" />
                  <path d="M12 5l7 7-7 7" />
                </svg>
              )}
            </div>
            <p className="mt-2 text-xs font-semibold">{step.label}</p>
            <p className="text-[11px] text-muted">{step.date}</p>
          </div>
        ))}
      </div>

      <p className="mt-6 text-xs text-muted leading-relaxed">
        Gratis standaardbezorging in 4–7 werkdagen. Haast? Kies bij het
        afrekenen Express (&euro;9,99) en heb je bestelling binnen 1–2
        werkdagen.
      </p>
    </div>
  );
}
