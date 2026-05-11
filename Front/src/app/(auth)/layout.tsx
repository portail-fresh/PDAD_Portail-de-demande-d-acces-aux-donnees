'use client';
import AuthLayout from "./AuthLayout";

export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return <AuthLayout>{children}</AuthLayout>;

}
