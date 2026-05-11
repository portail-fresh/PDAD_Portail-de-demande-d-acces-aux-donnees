interface UtilisateurProps {
  id: number;
  firstname: string;
  lastname: string;
  email: string;
  committees: string[];
  affiliatedStructures: string[];
  active: boolean;
  userProfileId : number;
}
interface AddOperatorModalProps {
  visible: boolean;
  onClose: () => void;
  operatorToEdit?: any | null;
  cohortId?: string;
}
interface Admin {
  id: number;
  firstname: string;
  lastname: string;
  email: string;
  cohorts: {
    id: number;
    name: string;
  }[];
}

interface Categorie {
  id?: number;
  name: string;
  description: string;
}
