// src/contexts/DuplicateContext.tsx
import { createContext, useContext, useState } from "react";

interface DuplicateContextType {
  duplicatedData: any;
  setDuplicatedData: (data: any) => void;
}

const DuplicateContext = createContext<DuplicateContextType | undefined>(undefined);

export const DuplicateProvider = ({ children }: { children: React.ReactNode }) => {
  const [duplicatedData, setDuplicatedData] = useState<any>(null);

  return (
    <DuplicateContext.Provider value={{ duplicatedData, setDuplicatedData }}>
      {children}
    </DuplicateContext.Provider>
  );
};

export const useDuplicate = () => {
  const context = useContext(DuplicateContext);
  if (!context) {
    throw new Error("useDuplicate must be used within a DuplicateProvider");
  }
  return context;
};
