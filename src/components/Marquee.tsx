import type { ReactNode } from "react";

interface MarqueeProps {
  children: ReactNode;
  /** seconds for one full loop */
  duration?: number;
  gap?: string;
  reverse?: boolean;
  /** disable the edge fade mask */
  plain?: boolean;
  className?: string;
}

/**
 * Seamless marquee: the track is duplicated and translated -50%,
 * so the loop has no visible seam.
 */
export function Marquee({
  children,
  duration = 40,
  gap = "3rem",
  reverse = false,
  plain = false,
  className = "",
}: MarqueeProps) {
  const style = {
    "--marquee-duration": `${duration}s`,
    "--marquee-gap": gap,
  } as React.CSSProperties;

  return (
    <div
      className={`marquee ${reverse ? "marquee--reverse" : ""} ${
        plain ? "marquee-plain" : ""
      } ${className}`}
      style={style}
    >
      <div className="marquee__track" aria-hidden={false}>
        {children}
      </div>
      <div className="marquee__track" aria-hidden="true">
        {children}
      </div>
    </div>
  );
}
