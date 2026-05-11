interface ProjectDataProps {
  key: string,
  reference: string;
  createdAt: string,
  fullName: string,
  title: string,
  acronym: string,
  theme: string,
  bdd: string,
  status: string,
  colorStatus: string,
  statusKey: string,
  currentStep: number,
  cohortes: string,
  cohortId?: any
}

interface SoumisModalProps {
  visible: boolean;
  onCancel: () => void;
}

interface AssignModalProps {
  open: boolean;
  onClose: () => void;
  demande: ProjectDataProps | null;
}

interface MessagerieProps {
  isVisible: boolean;
  onClose: () => void;
  applicationId: string;
  currentStep?: any;
  profileId?: any;
}

interface ComplementDetailPopupProps {
  open: boolean
  onClose: () => void;
  applicationId?: string;
}
interface AddEvalModalProps {
  open: boolean
  onClose: () => void;
  applicationId: string;
}
interface AffectDecisionModalProps {
  descision: boolean
  open: boolean;
  onClose: () => void;
}
interface AddDemandeComplementModalProps {
  open: boolean;
  onClose: () => void;
  applicationId: string;
}
interface Avis {
  nom: string;
  date: string;
  commentaire: string;
}
interface FinalAvisStepsProps {
}

// ---------------------- TYPES formbuilder ----------------------
interface Comment {
  id: number;
  isResolved: boolean;
  createdBy: {
    id: number;
    name: string;
  };
  content: string;
  createdAt: string;
  resolved?: boolean;
  status: string;
}
interface PublicationField {
  reference: string;
  fieldType: string;
  fieldValue: any;
}

type OptionWithSubField = {
  value: any;
  label: string;
  subField?: Field;
};
interface Field {
  reference: string;
  placeholder?: string;
  type: string;
  label?: string;
  rules?: any[];
  col?: string;
  mode?: string;
  autoFillFromDoi?: boolean;
  action?: string;
  modalContent?: string;
  disabled?: any;
  dynamicContent?: string;
  linkedField?: string;
  defaultValue?: any;
  sendToHidden?: any;
  alwaysRequired?: any;
  roles?: any;
  fields?: Field[];
  panels?: Panel[];
  options?: OptionWithSubField[];
  displayCondition?: {
    field: string;
    operator: "==" | "!=";
    value: any;
  };
  itemLabel?: string;
  tooltip?: any | { fr: string; en: string };
  tooltipLink?: string;
  conditionalExtraContent?: {
    linkedField: string;
    conditions: Record<string, { fr: string; en: string }>;
  }[];
  alwaysVisibleContent1?: { fr: string; en: string };
  alwaysVisibleContent2?: { fr: string; en: string };
}

type BaseField = {
  reference: string;
  label?: string;
  col?: string;
  rules?: { required?: boolean; message?: string }[];
  defaultValue?: any;
  displayCondition?: {
    field: string;
    operator: "==" | "!=";
    value: any;
  };
};

type RepeaterField = BaseField & {
  type: "repeater";
  itemLabel?: string;
  fields: Field[];
};
interface Panel {
  reference: string;
  label?: string;
  fields?: Field[];
  type?: string;
}

type CollapseField = BaseField & { type: "collapse"; panels: Panel[] };
type ButtonSchema = {
  type: "submit" | "button";
  label: string;
  action: string;
  tooltip: string;
  roles?: string[];
  steps?: number[];
  otherCondition?: any;
};

type langue = {
  fr: string;
  en: string;
}

type FormSchema = {
  title: langue;
  description?: string;
  buttons: ButtonSchema[];
  fields: Field[];
};

type FormValues = Record<string, any>;
type Publication = { reference: string; fieldType: string; fieldValue: any };