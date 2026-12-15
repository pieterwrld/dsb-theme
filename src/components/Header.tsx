"use client";

import Logo from "./Logo";
import { useCart } from "@/lib/cart";
import { useEffect, useState } from "react";
import Link from "next/link";
import { Photo } from "./Photo";
import { fill } from "@/lib/config";
import { useStoreConfig } from "@/lib/config-context";
import type { BrandModel, NavItemModel, NavModel } from "@/lib/nav-data";

const GENDER_KEY = "dsb-gender";

/**
 * Heren | Dames. Remembered for the visit (sessionStorage, not a cookie and
 * not forever), and a collection URL that carries ?g= wins, so a shared link
 * opens the department it was shared from.
 */
function useGender(nav: NavModel): [string, (g: string) => void] {
  const [gender, setGender] = useState(nav.defaultGender);
  useEffect(() => {
    if (!nav.genderSwitch) return;
    const fromUrl = new URLSearchParams(window.location.search).get("g");
    const stored = window.sessionStorage.getItem(GENDER_KEY);
    const pick = [fromUrl, stored].find((g) => g && nav.menus[g]);
    if (pick) setGender(pick);
  }, [nav]);
  const choose = (g: string) => {
    if (!nav.menus[g]) return;
    setGender(g);
    try {
      window.sessionStorage.setItem(GENDER_KEY, g);
    } catch {
      /* private mode: the choice simply lasts until the next page */
    }
    window.dispatchEvent(new CustomEvent("dsb:gender", { detail: g }));
  };
  return [gender, choose];
}

function GenderSwitch({
  nav,
  gender,
  onChange,
  tone,
  size = "sm",
}: {
  nav: NavModel;
  gender: string;
  onChange: (g: string) => void;
  tone: "light" | "dark";
  size?: "sm" | "lg";
}) {
  if (!nav.genderSwitch) return null;
  const i = Math.max(0, nav.genders.findIndex((g) => g.id === gender));
  const dark = tone === "dark";
  return (
    <div
      role="radiogroup"
      aria-label="Afdeling"
      className={`relative grid rounded-full p-[3px] ${
        dark ? "bg-white/[0.08] ring-1 ring-white/15" : "bg-[var(--color-surface)] ring-1 ring-[var(--color-border-custom)]"
      } ${size === "lg" ? "w-full" : ""}`}
      style={{ gridTemplateColumns: `repeat(${nav.genders.length}, minmax(0, 1fr))` }}
    >
      <span
        aria-hidden="true"
        className={`absolute bottom-[3px] top-[3px] rounded-full transition-transform duration-300 [transition-timing-function:cubic-bezier(0.22,1,0.36,1)] ${
          dark ? "bg-white" : "bg-[#0a0a0a]"
        }`}
        style={{
          left: 3,
          width: `calc((100% - 6px) / ${nav.genders.length})`,
          transform: `translateX(${i * 100}%)`,
        }}
      />
      {nav.genders.map((g) => {
        const on = g.id === gender;
        return (
          <button
            key={g.id}
            type="button"
            role="radio"
            aria-checked={on}
            onClick={() => onChange(g.id)}
            className={`relative z-10 rounded-full font-semibold uppercase transition-colors duration-300 ${
              size === "lg" ? "py-2.5 text-[12.5px] tracking-[0.14em]" : "px-4 py-1.5 text-[10.5px] tracking-[0.16em]"
            } ${
              on
                ? dark
                  ? "text-[#0a0a0a]"
                  : "text-white"
                : dark
                  ? "text-white/70 hover:text-white"
                  : "text-[#0a0a0a]/60 hover:text-[#0a0a0a]"
            }`}
          >
            {g.label}
          </button>
        );
      })}
    </div>
  );
}

function Tile({ href, label, image, onClick, ratio = "aspect-[4/3]" }: { href: string; label: string; image: string | null; onClick?: () => void; ratio?: string }) {
  return (
    <Link
      href={href}
      onClick={onClick}
      className="group/t block overflow-hidden rounded-[12px] bg-[var(--color-surface)] ring-1 ring-[var(--color-border-custom)] transition-shadow hover:shadow-[0_10px_30px_-14px_rgba(0,0,0,0.35)]"
    >
      <div className={`relative ${ratio} overflow-hidden bg-[var(--color-surface)]`}>
        {image ? (
          <Photo src={image} alt="" sizes="160px" className="object-cover transition-transform duration-500 group-hover/t:scale-105" />
        ) : (
          <span className="absolute inset-0 grid place-items-center font-mono text-[10px] uppercase tracking-[0.18em] text-black/25">
            {label.slice(0, 2)}
          </span>
        )}
      </div>
      <span className="block truncate px-2.5 py-2 text-[12px] font-semibold leading-tight text-[#0a0a0a]">{label}</span>
    </Link>
  );
}

function DesktopPanel({ item, brands }: { item: NavItemModel; brands: BrandModel[] }) {
  if (item.kind === "brands") {
    const featured = brands.filter((b) => b.featured).slice(0, 6);
    return (
      <div className="w-[min(860px,92vw)] p-5">
        <div className="grid grid-cols-[1.25fr_1fr] gap-7">
          <div>
            <p className="eyebrow mb-3 text-[var(--color-muted)]">Uitgelicht</p>
            <div className="grid grid-cols-3 gap-2.5">
              {featured.map((b) => (
                <Tile key={b.slug} href={b.href} label={b.name} image={b.image} />
              ))}
            </div>
          </div>
          <div>
            <p className="eyebrow mb-3 text-[var(--color-muted)]">Alle merken</p>
            <ul className="columns-2 gap-6 text-[13px]">
              {[...brands]
                .sort((a, b) => a.name.localeCompare(b.name, "nl"))
                .map((b) => (
                  <li key={b.slug} className="break-inside-avoid">
                    <Link href={b.href} className="flex items-baseline justify-between gap-3 rounded-[6px] px-2 py-1.5 font-medium text-[#0a0a0a] hover:bg-[var(--color-surface)]">
                      {b.name}
                      <span className="num text-[11px] text-[var(--color-muted)]">{b.count}</span>
                    </Link>
                  </li>
                ))}
            </ul>
            <Link href="/merken" className="link-draw mt-3 inline-block text-[12px] font-semibold text-[#0a0a0a]">
              Bekijk alle merken &rarr;
            </Link>
          </div>
        </div>
      </div>
    );
  }
  return (
    <div className="p-3">
      <div className="grid gap-2.5" style={{ gridTemplateColumns: `repeat(${Math.min(3, item.children.length)}, 140px)` }}>
        {item.children.map((c) => (
          <Tile key={c.href} href={c.href} label={c.label} image={c.image} />
        ))}
      </div>
    </div>
  );
}

export function Header({ nav }: { nav: NavModel }) {
  const cfg = useStoreConfig();
  const [scrolled, setScrolled] = useState(false);
  const [menuOpen, setMenuOpen] = useState(false);
  const [openGroup, setOpenGroup] = useState<string | null>(null);
  const [gender, setGender] = useGender(nav);
  const cart = useCart();
  const items = nav.menus[gender] ?? Object.values(nav.menus)[0] ?? [];

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 24);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  useEffect(() => {
    document.body.style.overflow = menuOpen ? "hidden" : "";
    return () => {
      document.body.style.overflow = "";
    };
  }, [menuOpen]);

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setMenuOpen(false);
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, []);

  const solid = scrolled || menuOpen;
  const close = () => setMenuOpen(false);
  const featured = nav.brands.filter((b) => b.featured).slice(0, 6);

  return (
    <>
      <header
        className={`sticky top-0 z-40 transition-[background-color,box-shadow,border-color] duration-500 ${
          solid
            ? "border-b border-[var(--color-border-custom)] bg-white/95 shadow-[0_1px_30px_-10px_rgba(0,0,0,0.18)] backdrop-blur-xl"
            : "border-b border-white/[0.07] bg-[#0a0a0a]"
        }`}
      >
        <div className="shell">
          <div
            className={`relative flex items-center justify-between transition-all duration-500 ${
              scrolled ? "h-[4.5rem]" : "h-24"
            }`}
          >
            {/* Left: the menu button on a phone, the department switch on a desktop. */}
            <div className="flex flex-1 items-center">
              <button
                onClick={() => setMenuOpen(true)}
                aria-label="Menu openen"
                aria-expanded={menuOpen}
                className={`-ml-2 flex h-10 w-10 items-center justify-center lg:hidden ${
                  solid ? "text-[#0a0a0a]" : "text-white"
                }`}
              >
                <span className="flex flex-col gap-[5px]">
                  <span className="block h-[1.5px] w-[22px] bg-current" />
                  <span className="block h-[1.5px] w-[22px] bg-current" />
                  <span className="block h-[1.5px] w-[15px] bg-current" />
                </span>
              </button>
              <div className="hidden lg:block">
                <GenderSwitch nav={nav} gender={gender} onChange={setGender} tone={solid ? "light" : "dark"} />
              </div>
            </div>

            <Link
              href="/"
              aria-label="DripStoreBro home"
              className="absolute left-1/2 flex -translate-x-1/2 items-center gap-3"
            >
              <Logo
                tone={solid ? "onLight" : "onDark"}
                className={`w-auto text-white transition-all duration-500 ${scrolled ? "h-12" : "h-16"}`}
              />
              <span
                className={`hidden text-[13px] font-bold uppercase tracking-[0.3em] transition-colors duration-500 xl:block ${
                  solid ? "text-[#0a0a0a]" : "text-white"
                }`}
              >
                DripStoreBro
              </span>
            </Link>

            <div
              className={`relative z-10 flex flex-1 items-center justify-end gap-1 transition-colors duration-500 ${
                solid ? "text-[#0a0a0a]" : "text-white"
              }`}
            >
              <Link
                href="/collectie/alle-producten"
                aria-label="Zoeken in de collectie"
                className="grid h-10 w-10 place-items-center transition-opacity hover:opacity-60"
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                  <circle cx="11" cy="11" r="7" />
                  <path d="M20 20l-3.5-3.5" strokeLinecap="round" />
                </svg>
              </Link>
              <a
                href={cfg.pages.account}
                aria-label="Mijn account"
                className="hidden h-10 w-10 place-items-center transition-opacity hover:opacity-60 sm:grid"
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                  <circle cx="12" cy="8" r="4" />
                  <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" strokeLinecap="round" />
                </svg>
              </a>
              <button
                type="button"
                onClick={() => cart.setOpen(true)}
                aria-label={
                  cart.count > 0
                    ? `Winkelwagen openen, ${cart.count} artikel${cart.count === 1 ? "" : "en"}`
                    : "Winkelwagen openen"
                }
                className="relative grid h-10 w-10 place-items-center transition-opacity hover:opacity-60"
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                  <path d="M5 7h14l-1.2 13H6.2L5 7z" strokeLinejoin="round" />
                  <path d="M9 7a3 3 0 016 0" strokeLinecap="round" />
                </svg>
                {cart.count > 0 && (
                  <span className="absolute right-1 top-1.5 grid h-[16px] min-w-[16px] place-items-center rounded-full bg-[var(--color-accent)] px-1 font-mono text-[9px] font-bold text-white">
                    {cart.count}
                  </span>
                )}
              </button>
            </div>
          </div>

          {/* Desktop nav row */}
          <nav
            aria-label="Hoofdmenu"
            className={`relative hidden items-center justify-center gap-7 transition-all duration-500 lg:flex ${
              scrolled ? "pointer-events-none h-0 overflow-hidden opacity-0" : "h-11 opacity-100"
            }`}
          >
            {items.map((item) => {
              const hasPanel = item.kind === "brands" ? nav.brands.length > 0 : item.children.length > 0;
              return (
                <div key={`${item.label}-${item.href}`} className={`group ${item.kind === "brands" ? "" : "relative"}`}>
                  <Link
                    href={item.href}
                    className={`flex items-center gap-1 py-2 text-[11.5px] font-semibold uppercase tracking-[0.13em] transition-colors ${
                      item.highlight
                        ? solid
                          ? "text-[var(--color-accent)] hover:text-[var(--color-accent-deep)]"
                          : "text-[var(--color-accent-lift)] hover:text-white"
                        : solid
                          ? "text-[#0a0a0a] hover:text-[var(--color-muted)]"
                          : "text-white/80 hover:text-white"
                    }`}
                  >
                    {item.label}
                    {hasPanel && (
                      <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3" aria-hidden="true">
                        <path d="M5 9l7 7 7-7" strokeLinecap="round" />
                      </svg>
                    )}
                  </Link>

                  {hasPanel && (
                    <div className="invisible absolute left-1/2 top-full z-50 -translate-x-1/2 translate-y-1 opacity-0 transition-all duration-300 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                      <div className="mt-1 overflow-hidden rounded-[16px] border border-[var(--color-border-custom)] bg-white shadow-[0_24px_60px_-18px_rgba(0,0,0,0.3)]">
                        <DesktopPanel item={item} brands={nav.brands} />
                      </div>
                    </div>
                  )}
                </div>
              );
            })}
          </nav>
        </div>
      </header>

      {/* Mobile drawer */}
      <div
        /* Layer order on this site, high to low: cart drawer 120, this
           drawer 110, WhatsApp 90, sticky add-to-cart 80, header 40. */
        className={`fixed inset-0 z-[110] lg:hidden ${menuOpen ? "pointer-events-auto" : "pointer-events-none"}`}
        aria-hidden={!menuOpen}
      >
        <div
          onClick={close}
          className={`absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity duration-500 ${
            menuOpen ? "opacity-100" : "opacity-0"
          }`}
        />
        <div
          role="dialog"
          aria-modal="true"
          aria-label="Menu"
          className={`absolute inset-y-0 left-0 flex w-[88%] max-w-sm flex-col bg-[#0a0a0a] transition-transform duration-[550ms] [transition-timing-function:cubic-bezier(0.22,1,0.36,1)] ${
            menuOpen ? "translate-x-0" : "-translate-x-full"
          }`}
        >
          <div className="flex items-center justify-between border-b border-white/10 px-5 py-4">
            <Logo tone="onDark" className="h-14 w-auto text-white" />
            <button
              onClick={close}
              aria-label="Menu sluiten"
              tabIndex={menuOpen ? 0 : -1}
              className="grid h-10 w-10 place-items-center rounded-full border border-white/20 text-white transition-colors hover:bg-white/10"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18" strokeLinecap="round" />
              </svg>
            </button>
          </div>

          {/* Bordeaux owns this strip, and in the drawer it owns nothing else.
              The number is the shop's own figure, not a review score. */}
          <div className="flex items-center justify-center gap-2 bg-[var(--color-accent)] px-5 py-2.5">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" className="text-white/85">
              <circle cx="12" cy="12" r="9" />
              <path d="M8.2 12.3l2.5 2.5 5.1-5.3" />
            </svg>
            <span className="text-[11.5px] font-semibold text-white">
              {cfg.commerce.customers_served} tevreden klanten
            </span>
          </div>

          {nav.genderSwitch && (
            <div className="px-5 pt-5">
              <GenderSwitch nav={nav} gender={gender} onChange={setGender} tone="dark" size="lg" />
            </div>
          )}

          <nav aria-label="Menu" className="scrollbar-hide flex-1 overflow-y-auto px-5 pb-6 pt-3">
            {items.map((item, i) => {
              const key = `${gender}-${item.label}`;
              const hasPanel = item.kind === "brands" ? nav.brands.length > 0 : item.children.length > 0;
              const open = openGroup === key;
              return (
                <div
                  key={key}
                  className="border-b border-white/[0.07]"
                  style={{
                    transitionDelay: `${menuOpen ? 90 + i * 40 : 0}ms`,
                    opacity: menuOpen ? 1 : 0,
                    transform: menuOpen ? "translateX(0)" : "translateX(-18px)",
                    transition: "opacity 0.5s ease, transform 0.5s cubic-bezier(0.22,1,0.36,1)",
                  }}
                >
                  <div className="flex items-center justify-between">
                    {hasPanel ? (
                      <button
                        type="button"
                        onClick={() => setOpenGroup(open ? null : key)}
                        aria-expanded={open}
                        tabIndex={menuOpen ? 0 : -1}
                        className={`flex flex-1 items-center justify-between py-4 text-left text-[17px] font-bold uppercase tracking-[-0.01em] ${
                          item.highlight ? "text-[var(--color-accent-lift)]" : "text-white"
                        }`}
                      >
                        {item.label}
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden="true" className={`text-white/50 transition-transform duration-300 ${open ? "rotate-45" : ""}`}>
                          <path d="M12 5v14M5 12h14" strokeLinecap="round" />
                        </svg>
                      </button>
                    ) : (
                      <Link
                        href={item.href}
                        onClick={close}
                        tabIndex={menuOpen ? 0 : -1}
                        className={`flex-1 py-4 text-[17px] font-bold uppercase tracking-[-0.01em] ${
                          item.highlight ? "text-[var(--color-accent-lift)]" : "text-white"
                        }`}
                      >
                        {item.label}
                      </Link>
                    )}
                  </div>

                  {hasPanel && (
                    <div className="acc-panel" data-open={open}>
                      <div>
                        {item.kind === "brands" ? (
                          <div className="pb-5">
                            <div className="grid grid-cols-3 gap-2">
                              {featured.map((b) => (
                                <MobileTile key={b.slug} href={b.href} label={b.name} image={b.image} onClick={close} />
                              ))}
                            </div>
                            <div className="mt-3 flex flex-wrap gap-1.5">
                              {[...nav.brands]
                                .sort((a, b) => a.name.localeCompare(b.name, "nl"))
                                .map((b) => (
                                  <Link
                                    key={b.slug}
                                    href={b.href}
                                    onClick={close}
                                    className="rounded-full px-3 py-1.5 text-[12px] font-medium text-white/80 ring-1 ring-white/15 hover:bg-white/10"
                                  >
                                    {b.name}
                                  </Link>
                                ))}
                            </div>
                            <Link href="/merken" onClick={close} className="mt-4 inline-block text-[12.5px] font-semibold text-white underline underline-offset-4">
                              Bekijk alle merken
                            </Link>
                          </div>
                        ) : (
                          <div className="grid grid-cols-2 gap-2.5 pb-5">
                            {item.children.map((c) => (
                              <MobileTile key={c.href} href={c.href} label={c.label} image={c.image} onClick={close} />
                            ))}
                          </div>
                        )}
                      </div>
                    </div>
                  )}
                </div>
              );
            })}
          </nav>

          {/* Two promises from the store settings, on the black the drawer
              already has. Service is not among them because the floating
              WhatsApp button answers that question on every screen. */}
          <div className="grid grid-cols-2 border-t border-white/10">
            <div className="flex flex-col gap-2 px-5 py-4">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden className="text-white/85">
                <path d="M3 7.5h10.5v9H3zM13.5 10.5h3.6l2.4 3v3h-6z" />
                <circle cx="6.8" cy="18" r="1.7" />
                <circle cx="16.4" cy="18" r="1.7" />
              </svg>
              <div>
                <p className="text-[10.5px] font-bold uppercase tracking-[0.1em] text-white">Vandaag verzonden</p>
                <p className="mt-1 text-[11.5px] leading-snug text-white/55">
                  Voor {cfg.commerce.cutoff} besteld op werkdagen
                </p>
              </div>
            </div>
            <div className="flex flex-col gap-2 border-l border-white/10 px-5 py-4">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden className="text-white/85">
                <circle cx="12" cy="12" r="8.5" />
                <path d="M12 7.5V12l3 1.8" />
              </svg>
              <div>
                <p className="text-[10.5px] font-bold uppercase tracking-[0.1em] text-white">
                  {fill(cfg.copy.delivery_window_short, cfg)}
                </p>
                <p className="mt-1 text-[11.5px] leading-snug text-white/55">
                  {cfg.commerce.free_shipping ? `${cfg.copy.free_shipping}, met track & trace` : "Met track & trace"}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </>
  );
}

function MobileTile({ href, label, image, onClick }: { href: string; label: string; image: string | null; onClick: () => void }) {
  return (
    <Link
      href={href}
      onClick={onClick}
      className="group/t overflow-hidden rounded-[12px] bg-white/[0.05] ring-1 ring-white/10 transition-colors hover:bg-white/10"
    >
      <div className="relative aspect-[4/3] overflow-hidden bg-white/[0.04]">
        {image ? (
          <Photo src={image} alt="" sizes="44vw" className="object-cover transition-transform duration-500 group-hover/t:scale-105" />
        ) : (
          <span className="absolute inset-0 grid place-items-center font-mono text-[10px] uppercase tracking-[0.18em] text-white/25">
            {label.slice(0, 2)}
          </span>
        )}
      </div>
      <span className="block truncate px-2.5 py-2 text-[12px] font-semibold leading-tight text-white/80">{label}</span>
    </Link>
  );
}
