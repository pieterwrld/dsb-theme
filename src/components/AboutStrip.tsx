import Link from "next/link";
import { fill, getStoreConfig, whatsappUrl, type StoreConfig } from "@/lib/store-config";

function facts(cfg: StoreConfig) {
  return [
    {
      icon: "box",
      title: "Eerlijk per maat",
      text: "Op voorraad, pre-order of uitverkocht: je ziet het bij elke maat, voordat je bestelt.",
    },
    {
      icon: "clock",
      title: fill(cfg.copy.ship_today_short, cfg),
      text: `Op werkdagen, voor artikelen op voorraad. ${fill(cfg.copy.delivery_window, cfg)}`,
    },
    {
      icon: "chat",
      title: "Een mens aan de lijn",
      /* "meestal binnen een paar minuten" was a response time nobody measured. */
      text: "App ons over pasvorm, voorraad of je bestelling. Je krijgt antwoord van een mens.",
    },
  ] as const;
}

function Icon({ name }: { name: "box" | "clock" | "chat" }) {
  const p = {
    width: 17,
    height: 17,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 1.55,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
    "aria-hidden": true,
  };
  if (name === "box")
    return (
      <svg {...p}>
        <path d="M3.4 7.4L12 3l8.6 4.4v9.2L12 21l-8.6-4.4z" />
        <path d="M3.4 7.4L12 11.9l8.6-4.5M12 11.9V21" />
      </svg>
    );
  if (name === "clock")
    return (
      <svg {...p}>
        <circle cx="12" cy="12" r="8.6" />
        <path d="M12 6.8V12l3.3 2.1" />
      </svg>
    );
  return (
    <svg {...p}>
      <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-4-1L3 21l2.1-5a8.4 8.4 0 0 1-1-4 8.5 8.5 0 0 1 8.4-8.5h.5a8.5 8.5 0 0 1 8 8z" />
    </svg>
  );
}

/**
 * "Over ons", on the product page.
 *
 * It sits after the reviews and before the FAQ, which is where the question
 * actually arrives: someone has seen the shoe, seen that other people bought
 * one, and now wants to know who they would be buying from.
 *
 * This is the product page's one bordeaux region — a slow drift of colour
 * behind ink, nowhere near the buy button, so the accent can carry warmth
 * here without competing for the eye there. The three facts each got an
 * icon and the headline stopped describing the catalogue ("een kleine
 * selectie") and started describing the shop, which is what the heading
 * above it promises.
 */
export async function AboutStrip() {
  const cfg = await getStoreConfig();
  const FACTS = facts(cfg);
  return (
    <section className="relative overflow-hidden bg-[#0a0a0a] text-white">
      <div aria-hidden className="about-blob about-blob--a" />
      <div aria-hidden className="about-blob about-blob--b" />

      <div className="shell relative py-14 md:py-20">
        <div className="grid gap-10 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-16">
          <div className="reveal">
            <p className="eyebrow text-white/40">Over DripStoreBro</p>
            <h2 className="display display-md mt-3 text-white">
              Je koopt bij <span className="tone-em">mensen</span>, niet bij een
              magazijn.
            </h2>

            {/* The shop's own figure, shown as the owner gives it. */}
            <p className="mt-6 flex flex-wrap items-center gap-x-3 gap-y-1.5">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" className="text-white/80">
                <circle cx="12" cy="12" r="9" />
                <path d="M8.2 12.3l2.5 2.5 5.1-5.3" />
              </svg>
              <span className="text-[12.5px] font-semibold text-white/85">
                {cfg.commerce.customers_served} tevreden klanten
              </span>
            </p>
          </div>

          <div className="reveal" style={{ "--delay": "90ms" } as React.CSSProperties}>
            <p className="max-w-xl text-[14.5px] leading-relaxed text-white/60">
              DripStoreBro is een Nederlandse winkel voor sneakers en designer
              accessoires. We houden de selectie klein en de voorraad eerlijk:
              elk model op deze site ligt er ook echt, in de maten die je ziet
              staan. Twijfel je over pasvorm of wil je weten of een maat
              terugkomt? Je krijgt een mens aan de lijn, geen ticketnummer.
            </p>

            <dl className="mt-9 grid gap-px overflow-hidden rounded-[4px] bg-white/10 sm:grid-cols-3">
              {FACTS.map((f, i) => (
                <div
                  key={f.title}
                  className="reveal bg-[#0a0a0a] px-4 py-5"
                  style={{ "--delay": `${140 + i * 70}ms` } as React.CSSProperties}
                >
                  <span className="mb-3 grid h-9 w-9 place-items-center rounded-full bg-[var(--color-accent)]/25 text-white ring-1 ring-inset ring-white/15">
                    <Icon name={f.icon} />
                  </span>
                  <dt className="text-[13px] font-semibold leading-tight">
                    {f.title}
                  </dt>
                  <dd className="mt-1.5 text-[12px] leading-snug text-white/50">
                    {f.text}
                  </dd>
                </div>
              ))}
            </dl>

            <div className="mt-8 flex flex-wrap items-center gap-x-4 gap-y-3">
              <a
                href={whatsappUrl(cfg.contact, cfg.contact.whatsapp_message)}
                target="_blank"
                rel="noopener noreferrer"
                className="btn btn--md btn-light"
              >
                Stuur ons een WhatsApp
                <span className="btn__badge">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden>
                    <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </span>
              </a>
              <Link
                href="/collectie/alle-producten"
                className="link-draw text-[13px] font-semibold text-white/60 hover:text-white"
              >
                Bekijk de hele collectie
              </Link>
              <a
                href={cfg.pages.returns}
                target="_blank"
                rel="noopener noreferrer"
                className="text-[12px] text-white/35 underline-offset-4 hover:text-white/70 hover:underline"
              >
                {fill(cfg.copy.returns, cfg)}
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
