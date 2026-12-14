"use client";

import Logo from "./Logo";
import { useCart } from "@/lib/cart";
import { useEffect, useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { NAV } from "@/lib/nav";

export function Header({ thumbs = {} }: { thumbs?: Record<string, string> }) {
  const [scrolled, setScrolled] = useState(false);
  const [menuOpen, setMenuOpen] = useState(false);
  const [openGroup, setOpenGroup] = useState<string | null>(null);
  const cart = useCart();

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
          {/* Top row */}
          <div
            className={`relative flex items-center justify-between transition-all duration-500 ${
              scrolled ? "h-[4.5rem]" : "h-24"
            }`}
          >
            {/* Mobile menu button */}
            <button
              onClick={() => setMenuOpen(true)}
              aria-label="Menu openen"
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

            {/* Logo */}
            <Link
              href="/"
              aria-label="DripStoreBro home"
              className="absolute left-1/2 flex -translate-x-1/2 items-center gap-3 lg:static lg:flex-1 lg:translate-x-0"
            >
              <Logo
                tone={solid ? "onLight" : "onDark"}
                className={`w-auto text-white transition-all duration-500 ${
                  scrolled ? "h-12" : "h-16"
                }`}
              />
              <span
                className={`hidden text-[13px] font-bold uppercase tracking-[0.3em] transition-colors duration-500 lg:block ${
                  solid ? "text-[#0a0a0a]" : "text-white"
                }`}
              >
                DripStoreBro
              </span>
            </Link>

            {/* Icons */}
            <div
              className={`relative z-10 flex flex-1 items-center justify-end gap-1 transition-colors duration-500 ${
                solid ? "text-[#0a0a0a]" : "text-white"
              }`}
            >
              <button
                aria-label="Zoeken"
                className="grid h-10 w-10 place-items-center transition-opacity hover:opacity-60"
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                  <circle cx="11" cy="11" r="7" />
                  <path d="M20 20l-3.5-3.5" strokeLinecap="round" />
                </svg>
              </button>
              <button
                aria-label="Account"
                className="hidden h-10 w-10 place-items-center transition-opacity hover:opacity-60 sm:grid"
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                  <circle cx="12" cy="8" r="4" />
                  <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" strokeLinecap="round" />
                </svg>
              </button>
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
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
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
            className={`hidden items-center justify-center gap-7 overflow-hidden transition-all duration-500 lg:flex ${
              scrolled ? "h-0 opacity-0" : "h-11 opacity-100"
            }`}
          >
            {NAV.map((item) => (
              <div key={item.label} className="group relative">
                <Link
                  href={item.href}
                  className={`flex items-center gap-1 py-2 text-[11.5px] font-semibold uppercase tracking-[0.13em] transition-colors ${
                    solid
                      ? "text-[#0a0a0a] hover:text-[var(--color-muted)]"
                      : "text-white/80 hover:text-white"
                  }`}
                >
                  {item.label}
                  {item.children && (
                    <svg width="9" height="9" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3">
                      <path d="M5 9l7 7 7-7" strokeLinecap="round" />
                    </svg>
                  )}
                </Link>

                {item.children && (
                  <div className="invisible absolute left-1/2 top-full z-50 w-56 -translate-x-1/2 translate-y-1 opacity-0 transition-all duration-300 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                    <div className="mt-1 overflow-hidden rounded-[14px] border border-[var(--color-border-custom)] bg-white p-1.5 shadow-[0_18px_50px_-12px_rgba(0,0,0,0.25)]">
                      {item.children.map((c) => (
                        <Link
                          key={c.href}
                          href={c.href}
                          className="block rounded-[9px] px-3.5 py-2.5 text-[12.5px] font-medium text-[#0a0a0a] transition-colors hover:bg-[var(--color-surface)]"
                        >
                          {c.label}
                        </Link>
                      ))}
                    </div>
                  </div>
                )}
              </div>
            ))}
          </nav>
        </div>
      </header>

      {/* Mobile drawer */}
      <div
        className={`fixed inset-0 z-50 lg:hidden ${
          menuOpen ? "pointer-events-auto" : "pointer-events-none"
        }`}
        aria-hidden={!menuOpen}
      >
        <div
          onClick={() => setMenuOpen(false)}
          className={`absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity duration-500 ${
            menuOpen ? "opacity-100" : "opacity-0"
          }`}
        />
        <div
          className={`absolute inset-y-0 left-0 flex w-[88%] max-w-sm flex-col bg-[#0a0a0a] transition-transform duration-[550ms] [transition-timing-function:cubic-bezier(0.22,1,0.36,1)] ${
            menuOpen ? "translate-x-0" : "-translate-x-full"
          }`}
        >
          <div className="flex items-center justify-between border-b border-white/10 px-5 py-4">
            <Logo tone="onDark" className="h-14 w-auto text-white" />
            <button
              onClick={() => setMenuOpen(false)}
              aria-label="Menu sluiten"
              className="grid h-10 w-10 place-items-center rounded-full border border-white/20 text-white transition-colors hover:bg-white/10"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M6 6l12 12M18 6L6 18" strokeLinecap="round" />
              </svg>
            </button>
          </div>

          <nav className="scrollbar-hide flex-1 overflow-y-auto px-5 py-6">
            {NAV.map((item, i) => (
              <div
                key={item.label}
                className="border-b border-white/[0.07]"
                style={{
                  transitionDelay: `${menuOpen ? 90 + i * 45 : 0}ms`,
                  opacity: menuOpen ? 1 : 0,
                  transform: menuOpen ? "translateX(0)" : "translateX(-18px)",
                  transition: "opacity 0.5s ease, transform 0.5s cubic-bezier(0.22,1,0.36,1)",
                }}
              >
                <div className="flex items-center justify-between">
                  <Link
                    href={item.href}
                    onClick={() => setMenuOpen(false)}
                    className="flex-1 py-4 text-[17px] font-bold uppercase tracking-[-0.01em] text-white"
                  >
                    {item.label}
                  </Link>
                  {item.children && (
                    <button
                      onClick={() =>
                        setOpenGroup(openGroup === item.label ? null : item.label)
                      }
                      aria-label={`${item.label} submenu`}
                      className="grid h-10 w-10 place-items-center text-white/50"
                    >
                      <svg
                        width="13"
                        height="13"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2.5"
                        className={`transition-transform duration-400 ${
                          openGroup === item.label ? "rotate-45" : ""
                        }`}
                      >
                        <path d="M12 5v14M5 12h14" strokeLinecap="round" />
                      </svg>
                    </button>
                  )}
                </div>

                {item.children && (
                  <div className="acc-panel" data-open={openGroup === item.label}>
                    <div>
                      <div className="grid grid-cols-2 gap-2.5 pb-5">
                        {item.children.map((c) => {
                          const slug = c.href.replace("/collectie/", "");
                          const thumb = thumbs[slug];
                          return (
                            <Link
                              key={c.href}
                              href={c.href}
                              onClick={() => setMenuOpen(false)}
                              className="group/t overflow-hidden rounded-[12px] bg-white/[0.05] ring-1 ring-white/10 transition-colors hover:bg-white/10"
                            >
                              <div className="relative aspect-[4/3] overflow-hidden bg-white/[0.04]">
                                {thumb ? (
                                  <Image
                                    src={thumb}
                                    alt=""
                                    fill
                                    sizes="44vw"
                                    className="object-cover transition-transform duration-500 group-hover/t:scale-105"
                                  />
                                ) : (
                                  <span className="absolute inset-0 grid place-items-center font-mono text-[10px] uppercase tracking-[0.18em] text-white/25">
                                    {c.label.slice(0, 2)}
                                  </span>
                                )}
                              </div>
                              <span className="block px-2.5 py-2 text-[12px] font-semibold leading-tight text-white/80">
                                {c.label}
                              </span>
                            </Link>
                          );
                        })}
                      </div>
                    </div>
                  </div>
                )}
              </div>
            ))}
          </nav>

          <div className="border-t border-white/10 px-5 py-5">
            <a
              href="https://wa.me/31685609553"
              className="btn btn--md btn-light w-full justify-between"
            >
              WhatsApp ons
              <span className="btn__badge">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                  <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </span>
            </a>
          </div>
        </div>
      </div>
    </>
  );
}
