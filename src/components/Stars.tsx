import { formatRating, type ProductRating } from "@/lib/ratings";

/**
 * A rating line: five stars, the score, the number of reviews.
 *
 * Bordeaux rather than ink. The design contract keeps bordeaux for sale,
 * urgency and the primary action, and a rating is none of those — but the
 * owner asked for coloured stars, and bordeaux is the brand's own colour, so
 * it borrows it here rather than introducing a sixth hue. The marks are small
 * enough (10–12px) that a grid of them reads as texture, not as a second
 * accent competing with the buy button.
 */
export function Stars({
  rating,
  count,
  size = 11,
  showCount = true,
  tone = "accent",
}: ProductRating & {
  size?: number;
  showCount?: boolean;
  tone?: "accent" | "light";
}) {
  const colour =
    tone === "light" ? "text-white" : "text-[var(--color-accent)]";
  const muted = tone === "light" ? "text-white/50" : "text-[var(--color-muted)]";
  const full = Math.floor(rating);
  const half = rating - full >= 0.3 && full < 5;

  return (
    <span
      className="flex items-center gap-1.5"
      aria-label={`${formatRating(rating)} van 5 sterren, ${count} reviews`}
    >
      <span className={`flex gap-[1.5px] ${colour}`} aria-hidden="true">
        {Array.from({ length: 5 }).map((_, i) => (
          <Star key={i} size={size} fill={i < full ? 1 : i === full && half ? 0.5 : 0} />
        ))}
      </span>
      {showCount && (
        <span className={`num text-[10.5px] font-medium ${muted}`}>
          {count}
        </span>
      )}
    </span>
  );
}

function Star({ size, fill }: { size: number; fill: number }) {
  const d =
    "M12 2.2l2.95 5.98 6.6.96-4.78 4.65 1.13 6.57L12 17.26 6.1 20.36l1.13-6.57L2.45 9.14l6.6-.96L12 2.2z";
  if (fill === 1)
    return (
      <svg width={size} height={size} viewBox="0 0 24 24" fill="currentColor">
        <path d={d} />
      </svg>
    );
  if (fill === 0)
    return (
      <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" opacity="0.32">
        <path d={d} strokeLinejoin="round" />
      </svg>
    );
  /* Half: one gradient id per size is enough — they are identical shapes. */
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="none">
      <defs>
        <linearGradient id="half-star">
          <stop offset="50%" stopColor="currentColor" />
          <stop offset="50%" stopColor="currentColor" stopOpacity="0.22" />
        </linearGradient>
      </defs>
      <path d={d} fill="url(#half-star)" />
    </svg>
  );
}
