interface Comite {
  id: number;
  name: string;
  description: string;
  users: {
    id: number; firstname: string, lastname: string,
  }
}

interface AddComiteModalProps {
  visible: boolean;
  onClose: () => void;
  groupToEdit?: any | null;
  cohortId?: string;
}

interface DeleteConfirmationProps {
  visible: boolean;
  onCancel: () => void;
  comiteToDelete: any
}

interface AssignOperatorProps {
  visible: boolean;
  onCancel: () => void;
  comiteToAssign?: any;
  listoperator?: any
}
