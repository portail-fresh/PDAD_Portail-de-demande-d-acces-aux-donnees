'use client';

import ThemesList from "@/modules/dashboard/admin/themes";
import { useRoleGuard } from "@/Idev/helpers/commun";
import { admin } from "@/Idev/constants/AppConst";
import { useParams } from "next/navigation";

const Themeslist = () => {
  useRoleGuard([admin]);
    const { id } = useParams();

  return (
    <ThemesList cohorteId={id as string} />
  )
}

export default Themeslist
