
import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "Digi_Movie | Online Cinema",
  description:
    "Book your favorite movies and cinema tickets with Digi_Movie.",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en">
      <body>{children}</body>
    </html>
  );
}
