/* Five stars as one path. Everything after the opening M is relative, so the
   same subpath repeats at a new origin — one <path> for the whole row, and no
   element ids to collide when a grid renders two dozen of these. */
const TAIL = "l3.09 6.26 6.91 1-5 4.87 1.18 6.88-6.18-3.25-6.18 3.25 1.18-6.88-5-4.87 6.91-1z";
const FIVE = [0, 24, 48, 72, 96].map((x) => `M${12 + x} 1.8${TAIL}`).join("");

/**
 * A rating line: five stars filled to the real score, and the number of
 * reviews. Only ever rendered from real data (see src/lib/ratings.ts); a
 * single review card passes its own score and no count.
 *
 * Bordeaux rather than ink: the owner asked for coloured stars, and bordeaux
 * is the brand's own colour, so it borrows it here rather than introducing a
 * sixth hue.
 */
export function Stars({
  rating = 5,
  count,
  size = 14,
  showCount = true,
  label = false,
  tone = "accent",
}: {
  rating?: number;
  count?: number;
  size?: number;
  showCount?: boolean;
  /** Spell out "reviews" after the number — for the product page, not cards. */
  label?: boolean;
  tone?: "accent" | "light";
}) {
  const score = Math.min(5, Math.max(0, rating));
  const withCount = showCount && typeof count === "number" && count > 0;
  const colour = tone === "light" ? "text-white" : "text-[var(--color-accent)]";
  const muted = tone === "light" ? "text-white/70" : "text-[var(--color-muted)]";
  const width = Math.round(size * 5.22);
  const spoken = score.toLocaleString("nl-NL", { maximumFractionDigits: 1 });

  return (
    <span
      className="inline-flex items-center gap-2"
      role="img"
      aria-label={withCount ? `${spoken} van 5 sterren, ${count} reviews` : `${spoken} van 5 sterren`}
    >
      <span className="relative inline-block" style={{ width, height: size }} aria-hidden="true">
        <svg width={width} height={size} viewBox="0 0 120 23" className={`${colour} opacity-25`} fill="currentColor">
          <path d={FIVE} />
        </svg>
        <span className="absolute inset-y-0 left-0 overflow-hidden" style={{ width: `${(score / 5) * 100}%` }}>
          <svg width={width} height={size} viewBox="0 0 120 23" className={colour} fill="currentColor">
            <path d={FIVE} />
          </svg>
        </span>
      </span>
      {withCount && (
        <span className={`text-[12px] font-medium leading-none ${muted}`} style={{ letterSpacing: "0.01em" }}>
          {count}
          {label ? (count === 1 ? " review" : " reviews") : ""}
        </span>
      )}
    </span>
  );
}
