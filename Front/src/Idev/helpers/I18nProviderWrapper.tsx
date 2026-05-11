'use client';
import { IntlProvider } from 'react-intl';
import frRaw from "../locales/fr.json";
import enRaw from "../locales/en.json";
import { useLocale } from '@/contexts/LocaleContext';

const messages = {
  fr: frRaw,
  en: enRaw
};

export default function I18nProviderWrapper({ children }: { children: React.ReactNode }) {
  const {locale} = useLocale()

  return (
    <IntlProvider locale={locale} messages={messages[locale as "fr" | "en"]}>
      {children}
    </IntlProvider>
  );
}
