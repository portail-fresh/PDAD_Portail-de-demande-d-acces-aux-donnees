"use client";

import { useEffect, useState } from "react";
import Cookies from "js-cookie";
import { Button, Collapse, Switch } from "antd";
import { useIntl } from "react-intl";
import Link from "next/link";

export default function CookieBanner() {
  const [showBanner, setShowBanner] = useState(false);
  const [analytics, setAnalytics] = useState(true);

  const intl = useIntl();

  useEffect(() => {
    const consent = Cookies.get("cookie_consent");
    const analyticsCookie = Cookies.get("matomo_analytics");
    if (!consent) {
      setShowBanner(true);
      return;
    }
    setAnalytics(analyticsCookie === "true");
    setShowBanner(false);
  }, []);

  const acceptCookies = () => {
    Cookies.set("cookie_consent", "accepted", { expires: 365 });
    Cookies.set("matomo_analytics", analytics ? "true" : "false", { expires: 365 });
    setShowBanner(false);
    window.location.reload();
  };

  const rejectCookies = () => {
    Cookies.set("cookie_consent", "rejected", { expires: 365 });
    Cookies.set("matomo_analytics", "false", { expires: 365 });
    setShowBanner(false);
  };

  if (!showBanner) return null;

  return (
    <div className="cookie-banner">
      <p className="cookie-banner__title">
        {intl.formatMessage({ id: "banner.cookie.title" })}
      </p>
      <div className="cookie-banner__settings">
        <Collapse
        className="mb-2"
            items={[
              {
                key: "Fonctional",
                label: (
                  <div className="cookie-banner__collapse-header d-flex gap-2">
                    <span>{intl.formatMessage({ id: "cookie.settings.functional" })}</span>
                    <div >
                      <span className="cookie-banner__settings-functional">{intl.formatMessage({ id: "cookie.settings.alwaysEnabled" })}</span>
                    </div>
                  </div>
                ),
                children: (
                  <div>
                    <p >{intl.formatMessage({ id: "cookie.functional.description" })}</p>
                  </div>
                ),
              },
            ]}
          />
          <Collapse
            items={[
              {
                key: "statistics",
                label: (
                  <div className="cookie-banner__collapse-header d-flex gap-2">
                    <span>{intl.formatMessage({ id: "cookie.settings.statistics" })}</span>

                    <div
                      role="button"
                      tabIndex={0}
                      onClick={(e) => e.stopPropagation()}
                      onKeyDown={(e) => {
                        if (e.key === "Enter" || e.key === " ") {
                          e.stopPropagation();
                        }
                      }}
                    >
                      <Switch
                        checked={analytics}
                        onChange={(checked) => {
                          setAnalytics(checked);
                        }}
                      />
                    </div>
                  </div>
                ),
                children: (
                  <div>
                    <p className="cookie-banner__settings-title">
                      {intl.formatMessage({ id: "cookie.stats.description" })}
                    </p>
                    <ul className="ps-3 m-0">
                      <li>{intl.formatMessage({ id: "cookie.stats.item1" })}</li>
                      <li>{intl.formatMessage({ id: "cookie.stats.item2" })}</li>
                      <li>{intl.formatMessage({ id: "cookie.stats.item3" })}</li>
                      <li>{intl.formatMessage({ id: "cookie.stats.item4" })}</li>
                      <li>{intl.formatMessage({ id: "cookie.stats.item5" })}</li>
                      <li>{intl.formatMessage({ id: "cookie.stats.item6" })}</li>
                      <li>{intl.formatMessage({ id: "cookie.stats.item7" })}</li>
                      <li>{intl.formatMessage({ id: "cookie.stats.item8" })}</li>
                    </ul>

                    <p className="mt-2 mb-0">
                      {intl.formatMessage({ id: "cookie.stats.noPersonalData" })}{" "}
                      <Link href="/termsOfUse#cookies-policy" target="_blank" className="fs-17 scroll-link">
                        {intl.formatMessage({ id: "cookie.stats.cookiesPolicyLink" })}
                      </Link>
                    </p>
                  </div>

                ),
              },
            ]}
          />
      </div>
      <div className="d-flex gap-2">
        <Button type="primary" onClick={acceptCookies}>
          {intl.formatMessage({ id: "banner.cookie.accept" })}
        </Button>
        <Button onClick={rejectCookies}>
          {intl.formatMessage({ id: "banner.cookie.refuse" })}
        </Button>
      </div>
    </div>
  );
}
