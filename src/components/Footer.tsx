import Image from "next/image";
import Link from "next/link";

const COLUMNS = [
  {
    title: "Shop",
    links: [
      { label: "Dior", href: "/collectie/dior" },
      { label: "Hermès", href: "/collectie/hermes" },
      { label: "Louis Vuitton", href: "/collectie/louis-vuitton" },
      { label: "Travis Scott", href: "/collectie/nike-travis-scott" },
      { label: "Loro Piana", href: "/collectie/loro-piana" },
      { label: "Prada", href: "/collectie/prada" },
      { label: "Chanel", href: "/collectie/chanel" },
      { label: "Asics", href: "/collectie/asics" },
    ],
  },
  {
    title: "Klantenservice",
    links: [
      { label: "Verzending", href: "#" },
      { label: "Retourneren", href: "#" },
      { label: "Maattabel", href: "#" },
      { label: "Bestelling volgen", href: "#" },
      { label: "Veelgestelde vragen", href: "#" },
    ],
  },
  {
    title: "Over ons",
    links: [
      { label: "Ons verhaal", href: "#" },
      { label: "Contact", href: "#" },
      { label: "Algemene voorwaarden", href: "#" },
      { label: "Privacybeleid", href: "#" },
    ],
  },
];

const PAYMENTS = ["iDEAL", "VISA", "Mastercard", "Bancontact", "Apple Pay"];

export function Footer() {
  return (
    <footer className="noise relative overflow-hidden bg-[#0a0a0a] pt-20">
      <div className="shell relative">
        <div className="grid gap-12 lg:grid-cols-[1.3fr_repeat(3,1fr)] lg:gap-10">
          {/* Brand */}
          <div>
            <Image
              src="/brand/logo-white.png"
              alt="DripStoreBro"
              width={168}
              height={163}
              className="h-16 w-auto"
            />
            <p className="mt-5 max-w-xs text-[13px] leading-relaxed text-white/45">
              Zorgvuldig geselecteerde designer sneakers en accessoires. Gratis
              verzending in 4–7 werkdagen, Express in 1–2 werkdagen, 30 dagen
              retour.
            </p>

            <div className="mt-6 flex gap-2.5">
              <a
                href="https://wa.me/31685609553"
                aria-label="WhatsApp"
                className="grid h-9 w-9 place-items-center rounded-full border border-white/15 text-white/70 transition-colors hover:border-[var(--color-accent)] hover:bg-[var(--color-accent)] hover:text-white"
              >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9">
                  <path d="M21 11.5a8.4 8.4 0 01-9 8.4 8.6 8.6 0 01-4-1L3 21l2.1-5a8.4 8.4 0 01-1-4 8.5 8.5 0 018.4-8.5h.5a8.5 8.5 0 018 8z" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </a>
              <a
                href="mailto:info@dripstorebro.com"
                aria-label="E-mail"
                className="grid h-9 w-9 place-items-center rounded-full border border-white/15 text-white/70 transition-colors hover:border-[var(--color-accent)] hover:bg-[var(--color-accent)] hover:text-white"
              >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9">
                  <rect x="3" y="5" width="18" height="14" rx="2" />
                  <path d="M3 7l9 6 9-6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </a>
            </div>

            <div className="mt-6 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.04] px-3 py-1.5">
              <span className="pulse-dot h-1.5 w-1.5 rounded-full bg-[var(--color-success)]" />
              <span className="text-[11px] text-white/60">
                Klantenservice online
              </span>
            </div>
          </div>

          {/* Link columns */}
          {COLUMNS.map((col) => (
            <div key={col.title}>
              <h3 className="eyebrow mb-5 text-[var(--color-accent-bright)]">
                {col.title}
              </h3>
              <ul className="space-y-2.5">
                {col.links.map((l) => (
                  <li key={l.label}>
                    <Link
                      href={l.href}
                      className="link-draw text-[13px] text-white/50 transition-colors hover:text-white"
                    >
                      {l.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          ))}
        </div>

        {/* Newsletter */}
        <div className="mt-14 flex flex-col gap-5 rounded-[18px] border border-white/10 bg-white/[0.03] px-6 py-6 md:flex-row md:items-center md:justify-between md:px-8">
          <div>
            <p className="text-[14px] font-bold uppercase tracking-[0.04em] text-white">
              Hoor het als eerste
            </p>
            <p className="mt-1 text-[12.5px] text-white/45">
              Drops, restocks en exclusieve deals. Geen spam.
            </p>
          </div>
          <form className="flex w-full gap-2 md:w-auto">
            <input
              type="email"
              required
              placeholder="jouw@email.nl"
              aria-label="E-mailadres"
              className="min-w-0 flex-1 rounded-full border border-white/15 bg-white/[0.06] px-4 py-3 text-[13px] text-white placeholder:text-white/35 focus:border-[var(--color-accent)] focus:outline-none md:w-64"
            />
            <button
              type="submit"
              className="gold-accent shrink-0 rounded-full px-5 py-3 text-[11.5px] font-bold uppercase tracking-[0.1em] text-[#0a0a0a] transition-opacity hover:opacity-90"
            >
              Aanmelden
            </button>
          </form>
        </div>

        {/* Payments */}
        <div className="mt-10 flex flex-wrap items-center justify-center gap-2.5 border-t border-white/[0.07] pt-8">
          {PAYMENTS.map((p) => (
            <span
              key={p}
              className="rounded-md border border-white/10 bg-white/[0.05] px-3 py-1.5 font-mono text-[10px] uppercase tracking-[0.1em] text-white/45"
            >
              {p}
            </span>
          ))}
        </div>

        {/* Legal */}
        <div className="flex flex-col gap-2 pb-8 pt-8 text-center text-[11px] text-white/30 md:flex-row md:justify-between md:text-left">
          <p>© {new Date().getFullYear()} DripStoreBro. Alle rechten voorbehouden.</p>
          <p>
            info@dripstorebro.com · WhatsApp +31 6 8560 9553
          </p>
        </div>
      </div>

      {/* Giant watermark */}
      <div aria-hidden className="pointer-events-none select-none overflow-hidden">
        <span className="display block whitespace-nowrap text-center text-[19vw] leading-[0.78] text-white/[0.035]">
          DRIPSTOREBRO
        </span>
      </div>
    </footer>
  );
}
