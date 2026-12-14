import Logo from "./Logo";
import Link from "next/link";
import { CARRIER, EMAIL, PAGES, WHATSAPP_NUMBER, WHATSAPP_URL } from "@/lib/commerce";
import { CarrierMark, PaymentMarks } from "./Marks";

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
      { label: "Verzending", href: PAGES.shipping },
      { label: "Retourneren", href: PAGES.returns },
      { label: "Maattabel", href: "/#faq-maat" },
      { label: "Bestelling volgen", href: "/#faq-volgen" },
      { label: "Veelgestelde vragen", href: "/#faq" },
    ],
  },
  {
    title: "Over ons",
    links: [
      { label: "Ons verhaal", href: PAGES.about },
      { label: "Contact", href: PAGES.contact },
      { label: "Algemene voorwaarden", href: PAGES.terms },
      { label: "Privacybeleid", href: PAGES.privacy },
    ],
  },
];

/* The payment brand chips that used to sit here (iDEAL, VISA, Mastercard,
   Bancontact, Apple Pay) were not checked against the shop. The Store API's
   cart reports exactly one active gateway, and it is none of those five, so
   the logos claimed methods a customer might not find at checkout. Until the
   owner confirms the live gateways, this says only what is certain. */

export function Footer() {
  return (
    <footer className="noise relative overflow-hidden bg-[#0a0a0a] pt-20">
      <div className="shell relative">
        <div className="grid gap-12 lg:grid-cols-[1.3fr_repeat(3,1fr)] lg:gap-10">
          {/* Brand */}
          <div>
            <Logo tone="onDark" className="h-16 w-auto text-white" />
            <p className="mt-5 max-w-xs text-[13px] leading-relaxed text-white/45">
              DripStoreBro is jouw bestemming voor de populairste sneakers,
              kleding en accessoires. Scherpe prijzen, snelle levering en altijd
              gratis verzending.
            </p>

            <div className="mt-6 flex gap-2.5">
              <a
                href={WHATSAPP_URL}
                aria-label="WhatsApp"
                className="grid h-9 w-9 place-items-center rounded-full border border-white/15 text-white/70 transition-colors hover:border-[var(--color-accent)] hover:bg-[var(--color-accent)] hover:text-white"
              >
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9">
                  <path d="M21 11.5a8.4 8.4 0 01-9 8.4 8.6 8.6 0 01-4-1L3 21l2.1-5a8.4 8.4 0 01-1-4 8.5 8.5 0 018.4-8.5h.5a8.5 8.5 0 018 8z" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </a>
              <a
                href={`mailto:${EMAIL}`}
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
              <h3 className="eyebrow mb-5 text-white/40">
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
              Mis geen enkele drop
            </p>
            <p className="mt-1 text-[12.5px] text-white/45">
              Ontvang als eerste onze nieuwste releases, restocks en exclusieve
              aanbiedingen.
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
              className="accent-fill shrink-0 rounded-full px-5 py-3 text-[11.5px] font-bold uppercase tracking-[0.1em] transition-colors hover:bg-[var(--color-accent-deep)]"
            >
              Aanmelden
            </button>
          </form>
        </div>

        {/* Payment and carrier: the real marks, and only the ones this shop
            actually uses. White chips so full-colour logos read on ink. */}
        <div className="mt-10 flex flex-wrap items-center justify-center gap-x-5 gap-y-3 border-t border-white/[0.07] pt-8">
          <div className="flex items-center gap-2.5">
            <span className="text-[11px] text-white/40">Betaal met</span>
            <PaymentMarks />
          </div>
          <div className="flex items-center gap-2.5">
            <span className="text-[11px] text-white/40">Verzonden met</span>
            <span className="flex h-[30px] items-center rounded-[4px] border border-[var(--color-border-custom)] bg-white px-2">
              <CarrierMark height={19} />
            </span>
            <span className="sr-only">{CARRIER}</span>
          </div>
          <span className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.05] px-4 py-2 text-[11.5px] text-white/50">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" aria-hidden>
              <rect x="4.2" y="10.4" width="15.6" height="9.4" rx="2" />
              <path d="M8 10.4V7.6a4 4 0 0 1 8 0v2.8" strokeLinecap="round" />
            </svg>
            Veilig afrekenen
          </span>
        </div>

        {/* Legal */}
        <div className="flex flex-col gap-2 pb-8 pt-8 text-center text-[11px] text-white/30 md:flex-row md:justify-between md:text-left">
          <p>© {new Date().getFullYear()} DripStoreBro. Alle rechten voorbehouden.</p>
          <p>
            {EMAIL} &middot; WhatsApp {WHATSAPP_NUMBER}
          </p>
        </div>
      </div>

      {/* Giant watermark */}
      <div aria-hidden className="pointer-events-none select-none overflow-hidden">
        <span className="display block whitespace-nowrap text-center text-[12.8vw] leading-[0.78] text-white/[0.035]">
          DRIPSTOREBRO
        </span>
      </div>
    </footer>
  );
}
