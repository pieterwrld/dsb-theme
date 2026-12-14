import { CARRIER, PAYMENT_METHODS } from "@/lib/commerce";

/**
 * Brand marks: the payment methods this shop takes and the carrier it ships
 * with.
 *
 * These are the real files, fetched from Wikimedia Commons, not drawings —
 * a hand-made lookalike of a payment mark is a counterfeit of someone's
 * trademark, and a wrong one is worse than none. They are served as plain
 * <img>, so none of their markup reaches the JS bundle and two of them on a
 * page cannot collide over a gradient id.
 *
 * A method with no file falls back to its name set in the same pill, at the
 * same height, so the row still reads as one set rather than as a gap.
 */
/* Heights are tuned for optical weight, not set equal: iDEAL is a tall
   compact glyph, Wero a wide wordmark, so matching their heights would make
   Wero tower over it. Widths follow each file's own aspect ratio. */
const FILES: Partial<
  Record<(typeof PAYMENT_METHODS)[number], { src: string; w: number; h: number }>
> = {
  iDEAL: { src: "/brand/ideal.svg", w: 22, h: 19 },
  Wero: { src: "/brand/wero.svg", w: 52, h: 12 },
};

export function PaymentMarks({ className = "" }: { className?: string }) {
  return (
    <ul className={`flex flex-wrap items-center gap-1.5 ${className}`}>
      {PAYMENT_METHODS.map((m) => {
        const file = FILES[m];
        return (
          <li
            key={m}
            className="flex h-[30px] min-w-[46px] items-center justify-center rounded-[4px] border border-[var(--color-border-custom)] bg-white px-2"
          >
            {file ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={file.src}
                alt={m}
                width={file.w}
                height={file.h}
                loading="lazy"
                decoding="async"
                style={{ height: file.h, width: file.w }}
              />
            ) : (
              <span className="text-[10.5px] font-bold tracking-[0.02em] text-foreground">
                {m}
              </span>
            )}
          </li>
        );
      })}
    </ul>
  );
}

export function CarrierMark({
  className = "",
  height = 18,
}: {
  className?: string;
  height?: number;
}) {
  return (
    // eslint-disable-next-line @next/next/no-img-element
    <img
      src="/brand/postnl.svg"
      alt={CARRIER}
      width={height}
      height={height}
      loading="lazy"
      decoding="async"
      className={className}
      style={{ height, width: "auto" }}
    />
  );
}
