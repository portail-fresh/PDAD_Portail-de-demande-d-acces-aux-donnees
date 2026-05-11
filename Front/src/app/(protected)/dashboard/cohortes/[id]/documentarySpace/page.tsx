"use client";

import EspaceDocumentaire from "@/modules/dashboard/projects/espaceDocumentaire/espaceDocumentaire";
import { useRoleGuard } from "@/Idev/helpers/commun";
import { superadmin } from "@/Idev/constants/AppConst";

const CohorteEspaceDocumentaire = () => {
  useRoleGuard([superadmin]);

  return (
    <EspaceDocumentaire />
  );
};

export default CohorteEspaceDocumentaire;