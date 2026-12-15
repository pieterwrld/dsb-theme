/**
 * The small line icons configured USPs and messages can use. The icon key is
 * stored in the store configuration (truck, clock, box, return, chat, lock,
 * star, tag, shield); an unknown key falls back to a check mark.
 */
export function UspIcon({ name, size = 14, className = "" }: { name: string; size?: number; className?: string }) {
  const common = {
    width: size,
    height: size,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 1.8,
    strokeLinecap: "round" as const,
    strokeLinejoin: "round" as const,
    className,
    "aria-hidden": true,
  };
  switch (name) {
    case "truck":
      return (
        <svg {...common}>
          <path d="M1.5 5.5h12v10h-12zM13.5 9h4.2l3.3 3.4v3.1h-7.5" />
          <circle cx="6" cy="17.5" r="2" />
          <circle cx="17.5" cy="17.5" r="2" />
        </svg>
      );
    case "clock":
      return (
        <svg {...common}>
          <circle cx="12" cy="12" r="9" />
          <path d="M12 7v5l3 2" />
        </svg>
      );
    case "box":
      return (
        <svg {...common}>
          <path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z" />
          <path d="M3.5 7.5 12 12l8.5-4.5M12 12v9" />
        </svg>
      );
    case "return":
      return (
        <svg {...common}>
          <path d="M3 5v5h5" />
          <path d="M4.5 14.5a8 8 0 1 0 1.9-8.2L3 10" />
        </svg>
      );
    case "lock":
      return (
        <svg {...common}>
          <rect x="4.5" y="10.5" width="15" height="10" rx="2" />
          <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" />
        </svg>
      );
    case "shield":
      return (
        <svg {...common}>
          <path d="M12 21.5s7.5-3.6 7.5-9.4V5.5L12 2.5l-7.5 3v6.6c0 5.8 7.5 9.4 7.5 9.4z" />
          <path d="m8.8 12 2.3 2.3 4.2-4.4" />
        </svg>
      );
    case "star":
      return (
        <svg {...common}>
          <path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z" />
        </svg>
      );
    case "tag":
      return (
        <svg {...common}>
          <path d="M3 12.2V3.5h8.7l9 9-8.7 8.7z" />
          <circle cx="7.6" cy="8" r="1.4" />
        </svg>
      );
    case "chat":
      return (
        <svg {...common}>
          <path d="M20.5 11.6a8.3 8.3 0 0 1-12.4 7.3L3.5 20.5l1.6-4.3a8.3 8.3 0 1 1 15.4-4.6z" />
        </svg>
      );
    default:
      return (
        <svg {...common}>
          <path d="m5 12.5 4.5 4.5L19 7.5" />
        </svg>
      );
  }
}
