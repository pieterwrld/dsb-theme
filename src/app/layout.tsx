import type { Metadata } from "next";
import { Geist, Geist_Mono } from "next/font/google";
import "./globals.css";
import { Header } from "@/components/Header";
import { NAV_THUMB_SLUGS } from "@/lib/nav";
import { Footer } from "@/components/Footer";
import { AnnouncementBar } from "@/components/AnnouncementBar";
import { ScrollReveal } from "@/components/ScrollReveal";
import {
  fetchNavThumbs,
  fetchProducts,
  getBrand,
  getFormattedPrice,
  getShortName,
  isPriceless,
  type Product,
} from "@/lib/woocommerce";
import { CartProvider, type CartSuggestion } from "@/lib/cart";
import { CartDrawer } from "@/components/CartDrawer";
import { WhatsAppWidget } from "@/components/WhatsAppWidget";

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin"],
  weight: ["400", "500", "600", "700", "800", "900"],
  display: "swap",
});

const geistMono = Geist_Mono({
  variable: "--font-geist-mono",
  subsets: ["latin"],
  weight: ["400", "500", "700"],
  display: "swap",
});

export const metadata: Metadata = {
  title: "DripStoreBro — Designer sneakers & accessoires",
  description:
    "Dior, Hermès, Louis Vuitton, Travis Scott en meer. Altijd gratis verzending, voor 17:00 besteld op werkdagen morgen in huis, 14 dagen bedenktijd.",
  openGraph: {
    title: "DripStoreBro — Designer sneakers & accessoires",
    description:
      "Dior, Hermès, Louis Vuitton, Travis Scott en meer. Gratis verzending, 14 dagen bedenktijd.",
    locale: "nl_NL",
    type: "website",
  },
};

/* The drawer's rail is filled once, here, rather than on every page: the
   cart can open anywhere, and these are cached for as long as the rest of
   the catalogue. Priceless products are skipped — a suggestion has to be
   able to state what it costs. */
function toSuggestion(p: Product): CartSuggestion {
  const brand = getBrand(p);
  const { current, original } = getFormattedPrice(p);
  return {
    slug: p.slug,
    name: getShortName(p, brand),
    brand,
    image: p.images[0]?.thumbnail ?? p.images[0]?.src ?? null,
    price: current,
    original,
  };
}

export const revalidate = 300;

export default async function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const [navThumbs, picks] = await Promise.all([
    fetchNavThumbs(NAV_THUMB_SLUGS).catch(() => ({})),
    fetchProducts({ category: "bestsellers", per_page: 10 }).catch(
      () => [] as Product[]
    ),
  ]);
  const suggestions = picks
    .filter((p) => p.images?.[0]?.src && !isPriceless(p) && p.is_in_stock)
    .map(toSuggestion);

  return (
    <html
      lang="nl"
      className={`${geistSans.variable} ${geistMono.variable} antialiased`}
    >
      <body className="flex min-h-screen flex-col bg-white text-[#0a0a0a]">
        <CartProvider suggestions={suggestions}>
          <ScrollReveal />
          <AnnouncementBar />
          <Header thumbs={navThumbs} />
          <main className="flex-1">{children}</main>
          <Footer />
          <CartDrawer />
          <WhatsAppWidget />
        </CartProvider>
      </body>
    </html>
  );
}
