'use client';

import UsersList from "@/modules/dashboard/admin/users/usersList";
import { useRoleGuard } from "@/Idev/helpers/commun";
import { admin } from "@/Idev/constants/AppConst";
import { useParams } from "next/navigation";

const Userslist = () => {
  useRoleGuard([admin]);
const { id } = useParams();
  return (
    <UsersList cohortId={id as string} />
  )
}

export default Userslist