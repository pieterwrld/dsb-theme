import Link from "next/link";
import { Children, isValidElement, type ReactNode } from "react";

/* Split a heading's children on <br /> so each visual line gets its own
   overflow mask and slides up independently, staggered. */
function toMaskedLines(title: ReactNode) {
  const lines: ReactNode[][] = [[]];
  Children.forEach(title, (child) => {
    if (isValidElement(child) && child.type === "br") lines.push([]);
    else lines[lines.length - 1].push(child);
  });

  return lines
    .filter((line) => line.length > 0)
    .map((line, i) => (
      <span
        key={i}
        className="line"
        style={{ "--ld": `${i * 110}ms` } as React.CSSProperties}
      >
        <span>{line}</span>
      </span>
    ));
}

interface SectionHeadProps {
  eyebrow?: string;
  title: ReactNode;
  intro?: string;
  link?: { label: string; href: string };
  dark?: boolean;
  align?: "left" | "center";
  className?: string;
}

export function SectionHead({
  eyebrow,
  title,
  intro,
  link,
  dark = false,
  align = "left",
  className = "",
}: SectionHeadProps) {
  const centered = align === "center";

  return (
    <div
      className={`flex flex-col gap-5 md:flex-row md:items-end md:justify-between ${
        centered ? "md:flex-col md:items-center" : ""
      } ${className}`}
    >
      <div className={`reveal reveal--lines ${centered ? "text-center" : ""}`}>
        {eyebrow && (
          <p
            className={`eyebrow eyebrow-rule mb-4 ${
              dark ? "text-[var(--color-accent-bright)]" : "text-[var(--color-accent)]"
            }`}
          >
            {eyebrow}
          </p>
        )}
        <h2
          className={`display display-lg ${dark ? "text-white" : "text-[#0a0a0a]"}`}
        >
          {toMaskedLines(title)}
        </h2>
        {intro && (
          <p
            className={`mt-4 max-w-lg text-[14.5px] leading-relaxed ${
              centered ? "mx-auto" : ""
            } ${dark ? "text-white/50" : "text-[var(--color-muted)]"}`}
          >
            {intro}
          </p>
        )}
      </div>

      {link && (
        <Link
          href={link.href}
          className={`reveal link-draw shrink-0 text-[12px] font-semibold uppercase tracking-[0.14em] ${
            dark
              ? "text-white hover:text-[var(--color-accent-bright)]"
              : "text-[#0a0a0a] hover:text-[var(--color-accent)]"
          }`}
          style={{ "--reveal-delay": "120ms" } as React.CSSProperties}
        >
          {link.label} →
        </Link>
      )}
    </div>
  );
}
