import { useAuth } from "@/contexts/AuthContext";
import { notFound } from "next/navigation";
import { useEffect, useState } from "react";
export const useFormatName  = (firstName: string, lastName: string) => {
  const isTabletOrLess = useIsTabletOrLess(991)

  if (isTabletOrLess) {
    // Get the first letter of the first and last name (ignoring spaces)
    const firstInitial = firstName.trim().charAt(0).toUpperCase();
    const lastInitial = lastName.trim().charAt(0).toUpperCase();
    return `${firstInitial}.${lastInitial}.`;
  } else {
    return `${firstName} ${lastName}`;
  }
}

export function useIsTabletOrLess(breakpoint: number = 768): boolean {
  const [isTabletOrLess, setIsTabletOrLess] = useState(false);

  useEffect(() => {
    if (typeof window === "undefined") return;

    const mediaQuery = window.matchMedia(`(max-width: ${breakpoint}px)`);

    const updateMatch = () => setIsTabletOrLess(mediaQuery.matches);

    updateMatch();
    mediaQuery.addEventListener("change", updateMatch);
    return () => mediaQuery.removeEventListener("change", updateMatch);
  }, [breakpoint]);

  return isTabletOrLess;
}

export const useRoleGuard = (roles: string[], user?: any) => {
  const isAllowed = useUserRole(roles, user);

  if (!isAllowed) {
   notFound();
  }

  return true;
};

export const useUserRole = (roles: string[], passedUser?: any) => {
  const auth = useAuth();
  const user = passedUser ?? auth;

  if (!user?.user) return true;

  const userRoles = Array.isArray(user.role) ? user.role : [user.role];

  const hasRole = roles.some(role => userRoles.includes(role));

  return hasRole;
};


export const getUserRoleLabel = (role?: string[]): "isAdmin" | "isSuperAdmin" | "isOperator" | "isResearcher" | null => {

  if (role?.includes("ROLE_SUPERADMIN")) {
    return "isSuperAdmin";
  }

  if (role?.includes("ROLE_ADMIN") && !role.includes("ROLE_SUPERADMIN")&&!role.includes("ROLE_OPERATOR")) {
    return "isAdmin";
  }

  if (role?.includes("ROLE_OPERATOR") && !role.includes("ROLE_SUPERADMIN") && !role.includes("ROLE_ADMIN")) {
    return "isOperator";
  }
  if (
    !role?.includes("ROLE_OPERATOR") &&
    !role?.includes("ROLE_SUPERADMIN") &&
    !role?.includes("ROLE_ADMIN")
  ) {
    return "isResearcher";
  }

  return null;
};


 export const customizeRequiredMark = (label: React.ReactNode, { required }: { required: boolean }) => (
  <>
    {label}
    {required && <span className="error-text-inline">  *</span>}
  </>
);
