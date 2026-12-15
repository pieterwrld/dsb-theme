"use client";

import { usePathname } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { useStoreConfig } from "@/lib/config-context";
import { whatsappUrl, type ClientConfig } from "@/lib/config";

/**
 * The WhatsApp button, bottom right.
 *
 * Two things make it worth more than a bare `wa.me` link.
 *
 * It knows what you are looking at. On a product page the pathname carries the
 * slug, so a question about sizing arrives already naming the shoe — the
 * person on the other end does not have to ask "which one?" first. No prop
 * drilling for that: the widget mounts once in the layout, and `usePathname`
 * is the only thing it needs.
 *
 * And it lifts out of the way of the sticky add-to-cart bar. That bar
 * publishes its height to `--sticky-bar-h` while it is on screen, so the
 * button rides up when the bar appears and settles back when it goes. A fixed
 * offset would either overlap the bar or float too high everywhere else.
 *
 * What it does not say: how fast anyone answers. Nobody measured that, so the
 * panel promises nothing about it.
 */

interface Topic {
  label: string;
  /** Receives the product's name when we are on a product page. */
  message: (product: string | null) => string;
  icon: "ruler" | "box" | "truck" | "chat";
}

function topics(cfg: ClientConfig): Topic[] {
  return [
  {
    label: "Welke maat moet ik hebben?",
    icon: "ruler",
    message: (p) =>
      p
        ? `Hoi! Ik twijfel over mijn maat voor de ${p}. Kunnen jullie me helpen kiezen?`
        : "Hoi! Ik twijfel over mijn maat. Kunnen jullie me helpen kiezen?",
  },
  {
    label: "Is dit op voorraad?",
    icon: "box",
    message: (p) =>
      p
        ? `Hoi! Is de ${p} op voorraad in mijn maat?`
        : "Hoi! Ik wil graag weten of een model op voorraad is.",
  },
  {
    label: "Wanneer is het bezorgd?",
    icon: "truck",
    message: () =>
      `Hoi! Wanneer kan ik mijn bestelling verwachten als ik vandaag voor ${cfg.commerce.cutoff} bestel?`,
  },
  {
    label: "Ruilen of retourneren",
    icon: "chat",
    message: () =>
      `Hoi! Ik wil graag iets ruilen of retourneren binnen de ${cfg.commerce.return_days} dagen bedenktijd.`,
  },
  ];
}

/** `loro-piana-weekend-walk-evo-grey` → `Loro Piana Weekend Walk Evo Grey`. */
function nameFromSlug(slug: string): string {
  return slug
    .split("-")
    .filter(Boolean)
    .map((w) => (w.length <= 2 ? w : w[0].toUpperCase() + w.slice(1)))
    .join(" ");
}

export function WhatsAppWidget() {
  const cfg = useStoreConfig();
  const TOPICS = topics(cfg);
  const panelRef = useRef<HTMLDivElement>(null);
  const buttonRef = useRef<HTMLButtonElement>(null);
  const pathname = usePathname();

  /* The state is the page the panel was opened ON, not a boolean. A route
     change then closes it during render, for free — the panel's questions
     are about the page you were looking at, so leaving should not leave them
     behind. Doing the same with an effect that calls setState works, but
     costs a second render on every navigation for a thing the render can
     already see. */
  const [openFor, setOpenFor] = useState<string | null>(null);
  const open = openFor !== null && openFor === pathname;
  const setOpen = (v: boolean) => setOpenFor(v ? pathname : null);

  const product = pathname?.startsWith("/product/")
    ? nameFromSlug(pathname.slice("/product/".length))
    : null;

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") {
        setOpenFor(null);
        buttonRef.current?.focus();
      }
    };
    const onDown = (e: MouseEvent) => {
      const t = e.target as Node;
      if (
        !panelRef.current?.contains(t) &&
        !buttonRef.current?.contains(t)
      ) {
        setOpenFor(null);
      }
    };
    document.addEventListener("keydown", onKey);
    document.addEventListener("mousedown", onDown);
    return () => {
      document.removeEventListener("keydown", onKey);
      document.removeEventListener("mousedown", onDown);
    };
  }, [open]);

  const href = (t: Topic) => whatsappUrl(cfg.contact, t.message(product));

  return (
    <div className="wa-root">
      <div
        ref={panelRef}
        role="dialog"
        aria-label="Vraag stellen via WhatsApp"
        aria-hidden={!open}
        className={`wa-panel ${open ? "is-open" : ""}`}
      >
        <div className="flex items-start gap-3 bg-[var(--color-wa-deep)] px-4 py-3.5">
          <span className="grid h-9 w-9 flex-shrink-0 place-items-center rounded-full bg-white/15 text-white">
            <WaGlyph size={19} />
          </span>
          <div className="min-w-0 flex-1 pt-0.5">
            <p className="text-[13px] font-bold leading-none text-white">
              DripStoreBro
            </p>
            <p className="mt-1.5 text-[11.5px] leading-snug text-white/75">
              Stel je vraag, we helpen je graag verder.
            </p>
          </div>
          <button
            type="button"
            onClick={() => setOpen(false)}
            aria-label="Sluiten"
            className="-mr-1 -mt-1 grid h-7 w-7 flex-shrink-0 place-items-center rounded-full text-white/60 transition-colors hover:bg-white/10 hover:text-white"
          >
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" aria-hidden>
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
          </button>
        </div>

        <div className="px-3.5 pb-3.5 pt-3">
          {product && (
            <p className="mb-2.5 truncate rounded-[4px] bg-[var(--color-bg-off)] px-2.5 py-1.5 text-[11px] text-[var(--color-muted)]">
              Over: <span className="font-semibold text-foreground">{product}</span>
            </p>
          )}

          <ul className="flex flex-col gap-1.5">
            {TOPICS.map((t) => (
              <li key={t.label}>
                <a
                  href={href(t)}
                  target="_blank"
                  rel="noopener noreferrer"
                  onClick={() => setOpen(false)}
                  tabIndex={open ? 0 : -1}
                  className="group flex items-center gap-2.5 rounded-[6px] border border-[var(--color-border-custom)] px-3 py-2.5 text-left text-[12.5px] font-medium leading-snug transition-colors hover:border-[var(--color-wa)] hover:bg-[var(--color-wa)]/[0.07]"
                >
                  <span className="grid h-7 w-7 flex-shrink-0 place-items-center rounded-full bg-[var(--color-bg-off)] text-[var(--color-wa-deep)] transition-colors group-hover:bg-[var(--color-wa)]/15">
                    <TopicIcon kind={t.icon} />
                  </span>
                  <span className="min-w-0 flex-1">{t.label}</span>
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" aria-hidden className="flex-shrink-0 text-[var(--color-muted-dark)] transition-transform duration-200 group-hover:translate-x-0.5">
                    <path d="M9 6l6 6-6 6" />
                  </svg>
                </a>
              </li>
            ))}
          </ul>

          <a
            href={whatsappUrl(cfg.contact, cfg.contact.whatsapp_message)}
            target="_blank"
            rel="noopener noreferrer"
            onClick={() => setOpen(false)}
            tabIndex={open ? 0 : -1}
            className="mt-2.5 flex h-11 items-center justify-center gap-2 rounded-[6px] bg-[var(--color-wa)] text-[12.5px] font-bold text-white transition-colors hover:bg-[var(--color-wa-deep)]"
          >
            <WaGlyph size={16} />
            Open WhatsApp
          </a>
        </div>
      </div>

      <button
        ref={buttonRef}
        type="button"
        onClick={() => setOpenFor(open ? null : pathname)}
        aria-expanded={open}
        aria-label={open ? "WhatsApp sluiten" : "Stel je vraag via WhatsApp"}
        className="wa-fab"
      >
        <span className={`wa-fab__icon ${open ? "is-open" : ""}`}>
          <WaGlyph size={27} />
        </span>
        <span className={`wa-fab__icon wa-fab__icon--close ${open ? "is-open" : ""}`}>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" aria-hidden>
            <path d="M6 6l12 12M18 6L6 18" />
          </svg>
        </span>
      </button>
    </div>
  );
}

function WaGlyph({ size }: { size: number }) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="currentColor" aria-hidden>
      <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.46 1.32 4.96L2 22l5.25-1.38a9.87 9.87 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm0 1.67c2.2 0 4.27.86 5.83 2.42a8.2 8.2 0 0 1 2.41 5.82c0 4.54-3.7 8.24-8.25 8.24a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.11.82.83-3.04-.2-.31a8.19 8.19 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24zm-3.2 3.9c-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2s.86 2.32.98 2.48c.12.16 1.69 2.58 4.1 3.62.57.25 1.02.4 1.37.5.58.19 1.1.16 1.52.1.46-.07 1.43-.59 1.63-1.15.2-.56.2-1.04.14-1.14-.06-.1-.22-.16-.46-.28-.24-.12-1.43-.7-1.65-.78-.22-.08-.38-.12-.54.12-.16.24-.62.78-.76.94-.14.16-.28.18-.52.06-.24-.12-1.02-.37-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.02-.37.1-.49.11-.11.25-.28.37-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.19-.46-.39-.4-.54-.41h-.46z" />
    </svg>
  );
}

function TopicIcon({ kind }: { kind: Topic["icon"] }) {
  const common = {
    width: 14,
    height: 14,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 1.8,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
    "aria-hidden": true,
  };
  if (kind === "ruler")
    return (
      <svg {...common}>
        <path d="M3.2 14.2 14.2 3.2l6.6 6.6-11 11z" />
        <path d="M7.4 10.2 9 11.8M10.2 7.4l1.6 1.6M13 4.6l1.6 1.6" />
      </svg>
    );
  if (kind === "box")
    return (
      <svg {...common}>
        <path d="M20.5 7.8 12 3.4 3.5 7.8v8.4L12 20.6l8.5-4.4z" />
        <path d="M3.5 7.8 12 12.2l8.5-4.4M12 12.2v8.4" />
      </svg>
    );
  if (kind === "truck")
    return (
      <svg {...common}>
        <path d="M3 7.5h10.5v9H3zM13.5 10.5h3.6l2.4 3v3h-6z" />
        <circle cx="6.8" cy="18" r="1.7" />
        <circle cx="16.4" cy="18" r="1.7" />
      </svg>
    );
  return (
    <svg {...common}>
      <path d="M20.5 11.6a7.6 7.6 0 0 1-8.2 7.6l-5 1.4 1.4-4.2a7.6 7.6 0 1 1 11.8-4.8z" />
    </svg>
  );
}
