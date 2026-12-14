import type { ProductRating } from "@/lib/ratings";

/* Five stars as one path. Everything after the opening M is relative, so the
   same subpath repeats at a new origin — one <path> for the whole row, and no
   element ids to collide when a grid renders two dozen of these. */
const TAIL = "l3.09 6.26 6.91 1-5 4.87 1.18 6.88-6.18-3.25-6.18 3.25 1.18-6.88-5-4.87 6.91-1z";
const FIVE = [0, 24, 48, 72, 96].map((x) => `M${12 + x} 1.8${TAIL}`).join("");

/**
 * A rating line: five stars and the number of reviews.
 *
 * Five full stars, always — no half marks, no score printed. A partly-filled
 * star reads as a flaw at a glance on a grid of cards, and with no number
 * beside the stars there is nothing for a fraction to contradict.
 *
 * Bordeaux rather than ink. The design contract keeps bordeaux for sale,
 * urgency and the primary action, and a rating is none of those — but the
 * owner asked for coloured stars, and bordeaux is the brand's own colour, so
 * it borrows it here rather than introducing a sixth hue.
 */
export function Stars({
  count,
  size = 14,
  showCount = true,
  label = false,
  tone = "accent",
}: Partial<ProductRating> & {
  size?: number;
  showCount?: boolean;
  /** Spell out "reviews" after the number — for the product page, not cards. */
  label?: boolean;
  tone?: "accent" | "light";
}) {
  /* A single review card has stars but no count of its own; the rating line on
     a product has both. Rather than print "0 reviews" there, the number — and
     the part of the label that names it — drops out. */
  const withCount = showCount && typeof count === "number";
  const colour = tone === "light" ? "text-white" : "text-[var(--color-accent)]";
  const muted = tone === "light" ? "text-white/70" : "text-[var(--color-muted)]";

  return (
    <span
      className="inline-flex items-center gap-2"
      aria-label={
        withCount ? `5 van 5 sterren, ${count} reviews` : "5 van 5 sterren"
      }
    >
      <svg
        width={Math.round(size * 5.22)}
        height={size}
        viewBox="0 0 120 23"
        className={colour}
        fill="currentColor"
        aria-hidden="true"
      >
        <path d={FIVE} />
      </svg>
      {withCount && (
        <span
          className={`text-[12px] font-medium leading-none ${muted}`}
          style={{ letterSpacing: "0.01em" }}
        >
          {count}
          {label ? " reviews" : ""}
        </span>
      )}
    </span>
  );
}
