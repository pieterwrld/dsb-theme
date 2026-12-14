import type { Metadata } from "next";
import { Geist, Geist_Mono } from "next/font/google";
import "./globals.css";
import { Header } from "@/components/Header";
import { NAV_THUMB_SLUGS } from "@/lib/nav";
import { Footer } from "@/components/Footer";
import { AnnouncementBar } from "@/components/AnnouncementBar";
import { ScrollReveal } from "@/components/ScrollReveal";
import { fetchNavThumbs } from "@/lib/woocommerce";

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

export default async function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const navThumbs = await fetchNavThumbs(NAV_THUMB_SLUGS).catch(() => ({}));

  return (
    <html
      lang="nl"
      className={`${geistSans.variable} ${geistMono.variable} antialiased`}
    >
      <body className="flex min-h-screen flex-col bg-white text-[#0a0a0a]">
        <ScrollReveal />
        <AnnouncementBar />
        <Header thumbs={navThumbs} />
        <main className="flex-1">{children}</main>
        <Footer />
      </body>
    </html>
  );
}
