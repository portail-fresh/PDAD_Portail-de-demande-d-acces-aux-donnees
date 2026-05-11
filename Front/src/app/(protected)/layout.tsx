'use client';
import AppLayout from "@/Idev/components/AppLayout/Main";
import AppLoader from "@/Idev/components/AppLoader";
import SessionExpiredModal from "@/Idev/models/SessionExpiredModal";
import { usePathname, useRouter } from 'next/navigation';
import { useEffect, useState } from "react";

export default function RootLayout({ children }: any) {
  console.log('V0.133_DEV 23-12-2025');
  const router = useRouter();
  const pathname = usePathname();
  const [isAuthenticated, setIsAuthenticated] = useState<any>(null)

  //development
  if (process.env.NODE_ENV === "production") {
    console.log = () => { };
    console.warn = () => { };
    console.error = () => { };
  }
  useEffect(() => {
    const authToken = localStorage.getItem('token');
    setIsAuthenticated(authToken);
    if (!authToken) {
      router.push('/signin');
    } else if (authToken && pathname === '/') {
      router.push('/dashboard/projects');
    }
  }, [pathname, router]);

  if (!isAuthenticated) return <AppLoader />;

  return (
    <AppLayout>
      {children}
      <SessionExpiredModal />

    </AppLayout>
  );
}