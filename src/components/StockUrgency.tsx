interface StockUrgencyProps {
  /** Units left in the chosen size, when WooCommerce reports a count. */
  stock: number | null;
  selectedSize: string | null;
  /** How many sizes are purchasable right now. */
  availableSizes: number;
}

/**
 * Every line here is read off real inventory. Before a size is chosen it can
 * only speak for the product; once one is chosen it speaks for that variation,
 * which is where the scarcity actually lives.
 */
export function StockUrgency({
  stock,
  selectedSize,
  availableSizes,
}: StockUrgencyProps) {
  if (availableSizes === 0) {
    return (
      <Line tone="muted" dot="muted">
        Tijdelijk uitverkocht — stuur ons een WhatsApp voor je maat.
      </Line>
    );
  }

  if (!selectedSize || stock === null) {
    return (
      <Line tone="success" dot="success">
        Op voorraad &middot; klaar voor verzending
      </Line>
    );
  }

  if (stock <= 1) {
    return (
      <Line tone="accent" dot="pulse">
        Laatste paar in maat{" "}
        <span className="num">{selectedSize}</span> — wees er snel bij.
      </Line>
    );
  }

  if (stock === 2) {
    return (
      <Line tone="accent" dot="accent">
        Nog <span className="num">2</span> in maat{" "}
        <span className="num">{selectedSize}</span> — twijfel niet te lang.
      </Line>
    );
  }

  if (stock <= 6) {
    return (
      <Line tone="accent" dot="accent">
        Bijna uitverkocht in maat{" "}
        <span className="num">{selectedSize}</span>
      </Line>
    );
  }

  return (
    <Line tone="success" dot="success">
      Maat <span className="num">{selectedSize}</span> op voorraad
      &middot; klaar voor verzending
    </Line>
  );
}

function Line({
  tone,
  dot,
  children,
}: {
  tone: "success" | "accent" | "muted";
  dot: "success" | "accent" | "pulse" | "muted";
  children: React.ReactNode;
}) {
  const color =
    tone === "success"
      ? "text-[var(--color-success)]"
      : tone === "accent"
        ? "text-[var(--color-accent)]"
        : "text-muted";

  const dotColor =
    dot === "success"
      ? "bg-[var(--color-success)]"
      : dot === "muted"
        ? "bg-[var(--color-muted-dark)]"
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
