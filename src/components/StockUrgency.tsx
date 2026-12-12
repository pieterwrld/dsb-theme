interface StockUrgencyProps {
  stock: number;
}

export function StockUrgency({ stock }: StockUrgencyProps) {
  if (stock <= 0) {
    return (
      <p className="text-sm font-medium text-muted">
        Uitverkocht
      </p>
    );
  }

  if (stock === 1) {
    return (
      <p className="text-sm font-medium text-urgency pulse-urgency flex items-center gap-2">
        <span className="w-2 h-2 rounded-full bg-urgency" />
        Laatste op voorraad — wees er snel bij!
      </p>
    );
  }

  if (stock === 2) {
    return (
      <p className="text-sm font-medium text-urgency flex items-center gap-2">
        <span className="w-2 h-2 rounded-full bg-urgency" />
        Nog {stock} op voorraad — twijfel niet!
      </p>
    );
  }

  if (stock <= 6) {
    return (
      <p className="text-sm font-medium text-[var(--accent)] flex items-center gap-2">
        <span className="w-2 h-2 rounded-full bg-[var(--accent)]" />
        Bijna uitverkocht
      </p>
    );
  }

  return (
    <p className="text-sm font-medium text-success flex items-center gap-2">
      <span className="w-2 h-2 rounded-full bg-success" />
      Op voorraad &middot; klaar voor verzending
    </p>
  );
}
