"use client";

import { getLang, setLang as setGlobalLang } from "@/Idev/services/localeStore";
import { createContext, useContext, useState, useEffect, ReactNode } from "react";

type LocaleContextType = {
  locale: string;
  setLocale: (locale: string) => void;
};

const LocaleContext = createContext<LocaleContextType | undefined>(undefined);

export const LocaleProvider = ({ children }: { children: ReactNode }) => {
  const [locale, setLocaleState] = useState(getLang());

  useEffect(() => {
    const storedLocale = localStorage.getItem("lng");
    if (storedLocale) {
      setLocaleState(storedLocale);
    }
  }, []);

  const setLocale = (newLocale: string) => {
    localStorage.setItem("lng", newLocale);
    setLocaleState(newLocale);
    setGlobalLang(newLocale);
  };

  return (
    <LocaleContext.Provider value={{ locale, setLocale }}>
      {children}
    </LocaleContext.Provider>
  );
};

export const useLocale = () => {
  const context = useContext(LocaleContext);
  if (!context) throw new Error("useLocale must be used within LocaleProvider");
  return context;
};
