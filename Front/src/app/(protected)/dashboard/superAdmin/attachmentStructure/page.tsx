'use client';

import ListStructureRattachement from "@/modules/dashboard/superAdmin/StructureDeRatachement/listStructure";
import { useRoleGuard } from "@/Idev/helpers/commun";
import { superadmin } from "@/Idev/constants/AppConst";

const ListstructureRattachement = () => {
  useRoleGuard([superadmin]);

  return (
    <ListStructureRattachement />
  )
}

export default ListstructureRattachement