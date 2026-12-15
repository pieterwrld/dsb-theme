"use client";

import { useEffect, useState } from "react";
import { useStoreConfig } from "@/lib/config-context";
import { RichText } from "./RichText";

/**
 * One FAQ for the whole site. The homepage and every product page render this
 * same component; the questions live in the store settings (DSB Store Manager
 * → Homepage → FAQ), so an answer is written once and cannot drift.
 *
 * Each item carries a stable `id`: the footer links to /#faq-<id>, and the
 * matching question opens itself on arrival.
 */
export function Faq() {
  const cfg = useStoreConfig();
  const ITEMS = cfg.faq.items;
  const [open, setOpen] = useState<number | null>(0);

  /* A link from the footer lands on #faq-<id>; open that answer rather than
     leaving the visitor staring at a closed row. */
  useEffect(() => {
    const sync = () => {
      const id = window.location.hash.replace(/^#faq-/, "");
      if (!id || id.startsWith("#")) return;
      const i = ITEMS.findIndex((item) => item.id === id);
      if (i === -1) return;
      setOpen(i);
      requestAnimationFrame(() =>
        document
          .getElementById(`faq-${id}`)
          ?.scrollIntoView({ block: "center", behavior: "smooth" })
      );
    };
    sync();
    window.addEventListener("hashchange", sync);
    return () => window.removeEventListener("hashchange", sync);
  }, [ITEMS]);

  if (ITEMS.length === 0) return null;
  const title = cfg.faq.title.replace(/\.$/, "");
  const [first, ...rest] = title.split(" ");

  return (
    <section id="faq" className="scroll-mt-24 bg-white py-20 md:py-28">
      <div className="shell">
        <div className="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">
          <div className="reveal-quiet">
            <h2 className="display display-lg text-[#0a0a0a]">
              {first}
              {rest.length > 0 && (
                <>
                  {" "}
                  <span className="tone-em">
                    <br className="hidden lg:block" />
                    {rest.join(" ")}
                  </span>
                </>
              )}
            </h2>
            {cfg.faq.text && (
              <p className="mt-5 max-w-xs text-[14.5px] leading-relaxed text-[var(--color-muted)]">
                {cfg.faq.text}
              </p>
            )}

            <a href={cfg.pages.contact} className="btn btn--flat btn-outline-dark mt-8">
              Neem contact op
            </a>
          </div>

          <div
            className="reveal-quiet space-y-2.5"
            style={{ "--reveal-delay": "120ms" } as React.CSSProperties}
          >
            {ITEMS.map((item, i) => {
              const isOpen = open === i;
              return (
                <div
                  key={item.id}
                  id={`faq-${item.id}`}
                  className={`overflow-hidden rounded-[14px] border transition-colors duration-400 ${
                    isOpen
                      ? "border-[var(--color-accent)]/35 bg-[var(--color-accent-bg)]"
                      : "border-[var(--color-border-custom)] bg-white hover:border-[#0a0a0a]/20"
                  }`}
                  style={{ scrollMarginTop: "6rem" }}
                >
                  <button
                    onClick={() => setOpen(isOpen ? null : i)}
                    aria-expanded={isOpen}
                    className="flex w-full items-center gap-4 px-5 py-4 text-left md:px-6"
                  >
                    <span className="font-mono text-[11px] font-bold text-[var(--color-muted)]">
                      {String(i + 1).padStart(2, "0")}
                    </span>
                    <span
                      className={`flex-1 text-[13.5px] font-semibold leading-snug transition-colors md:text-[14.5px] ${
                        isOpen ? "text-[var(--color-accent)]" : "text-[#0a0a0a]"
                      }`}
                    >
                      {item.q}
                    </span>
                    <span
                      className={`grid h-7 w-7 shrink-0 place-items-center rounded-full transition-all duration-400 ${
                        isOpen
                          ? "rotate-45 bg-[var(--color-accent)] text-white"
                          : "border border-[var(--color-border-custom)] text-[#0a0a0a]"
                      }`}
                    >
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                        <path d="M12 5v14M5 12h14" strokeLinecap="round" />
                      </svg>
                    </span>
                  </button>

                  <div className="acc-panel" data-open={isOpen}>
                    <div>
                      <div className="px-5 pb-5 pl-[3.1rem] text-[13px] leading-relaxed text-[#3a3a3a] md:px-6 md:pl-[3.6rem]">
                        <p>
                          <RichText
                            text={item.a}
                            cfg={cfg}
                            linkClassName="font-semibold text-[var(--color-accent)] underline underline-offset-2"
                          />
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </div>
    </section>
  );
}
