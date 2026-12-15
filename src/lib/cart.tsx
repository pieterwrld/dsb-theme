"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
} from "react";

/**
 * The cart.
 *
 * This demo talks to WooCommerce's Store API read-only: the catalogue is
 * live, but the cart endpoints need a session cookie and a nonce from the
 * WordPress origin, which a page served from Vercel cannot get. So the cart
 * lives in the browser. Everything in it — the products, the sizes, the
 * prices, the stock ceiling on the quantity stepper — is real data from the
 * API; only the basket itself is local, and "Afrekenen" hands off to the
 * shop's own checkout. When this becomes a WordPress theme the same
 * component talks to /cart/add-item and nothing above it changes.
 */

export interface CartLine {
  /** product id and size together: the same shoe in 42 and 43 are two lines. */
  key: string;
  productId: number;
  slug: string;
  name: string;
  brand: string;
  image: string | null;
  size: string | null;
  priceMinor: number;
  originalMinor: number | null;
  minorUnit: number;
  currencySymbol: string;
  qty: number;
  /** What the API says is on the shelf for this size. */
  maxQty: number;
  /** Ordered in for this customer rather than held in stock. */
  preorder?: boolean;
  /** The pre-order window in working days, as the shop set it. */
  leadTime?: { min: number; max: number } | null;
}

export interface CartSuggestion {
  slug: string;
  name: string;
  brand: string;
  image: string | null;
  price: string;
  original: string | null;
}

interface CartValue {
  lines: CartLine[];
  count: number;
  subtotalMinor: number;
  savedMinor: number;
  minorUnit: number;
  currencySymbol: string;
  isOpen: boolean;
  ready: boolean;
  suggestions: CartSuggestion[];
  add: (line: Omit<CartLine, "key" | "qty"> & { qty?: number }) => void;
  setQty: (key: string, qty: number) => void;
  remove: (key: string) => void;
  setOpen: (open: boolean) => void;
}

const Ctx = createContext<CartValue | null>(null);
/* v2: pre-order lines now carry the shop's own lead time. Baskets saved by
   the previous version priced every sold-out size as a pre-order, which the
   shop no longer allows, so they are not carried over. */
const STORAGE = "dsb-cart-v2";

export function formatMoney(minor: number, minorUnit: number): string {
  return (minor / Math.pow(10, minorUnit)).toLocaleString("nl-NL", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

export function CartProvider({
  children,
  suggestions = [],
}: {
  children: React.ReactNode;
  suggestions?: CartSuggestion[];
}) {
  const [lines, setLines] = useState<CartLine[]>([]);
  const [isOpen, setOpen] = useState(false);
  /* The server renders an empty cart; reading storage during the first
     render would not match it. Load after mount instead. */
  const [ready, setReady] = useState(false);

  useEffect(() => {
    /* Hydrating persisted client-only state is the one case this rule has
       to yield on: the server has no localStorage, so reading it in a
       useState initialiser would make the first client render disagree with
       the HTML. Setting it once after mount is the correct order. */
    // eslint-disable-next-line react-hooks/set-state-in-effect
    setLines(() => {
      try {
        const raw = localStorage.getItem(STORAGE);
        const parsed: unknown = raw ? JSON.parse(raw) : null;
        return Array.isArray(parsed) ? (parsed as CartLine[]) : [];
      } catch {
        return []; /* corrupt or unavailable storage */
      }
    });
    setReady(true);
  }, []);

  useEffect(() => {
    if (!ready) return;
    try {
      localStorage.setItem(STORAGE, JSON.stringify(lines));
    } catch {
      /* private mode, quota: the cart still works for this visit */
    }
  }, [lines, ready]);

  const add = useCallback<CartValue["add"]>((line) => {
    const key = `${line.productId}:${line.size ?? "-"}`;
    setLines((prev) => {
      const at = prev.findIndex((l) => l.key === key);
      const want = line.qty ?? 1;
      if (at === -1) {
        return [
          ...prev,
          { ...line, key, qty: Math.min(want, Math.max(1, line.maxQty)) },
        ];
      }
      const next = [...prev];
      next[at] = {
        ...next[at],
        qty: Math.min(next[at].qty + want, Math.max(1, line.maxQty)),
      };
      return next;
    });
    setOpen(true);
  }, []);

  const setQty = useCallback<CartValue["setQty"]>((key, qty) => {
    setLines((prev) =>
      qty <= 0
        ? prev.filter((l) => l.key !== key)
        : prev.map((l) =>
            l.key === key
              ? { ...l, qty: Math.min(qty, Math.max(1, l.maxQty)) }
              : l
          )
    );
  }, []);

  const remove = useCallback<CartValue["remove"]>((key) => {
    setLines((prev) => prev.filter((l) => l.key !== key));
  }, []);

  const value = useMemo<CartValue>(() => {
    const count = lines.reduce((n, l) => n + l.qty, 0);
    const subtotalMinor = lines.reduce((n, l) => n + l.priceMinor * l.qty, 0);
    const savedMinor = lines.reduce(
      (n, l) =>
        n + (l.originalMinor ? (l.originalMinor - l.priceMinor) * l.qty : 0),
      0
    );
    return {
      lines,
      count,
      subtotalMinor,
      savedMinor,
      minorUnit: lines[0]?.minorUnit ?? 2,
      currencySymbol: lines[0]?.currencySymbol ?? "€",
      isOpen,
      ready,
      suggestions,
      add,
      setQty,
      remove,
      setOpen,
    };
  }, [lines, isOpen, ready, suggestions, add, setQty, remove]);

  return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}

export function useCart(): CartValue {
  const v = useContext(Ctx);
  if (!v) throw new Error("useCart must be used inside <CartProvider>");
  return v;
}
