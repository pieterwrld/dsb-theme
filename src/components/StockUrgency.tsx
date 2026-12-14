interface StockUrgencyProps {
  /** Units left in the chosen size, when WooCommerce reports a count. */
  stock: number | null;
  selectedSize: string | null;
  /** How many sizes are purchasable right now. */
  availableSizes: number;
  /** The chosen size has to be ordered in. */
  preorder?: boolean;
}

/**
 * Every line here is read off real inventory. Before a size is chosen it can
 * only speak for the product; once one is chosen it speaks for that variation,
 * which is where the scarcity actually lives. No invented counts, no timers,
 * no "x mensen bekijken dit" — if WooCommerce does not know it, it is not said.
 */
export function StockUrgency({
  stock,
  selectedSize,
  availableSizes,
  preorder = false,
}: StockUrgencyProps) {
  /* A pre-order size has no stock line, because it has no stock. The panel
     under the size grid has just said what happens instead, in full; saying
     it again one line down is the kind of repetition that reads as filler. */
  if (preorder) return null;

  if (availableSizes === 0) {
    return (
      <Line tone="muted" dot="muted">
        Momenteel uitverkocht
      </Line>
    );
  }

  if (!selectedSize || stock === null) {
    return (
      <Line tone="success" dot="success">
        Op voorraad, direct leverbaar
      </Line>
    );
  }

  /* Two pairs or fewer is worth saying out loud, because it is true and it
     decides whether someone comes back tomorrow or not. The old copy pushed
     ("wees er snel bij", "twijfel niet te lang") and pulsed; the count on its
     own is the honest version of the same signal. */
  if (stock <= 2) {
    return (
      <Line tone="accent" dot="accent">
        Maat <span className="num">{selectedSize}</span>: nog{" "}
        <span className="num">{stock}</span> op voorraad
      </Line>
    );
  }

  return (
    <Line tone="success" dot="success">
      Maat <span className="num">{selectedSize}</span> op voorraad, direct
      leverbaar
    </Line>
  );
}

function Line({
  tone,
  dot,
  children,
}: {
  tone: "success" | "accent" | "muted" | "preorder";
  dot: "success" | "accent" | "pulse" | "muted" | "preorder";
  children: React.ReactNode;
}) {
  const color =
    tone === "success"
      ? "text-[var(--color-success)]"
      : tone === "accent"
        ? "text-[var(--color-accent)]"
        : tone === "preorder"
          ? "text-[var(--color-preorder)]"
          : "text-muted";

  const dotColor =
    dot === "success"
      ? "bg-[var(--color-success)]"
      : dot === "muted"
        ? "bg-[var(--color-muted-dark)]"
        : dot === "preorder"
          ? "bg-[var(--color-preorder)]"
          : "bg-[var(--color-accent)]";

  return (
    <p className={`flex items-center gap-2 text-[13px] font-medium ${color}`}>
      <span
        className={`w-[7px] h-[7px] rounded-full flex-shrink-0 ${dotColor} ${
          dot === "pulse" ? "pulse-dot" : ""
        }`}
      />
      <span>{children}</span>
    </p>
  );
}
