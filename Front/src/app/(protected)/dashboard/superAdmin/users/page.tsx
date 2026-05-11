'use client';

import { superadmin } from "@/Idev/constants/AppConst";
import { useRoleGuard } from "@/Idev/helpers/commun";
import UsersTabs from "@/modules/dashboard/superAdmin/users/userstabs";

const Listusers = () => {
  useRoleGuard([superadmin]);

  return (
   
      <UsersTabs />
    
  );
}

export default Listusers