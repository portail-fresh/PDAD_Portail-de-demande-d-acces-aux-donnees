"use client";

import EspaceDocumentaire from "@/modules/dashboard/projects/espaceDocumentaire/espaceDocumentaire";
import { useParams } from "next/navigation";

const CohorteEspaceDocumentaire = () => {
    const params = useParams();
  // Normalize the param:
  const id = Array.isArray(params?.id) ? params.id[0] : params?.id;
  return (
    <EspaceDocumentaire  cohorteId={id || undefined}/>
  );
};

export default CohorteEspaceDocumentaire;
