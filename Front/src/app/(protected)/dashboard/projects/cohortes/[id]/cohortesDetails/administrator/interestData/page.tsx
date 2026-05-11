'use client';

import ListCategorie from  "@/modules/dashboard/admin/donneesInterets/listCategorie";
import { useRoleGuard } from "@/Idev/helpers/commun";
import { admin } from "@/Idev/constants/AppConst";
import { useParams } from "next/navigation";

const Listcategorie = () => {
  useRoleGuard([admin]);
    const { id } = useParams();

  return (
    <ListCategorie cohorteId={id as string} />
  );
}

export default Listcategorie