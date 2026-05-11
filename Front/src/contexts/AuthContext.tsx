import { createContext, useContext, useEffect, useMemo, useState } from "react";
import { getUserInfo } from "@/services/user";
import { usePathname, useRouter } from "next/navigation";
import { registerSetSessionExpired } from "@/Idev/services/sessionManager";

// Type utilisateur
type User = {
  id: string;
  roles: string[];
  firstname: string;
  lastname: string;
  email: string;
  userProfile: any;
  isActiveAdmin: boolean;
};

interface AuthContextType {
  user: User | null;
  setUser: (user: User | null) => void;
  role: string[];
  setRole: (role: string[]) => void;
  isLoading: boolean;
  logout: () => void;
  refreshUser: () => Promise<void>;
  sessionExpired: boolean;
  setSessionExpired: (value: boolean) => void;
}

export const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used within an AuthProvider");
  }
  return context;
};

export function AuthProvider({ children }: Readonly<{ children: React.ReactNode }>) {
  const [user, setUser] = useState<User | null>(null);
  const [role, setRole] = useState<string[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const router = useRouter();
  const pathname = usePathname();
  const [sessionExpired, setSessionExpired] = useState(false);


  useEffect(() => {
    const initAuth = async () => {
      const token = typeof window !== 'undefined' && localStorage.getItem("token");
      if (token) {
        if (pathname === "/signin") {
          router.replace("/dashboard/projects");
          return;
        }
        try {
          const userData = await getUserInfo();
          setUser(userData);
          setRole(userData.roles || []);
        } catch (error) {
          logout();
        }
      }
      setIsLoading(false);
    };

    initAuth();
    registerSetSessionExpired(setSessionExpired);

  }, [router, pathname]);


  const refreshUser = async () => {
    const token = typeof window !== 'undefined' && localStorage.getItem("token");
    if (token) {
      try {
        const userData = await getUserInfo();
        setUser(userData);
        setRole(userData.roles || []);
      } catch (error) {
        logout();
      }
    }
  };

  const logout = () => {
    localStorage.removeItem("token");
    setUser(null);
    setRole([]);
    router.push("/signin");
  };

  const value: AuthContextType = useMemo(() => ({
    user,
    setUser,
    role,
    setRole,
    isLoading,
    logout,
    refreshUser,
    sessionExpired,
    setSessionExpired,
  }), [user, setUser, role, setRole, isLoading, logout]);

  return <AuthContext.Provider value={value}>{!isLoading && children}</AuthContext.Provider>;
}