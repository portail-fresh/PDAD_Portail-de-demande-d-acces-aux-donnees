'use client';

import AuthLayout from "../(auth)/AuthLayout";
export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return <AuthLayout>{children}</AuthLayout>;

}
