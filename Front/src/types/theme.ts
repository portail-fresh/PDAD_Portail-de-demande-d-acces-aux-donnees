
interface Theme {
  id?: number;
  name: string;
  description: string;
}
interface AddThemeModalProps {
  visible: boolean;
  onClose: () => void;
  themeToEdit?: Theme | null;
  cohorteId?: string;
}
interface DeleteConfirmationProps {
  visible: boolean;
  onCancel: () => void;
  themeToDelete?: any;
}
