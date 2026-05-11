'use client';

import CommitteeList from "@/modules/dashboard/admin/committee/committeeList";
import { useRoleGuard } from "@/Idev/helpers/commun";
import { admin } from "@/Idev/constants/AppConst";
import { useParams } from "next/navigation";

const Group = () => {
  const {id} = useParams();
  useRoleGuard([admin]);
  
  return (
    <CommitteeList cohortId={id as string} />
  )
}

export default Group