'use client';

import ListTypeDocument from  "@/modules/dashboard/admin/typeDocument/listTypeDocument";
import { useRoleGuard } from "@/Idev/helpers/commun";
import { admin } from "@/Idev/constants/AppConst";
import { useParams } from "next/navigation";

const ListtypeDocument = () => {
  useRoleGuard([admin]);
      const { id } = useParams();
 
  return (
    <ListTypeDocument cohortId={id as string}  />
  )
}

export default ListtypeDocument;