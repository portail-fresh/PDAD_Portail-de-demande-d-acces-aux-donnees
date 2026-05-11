'use client';

import Listadmins from "@/modules/dashboard/superAdmin/gestionAdmin/listAdmins";
import { useRoleGuard } from "@/Idev/helpers/commun";
import { superadmin } from "@/Idev/constants/AppConst";

const ListAdmins = () => {
  useRoleGuard([superadmin]);
  
  return (
    <Listadmins />
  )
}

export default ListAdmins;