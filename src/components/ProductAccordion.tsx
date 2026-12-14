"use client";

import { useState } from "react";
import type { ReactNode } from "react";

export interface AccordionItem {
  title: string;
  /** Short line shown next to the title while the panel is closed. */
  hint?: string;
  body: ReactNode;
}

/**
 * Detail panels under the buy column. Hairline rules only — a card for each
 * would compete with the trust block and the delivery track above it.
 */
export function ProductAccordion({
  items,
  defaultOpen,
}: {
  items: AccordionItem[];
  defaultOpen?: number;
}) {
  const [open, setOpen] = useState<number | null>(defaultOpen ?? null);

  return (
    /* No rule across the top. The delivery card above already ends in a
       border of its own, so this one drew a second edge a few pixels under
       the first. The rules BETWEEN the rows stay: those separate three
       headings, which is work a line actually does. */
    <div>
      {items.map((item, i) => {
        const isOpen = open === i;
        return (
          <div key={item.title} className="border-b border-[var(--color-border-custom)]">
            <button
              type="button"
              onClick={() => setOpen(isOpen ? null : i)}
              aria-expanded={isOpen}
              className="w-full flex items-center gap-3 py-3.5 text-left group"
            >
              <span className="text-[13px] font-semibold flex-1">
                {item.title}
              </span>
              {item.hint && !isOpen && (
                <span className="text-[12px] text-muted truncate max-w-[45%]">
                  {item.hint}
                </span>
              )}
              <span
                aria-hidden="true"
                className={`flex-shrink-0 text-muted transition-transform duration-300 group-hover:text-foreground ${
                  isOpen ? "rotate-45" : ""
                }`}
              >
                <svg
                  width="13"
                  height="13"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2"
                  strokeLinecap="round"
                >
                  <path d="M12 5v14M5 12h14" />
                </svg>
              </span>
            </button>

            <div className="acc-panel" data-open={isOpen}>
              <div>
                <div className="pb-4 text-[13px] leading-relaxed text-[#3a3a3a]">
                  {item.body}
                </div>
              </div>
            </div>
          </div>
        );
      })}
    </div>
  );
}
