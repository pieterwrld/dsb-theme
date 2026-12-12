const usps = [
  "Veilig betalen met iDEAL",
  "Gratis verzending (4–7 werkdagen)",
  "Express: binnen 1–2 werkdagen",
  "30 dagen retour",
];

export function TrustBlock() {
  return (
    <div className="bg-accent-bg rounded-[var(--radius-md)] p-5 border border-[var(--accent)]/10">
      <h3 className="font-semibold text-sm mb-1">
        Bestel met een gerust hart
      </h3>
      <p className="text-xs text-muted mb-3">
        Je bestelling wordt zorgvuldig ingepakt en snel verzonden.
      </p>
      <ul className="space-y-2">
        {usps.map((usp) => (
          <li key={usp} className="flex items-center gap-2 text-sm">
            <svg
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="var(--success)"
              strokeWidth="2.5"
              className="flex-shrink-0"
            >
              <polyline points="20 6 9 17 4 12" />
            </svg>
            {usp}
          </li>
        ))}
      </ul>
    </div>
  );
}
