'use client';

import AppPageMeta from "@/Idev/components/AppPageMeta";
import { NotificationProvider } from "@/components/Notification";
import frFR from "antd/es/locale/fr_FR";


/** CSS Antd */
import 'antd/dist/reset.css';

/** CSS Bootsrap & icons */
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';

/** CSS projet */
import '@styles/index.scss';
import { App, ConfigProvider } from "antd";
import { GlobalVarsProvider } from "@/contexts/GlobalContext";
import { useEffect, useState } from "react";
import { QueryClient } from "@tanstack/query-core";
import { QueryClientProvider } from "@tanstack/react-query";
import { AuthProvider } from "@/contexts/AuthContext";
import MessageConfigProvider from "@/components/MessageConfigProvider";
import { DuplicateProvider } from "@/contexts/DuplicateContext";
import I18nProviderWrapper from "@/Idev/helpers/I18nProviderWrapper";
import { LocaleProvider } from "@/contexts/LocaleContext";


import Cookies from "js-cookie";
import CookieBanner from "@/Idev/components/CookiesBanner/cookiesBanner";

declare global {
  interface Window {
    _paq?: any[];
  }
}

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {

  const [queryClient] = useState(() => new QueryClient());

  useEffect(() => {
    const consent = Cookies.get("cookie_consent");
    const analyticsCookie = Cookies.get("matomo_analytics");
    if (consent !== "accepted" || analyticsCookie !== "true") return;
    if (document.getElementById("matomo-script")) return;
    const _paq = ((window as any)._paq = (window as any)._paq || []);
    _paq.push(["trackPageView"]);
    _paq.push(["enableLinkTracking"]);
    _paq.push(["enableHeartBeatTimer", 60]);
    _paq.push(["enablePerformanceTracking"]);
    _paq.push(["setTrackerUrl", `${process.env.NEXT_PUBLIC_MATOMO_URL}matomo.php`]);
    _paq.push(["setSiteId", process.env.NEXT_PUBLIC_MATOMO_SITE_ID]);
    const g = document.createElement("script");
    g.id = "matomo-script";
    g.async = true;
    g.src = `${process.env.NEXT_PUBLIC_MATOMO_URL}matomo.js`;
    document.head.appendChild(g);
  }, []);

  return (
    <html lang="fr">
      <head>
        <link rel="icon" href="/assets/images/favicon.ico" />
        <link rel="icon" type="image/png" href="/assets/images/favicon.png" />
        <title>PDAD</title>
      </head>
      <body className="bodyContent">
        <ConfigProvider
          locale={frFR}
          theme={{
            token: {
              controlHeight: 40,
              fontSizeHeading1: 30,
              fontSizeHeading2: 24,
              fontSizeHeading3: 22,
              fontSizeHeading4: 20,
              fontSizeHeading5: 18,
              colorTextHeading: '#351f65',
              fontFamily: "Indivisible",
            },
            components: {
              Input: {
                inputFontSize: 14,
              },
              Card: {
                bodyPadding: 10
              },
              Button: {
                colorPrimary: "#351f65",
                colorPrimaryHover: "#00a6e2",
                colorPrimaryActive: "#00a6e2",
                controlHeight: 40,
                fontWeight: 500,
                fontSize: 17
              }
            }
          }}
        >
          <LocaleProvider>
            <I18nProviderWrapper>
              <App>
                <AuthProvider>
                  <DuplicateProvider>
                    <GlobalVarsProvider>
                      <QueryClientProvider client={queryClient}>
                        <AppPageMeta />

                        <NotificationProvider>
                          <MessageConfigProvider />
                          <CookieBanner />
                          {children}
                        </NotificationProvider>
                      </QueryClientProvider>
                    </GlobalVarsProvider>
                  </DuplicateProvider>
                </AuthProvider>
              </App>
            </I18nProviderWrapper>
          </LocaleProvider>
        </ConfigProvider>
      </body>
    </html>
  );
}
