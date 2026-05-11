import { createContext, useContext, useState } from 'react';

interface GlobalVarsContextType {
  currentStep: number;
  setCurrentStep: (step: number) => void;
  userRole: string | null,
  setUserRole: (role: string | null) => void;
  tokenReset: string | null;
  setTokenReset: (token: string | null) => void;
}

const GlobalVarsContext = createContext<GlobalVarsContextType | undefined>(undefined);


export function useGlobalVars() {
  const context = useContext(GlobalVarsContext);
  if (!context) {
    throw new Error("useGlobalVars must be used inside a GlobalVarsProvider");
  }
  return context;
}

export function GlobalVarsProvider({ children }: { children: React.ReactNode }) {
  const [currentStep, setCurrentStep] = useState<number>(0);
  const [userRole, setUserRole] = useState<string | null>("chercheur");
  const [tokenReset, setTokenReset] = useState<string | null>("");

  const value = { currentStep, setCurrentStep, userRole, setUserRole, tokenReset, setTokenReset };
  return (
    <GlobalVarsContext.Provider value={value}>
      {children}
    </GlobalVarsContext.Provider>
  );
}