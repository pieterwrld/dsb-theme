import Link from "next/link";

const SHOP_LINKS = [
  { href: "/collectie/bestsellers", label: "Bestsellers" },
  { href: "/collectie/sale", label: "Sale" },
  { href: "/collectie/nieuw", label: "Nieuw binnen" },
  { href: "/collectie/men-shoes", label: "Alle sneakers" },
  { href: "/collectie/tassen", label: "Tassen" },
];

const SERVICE_LINKS = [
  { href: "#", label: "Verzending & levering" },
  { href: "#", label: "Retourneren" },
  { href: "#", label: "Veelgestelde vragen" },
  { href: "#", label: "Maattabel" },
];

const ABOUT_LINKS = [
  { href: "#", label: "Over ons" },
  { href: "#", label: "Contact" },
  { href: "#", label: "Privacybeleid" },
  { href: "#", label: "Algemene voorwaarden" },
];

export function Footer() {
  return (
    <footer className="bg-foreground text-background">
      <div className="max-w-7xl mx-auto px-4 py-16">
        <div className="grid grid-cols-2 md:grid-cols-4 gap-8">
          <div>
            <h3 className="text-xs font-semibold tracking-[0.06em] uppercase mb-4 text-accent-light">
              Shop
            </h3>
            <ul className="space-y-2.5">
              {SHOP_LINKS.map((link) => (
                <li key={link.href}>
                  <Link
                    href={link.href}
                    className="text-sm text-gray-400 hover:text-white transition-colors"
                  >
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <h3 className="text-xs font-semibold tracking-[0.06em] uppercase mb-4 text-accent-light">
              Klantenservice
            </h3>
            <ul className="space-y-2.5">
              {SERVICE_LINKS.map((link) => (
                <li key={link.label}>
                  <Link
                    href={link.href}
                    className="text-sm text-gray-400 hover:text-white transition-colors"
                  >
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <h3 className="text-xs font-semibold tracking-[0.06em] uppercase mb-4 text-accent-light">
              Over ons
            </h3>
            <ul className="space-y-2.5">
              {ABOUT_LINKS.map((link) => (
                <li key={link.label}>
                  <Link
                    href={link.href}
                    className="text-sm text-gray-400 hover:text-white transition-colors"
                  >
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <h3 className="text-xs font-semibold tracking-[0.06em] uppercase mb-4 text-accent-light">
              Volg ons
            </h3>
            <ul className="space-y-2.5">
              <li>
                <a
                  href="https://wa.me/31685609553"
                  target="_blank"
                  rel="noopener noreferrer"
                  className="text-sm text-gray-400 hover:text-white transition-colors"
                >
                  WhatsApp
                </a>
              </li>
              <li>
                <a
                  href="#"
                  className="text-sm text-gray-400 hover:text-white transition-colors"
                >
                  Instagram
                </a>
              </li>
              <li>
                <a
                  href="#"
                  className="text-sm text-gray-400 hover:text-white transition-colors"
                >
                  TikTok
                </a>
              </li>
            </ul>
          </div>
        </div>

        <div className="mt-12 pt-8 border-t border-gray-800">
          <div className="flex flex-col sm:flex-row items-center justify-between gap-4">
            <p className="text-xs text-gray-500">
              &copy; {new Date().getFullYear()} DripStoreBro. Alle rechten
              voorbehouden.
            </p>
            <div className="flex items-center gap-3">
              {["iDEAL", "Visa", "MC", "Maestro", "AMEX"].map((method) => (
                <span
                  key={method}
                  className="text-[10px] font-mono text-gray-500 border border-gray-700 rounded px-1.5 py-0.5"
                >
                  {method}
                </span>
              ))}
            </div>
          </div>
        </div>
      </div>
    </footer>
  );
}
