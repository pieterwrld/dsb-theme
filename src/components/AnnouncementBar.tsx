import { Marquee } from "./Marquee";

/* The delivery claim carries an asterisk because it has conditions: stock and
   destination. The conditions themselves live in the FAQ, which the bar is
   not the place for. */
const MESSAGES = [
  { icon: "clock", text: "Voor 17:00 besteld, morgen in huis*" },
  { icon: "truck", text: "Altijd gratis verzending" },
  { icon: "return", text: "14 dagen bedenktijd" },
  { icon: "shield", text: "Veilig online betalen" },
  { icon: "chat", text: "Persoonlijke service via WhatsApp" },
];

function Icon({ name }: { name: string }) {
  const common = {
    width: 13,
    height: 13,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 2,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
  };
  switch (name) {
    case "truck":
      return (
        <svg {...common}>
          <path d="M1 3h13v13H1zM16 8h4l3 3v5h-7V8z" />
          <circle cx="5.5" cy="18.5" r="2.5" />
          <circle cx="18.5" cy="18.5" r="2.5" />
        </svg>
      );
    case "clock":
      return (
        <svg {...common}>
          <circle cx="12" cy="12" r="9" />
          <path d="M12 7v5l3 2" />
        </svg>
      );
    case "return":
      return (
        <svg {...common}>
          <path d="M1 4v6h6" />
          <path d="M3.5 15a9 9 0 102.1-9.4L1 10" />
        </svg>
      );
    case "shield":
      return (
        <svg {...common}>
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
        </svg>
      );
    default:
      return (
        <svg {...common}>
          <path d="M21 11.5a8.4 8.4 0 01-9 8.4 8.6 8.6 0 01-4-1L3 21l2.1-5a8.4 8.4 0 01-1-4 8.5 8.5 0 018.4-8.5h.5a8.5 8.5 0 018 8z" />
        </svg>
      );
  }
}

export function AnnouncementBar() {
  const items = (
    <>
      {MESSAGES.map((m) => (
        <span
          key={m.text}
          className="flex items-center gap-2.5 text-[11px] font-medium uppercase tracking-[0.16em] text-white/85"
        >
          <span className="text-white/40">
            <Icon name={m.icon} />
          </span>
          {m.text}
          <span className="ml-8 text-white/25">✦</span>
        </span>
      ))}
    </>
  );

  return (
    <div className="relative z-50 bg-[#0a0a0a] py-2.5">
      <Marquee duration={20} gap="2rem" plain>
        {items}
      </Marquee>
    </div>
  );
}
