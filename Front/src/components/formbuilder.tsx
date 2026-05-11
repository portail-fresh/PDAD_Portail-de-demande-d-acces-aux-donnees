import { useAuth } from "@/contexts/AuthContext";
import { useLocale } from '@/contexts/LocaleContext';
import Commentbox from "@/modules/dashboard/projects/CommentBox";
import AddEvalModal from "@/modules/dashboard/projects/modalActions/addEvalModal";
import DesicionModal from "@/modules/dashboard/projects/modalActions/decisionModal";
import DesicionRefusAcceptAdminModal from "@/modules/dashboard/projects/modalActions/desicionRefusAcceptAdminModal";
import { addAppliaction, applicationDetails, doiData, sendComments } from "@/services/application";
import { exportApplicationPDF } from "@/services/demande";
import { DeleteOutlined, InfoCircleOutlined, PlusOutlined, UploadOutlined } from "@ant-design/icons";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import React, { useEffect, useMemo, useRef, useState } from "react";
import "react-phone-input-2/lib/style.css";

import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { getCatList } from "@/services/categorie";
import { getThemeList } from "@/services/themes";
import {
  Badge,
  Button,
  Card,
  Checkbox,
  Collapse,
  DatePicker,
  Divider,
  Form,
  Input,
  message,
  Modal,
  Radio,
  Select,
  Tooltip,
  Typography,
  Upload,
} from "antd";
import { useForm } from "antd/es/form/Form";
import dayjs from "dayjs";
import dynamic from "next/dynamic";
import { useParams, usePathname, useRouter } from "next/navigation";
import { useIntl } from "react-intl";
import PhoneInput from "react-phone-input-2";
import { MAX_LENGHT_CKEDITOR } from "@/Idev/constants/AppConst";
import { getCohortList } from "@/services/cohorte";
import { downloadDocument } from "@/services/download";

const CkeditorComponent = dynamic(
  () => import("@/Idev/components/TextEditor/ckeditor"),
  { ssr: false }
);
const { Title } = Typography;

export interface AppComment {
  id?: number;
  content?: string;
  createdAt?: string;
  createdBy?: {
    id: number;
    name: string;
  };
  status?: "pending" | "sent" | "resolved";
  isResolved?: boolean;
}
function getValueByPath(obj: any, path: string) {
  if (!obj || !path) return undefined;
  const normalizedPath = path.replace(/\[(\d+)\]/g, ".$1");

  return normalizedPath.split(".").reduce((acc, key) => {
    if (acc === undefined || acc === null) return undefined;
    return acc[key];
  }, obj);
}

function shouldDisplayField(
  field: {
    displayCondition?:
    | { field: string; operator: "==" | "!="; value: any }
    | Array<{ field: string; operator: "==" | "!="; value: any }>
  },
  watchedValues: any,
  repeaterIndex?: number
): boolean {
  if (!field.displayCondition) return true;

  const conditions = Array.isArray(field.displayCondition)
    ? field.displayCondition
    : [field.displayCondition];

  return conditions.every(({ field: target, operator, value }) => {
    let resolvedTarget = target;

    if (repeaterIndex !== undefined) {
      resolvedTarget = target.replace("{index}", String(repeaterIndex));
    }

    const currentValue = getValueByPath(watchedValues, resolvedTarget);

    if (operator === "==") return currentValue === value;
    if (operator === "!=") return currentValue !== value;
    return true;
  });
}

function extractInitialValues(fields: Field[], lng: string = "fr"): FormValues {
  let result: FormValues = {};
  for (const field of fields) {
    if (field.type === "collapse") {
      for (const panel of field.panels || []) {
        result = { ...result, ...extractInitialValues(panel.fields || []) };
      }
    } else if (field.type === "repeater") {
      result[field.reference] = Array.isArray(field.defaultValue)
        ? field.defaultValue
        : [{}];
    } else if ("fields" in field && field.fields) {
      result = { ...result, ...extractInitialValues(field.fields) };
    } else if (field.defaultValue !== undefined) {
      result[field.reference] =
        field.defaultValue && typeof field.defaultValue === "object"
          ? field.defaultValue[lng] ?? ""
          : field.defaultValue;

    } else if (field.type === "select" && field.mode === "multiple") {
      result[field.reference] = field.defaultValue ?? [];
    }
  }
  return result;
}

function getIndexesForRepeaterFieldFromValues(
  values: FormValues,
  repeaterField: RepeaterField
): number[] {
  const indexes = new Set<number>();

  Object.keys(values).forEach((key) => {
    const match = key.match(/^(.+?)_(\d+)$/);
    if (match) {
      const [, baseRef, indexStr] = match;
      const index = parseInt(indexStr, 10);

      const isSubField = repeaterField.fields.some(
        (sub) => key === `${sub.reference}_${indexStr}`
    );

      if (isSubField) {
        indexes.add(index);
      }
    }
  });

  const sorted = Array.from(indexes).sort((a, b) => a - b);
  return sorted.length > 0 ? sorted : [0];
}

const translate = (data: any, lng = null) => {
  const { locale } = useLocale();
  let language = lng || locale;
  if (!data) return "";
  return typeof data === "object" ? data?.[language] ?? "" : String(data);
};

function isRepeaterField(field: Field): field is RepeaterField {
  return field.type === "repeater" && Array.isArray(field.fields);
}

const getFilteredRules = (field: any, currentStep: number | undefined, form: any) => {
  const intl = useIntl();
  const rulesFromSchema: any[] = Array.isArray(field.rules) ? field.rules.map((r: any) => ({ ...r })) : [];

  const isAlwaysRequired = !!field.alwaysRequired;
  const isStep2Required = currentStep === 2 && rulesFromSchema.some(r => r.required);
  const hasRequiredOneOf = currentStep === 2 && Array.isArray(field.requiredOneOf);

  const normalizedRules: any[] = [];

  if (hasRequiredOneOf) {
    rulesFromSchema.forEach(rule => {
      const newRule = { ...rule };
      if (newRule.message && typeof newRule.message === "object") {
        newRule.message = translate(newRule.message);
      }
      if (newRule.pattern && typeof newRule.pattern === "string") {
        try { newRule.pattern = new RegExp(newRule.pattern); } catch { delete newRule.pattern; }
      }
      delete newRule.required;
      normalizedRules.push(newRule);
    });

    normalizedRules.push({
      validator: async () => {
        if (!form) return Promise.resolve();

        const allValues = form.getFieldsValue(true);

        const isFilled = field.requiredOneOf.some((ref: string) => {
          const v = allValues[ref];
          return Array.isArray(v) ? v.length > 0 : !!v;
        });

        if (!isFilled) {
          return Promise.reject(
            new Error(intl.formatMessage({ id: "validation.requiredOneOf" }))
          );
        }

        return Promise.resolve();
      },
    });
  } else {
    rulesFromSchema.forEach(rule => {
      const newRule = { ...rule };
      if (rule.message && typeof rule.message === "object") {
        newRule.message = translate(rule.message);
      }
      if (rule.pattern && typeof rule.pattern === "string") {
        try { newRule.pattern = new RegExp(rule.pattern); } catch { delete newRule.pattern; }
      }
      if (isAlwaysRequired) newRule.required = true;
      else if (isStep2Required && rule.required) newRule.required = true;
      else newRule.required = false;

      normalizedRules.push(newRule);
    });

    if (normalizedRules.length === 0 && (isAlwaysRequired || isStep2Required)) {
      normalizedRules.push({
        required: true,
        message: translate({ fr: "Champ obligatoire", en: "Required field" }),
      });
    }
  }

  return normalizedRules;
};

const RepeaterField = ({
  field,
  form,
  values,
  isDisabledMode,
  data,
  watchedValues,
  setWatchedValues,
  fieldComments,
  setFieldComments,
  openField,
  setOpenField,
  mutateDoi,
  preventResetRef,
  mutateCategoryThemeOptions,
  currentStep,
  commonProps,
  locale,
  params,
  queryClient,
  localSchema,
  
}: {
  field: RepeaterField;
  form: any;
  values: FormValues;
  isDisabledMode?: boolean;
  data?: any;
  watchedValues: FormValues;
  setWatchedValues: React.Dispatch<React.SetStateAction<FormValues>>;
  fieldComments: Record<string, AppComment[]>;
  setFieldComments: React.Dispatch<
  React.SetStateAction<Record<string, AppComment[]>>>;
  openField: string | null;
  setOpenField: (id: string | null) => void;
  mutateDoi: any,
  preventResetRef: React.RefObject<boolean>
  mutateCategoryThemeOptions: any;
  currentStep?: number;
  commonProps?: any
  locale?: any,
  params?: any,
  queryClient?: any,
  localSchema?: any


}) => {

  const [items, setItems] = useState<number[]>(() =>
    getIndexesForRepeaterFieldFromValues(values, field)
  );

  useEffect(() => {
    setItems(getIndexesForRepeaterFieldFromValues(values, field));
  }, [values, field]);

const addItem = () => {
  setItems((prev) => {
    const maxIndex = prev.length > 0 ? Math.max(...prev) : -1;
      return [...prev, maxIndex + 1];
  });
};

const removeItem = (index: number) => {
    setItems((prev) => prev.filter((i) => i !== index));
  field.fields?.forEach((subField) => {
    const flatName = `${subField.reference}_${index}`;
    form.setFields([{ name: flatName, value: undefined }]);
  });
};

  const intl = useIntl();


  return (
    <div className="blocRepeater ">
      <p className="subSection">{translate(field.label)}</p>
      {items.map((index) => (
        <div key={index} className={`position-relative ${index > 0 ? "repeaterBlocStyle" : ""}`}>
          <div className="row">
            {field.fields?.map((subField) => {
              const originalReference = subField.reference;
              const clonedField = {
                ...subField,
                reference: `${originalReference}_${index}`,
              };

              return (
                <React.Fragment key={`${subField.reference}_${index}`}>
                  {renderField(
                    clonedField,
                    form,
                    data,
                    watchedValues,
                    setWatchedValues,
                    fieldComments,
                    setFieldComments,
                    openField,
                    setOpenField,
                    mutateDoi,
                    preventResetRef,
                    currentStep,
                    mutateCategoryThemeOptions,
                    locale,
                    params,
                    queryClient,
                    localSchema,
                    index
                    
                  )}
                </React.Fragment>
              );
            })}
          </div>

          {index > 0 && !isDisabledMode && (
            <div className="removeBlocIcon">
              <Tooltip title={intl.formatMessage({ id: "deleteModal.confirm" })}>
                <Button
                  danger
                  type="text"
                  icon={<DeleteOutlined />}
                  disabled={isDisabledMode}
                  onClick={() => removeItem(index)}
                />
              </Tooltip>
            </div>
          )}
        </div>
      ))
      }
      <Button icon={<PlusOutlined />} onClick={addItem} type="dashed" block disabled={isDisabledMode}>
        {translate(field.itemLabel) || "élément"}
      </Button>
    </div >
  );

};

function evaluateDisplayCondition(
  displayCondition: any,
  values: any,
  repeaterIndex?: number
): boolean {
  if (!displayCondition) return true;

  const conditions = Array.isArray(displayCondition)
    ? displayCondition
    : [displayCondition];

  return conditions.every((cond) => {
    const resolvedField =
      repeaterIndex !== undefined
        ? String(cond.field).replace("{index}", String(repeaterIndex))
        : cond.field;

    const currentValue = getValueByPath(values, resolvedField);

    switch (cond.operator) {
      case "==":
        return currentValue === cond.value;
      case "!=":
        return currentValue !== cond.value;
      case "in":
        return Array.isArray(cond.value) && cond.value.includes(currentValue);
      case "not in":
        return Array.isArray(cond.value) && !cond.value.includes(currentValue);
      default:
        return true;
    }
  });
}

function clearHiddenFields(fields: any[], values: any, form: any) {
  const updates: Record<string, any> = {};
  const allFormValues = form.getFieldsValue(true);

  const clearOne = (ref: string, fieldDef: any) => {
    updates[ref] =
      fieldDef.type === "select" && fieldDef.mode === "multiple" ? [] : "";

    if (fieldDef.type === "radio") {
      form.setFieldValue(ref, null);
    }

    if (fieldDef.type === "textarea" && (window as any).__CKEDITORS__?.[ref]) {
      (window as any).__CKEDITORS__[ref].setData("");
    }
  };

  const walk = (field: any, repeaterIndex?: number) => {
    const shouldDisplay = field.displayCondition
      ? evaluateDisplayCondition(field.displayCondition, values, repeaterIndex)
      : true;

    const effectiveRef =
      repeaterIndex !== undefined ? `${field.reference}_${repeaterIndex}` : field.reference;

    if (field.displayCondition && !shouldDisplay) {
      clearOne(effectiveRef, field);

      if (repeaterIndex === undefined) {
        Object.keys(allFormValues)
          .filter((k) => k.startsWith(field.reference + "_"))
          .forEach((k) => {
            updates[k] =
              field.type === "select" && field.mode === "multiple" ? [] : "";
          });
      }
    }

    if (field.type === "repeater" && field.fields) {
      const indexes = getIndexesForRepeaterFieldFromValues(allFormValues, field);

      indexes.forEach((idx) => {
        field.fields.forEach((sf: any) => walk(sf, idx));
      });

      return;
    }

    if (field.fields) field.fields.forEach((f: any) => walk(f, repeaterIndex));
    if (field.subField) walk(field.subField, repeaterIndex);

    if (field.collapse?.fields) {
      field.collapse.fields.forEach((f: any) => walk(f, repeaterIndex));
    }

    if (field.panels) {
      field.panels.forEach((panel: any) => {
        panel.fields?.forEach((f: any) => walk(f, repeaterIndex));
      });
    }

    if (field.children) field.children.forEach((f: any) => walk(f, repeaterIndex));
  };

  fields.forEach((f) => walk(f));

  if (Object.keys(updates).length > 0) {
    form.setFieldsValue(updates);
  }
}

const getAllFields = (schemaPart: any): any[] => {
  if (!schemaPart) return [];

  let result: any[] = [];

  // Champs directs
  if (Array.isArray(schemaPart)) {
    schemaPart.forEach((it) => (result = result.concat(getAllFields(it))));
  } else if (schemaPart.fields) {
    result = result.concat(schemaPart.fields);
    result = result.concat(getAllFields(schemaPart.fields));
  }

  // Panels
  if (schemaPart.panels) {
    schemaPart.panels.forEach((p: any) => {
      if (p.fields) result = result.concat(p.fields);
      result = result.concat(getAllFields(p));
    });
  }

  // Tabs
  if (schemaPart.tabs) {
    schemaPart.tabs.forEach((tab: any) => (result = result.concat(getAllFields(tab))));
  }

  // Collapse
  if (schemaPart.collapse) {
    schemaPart.collapse.forEach((c: any) => (result = result.concat(getAllFields(c))));
  }

  return result;
};

const renderField = (field: Field, form: any, data: any, watchedValues: FormValues,  setWatchedValues: React.Dispatch<React.SetStateAction<FormValues>>, fieldComments: Record<string, AppComment[]>,  setFieldComments: React.Dispatch<React.SetStateAction<Record<string, AppComment[]>>>, openField: string | null, setOpenField: (id: string | null) => void,
  mutateDoi: any,
  preventResetRef: React.RefObject<boolean>,
  currentStep?: any,
  mutateCategoryThemeOptions?: any,
  locale?: any,
  params?: any,
  queryClient?: any,
  localSchema?: any,
  repeaterIndex?: number,
  
): any | null => {

  if (!shouldDisplayField(field, watchedValues, repeaterIndex)) return null;
  const rules = getFilteredRules(field, currentStep, form)
  const commonProps = {
    label: (
      <>
        {translate(field.label)}
        {field.tooltip && (
          <Tooltip
            styles={{ root: { maxWidth: 600, fontSize: "14px", padding: "16px" } }}
            title={
              <div
                dangerouslySetInnerHTML={{ __html: translate(field.tooltip) }}
                title=""
              />
            }
          >
            <InfoCircleOutlined
              className="info-icon"
            />
          </Tooltip>
        )}
      </>
    ),
    Tooltip: field.tooltip,
    className: "col-md-12",
  };

  const isDisabledMode = ["submitted", "under_review", "rejected", "approved", "data_accessible", "data_transmitted"].includes(data?.statusKey) || (data?.statusKey === "new" && data?.isDraft === false) || (data?.isOwner === false);
  const inputDisabled =
    field.disabled ||
    isDisabledMode


  function formatOrcid(input: string = ""): string {
    const clean = input.replace(/[^0-9Xx]/g, "").toUpperCase();
    const blocks = [
      clean.slice(0, 4),
      clean.slice(4, 8),
      clean.slice(8, 12),
      clean.slice(12, 16),
    ].filter(Boolean);
    return blocks.join("-").replace(/-$/, "");
  }

  if (isRepeaterField(field)) {
    return (
      <RepeaterField
        key={field.reference}
        field={field}
        form={form}
        values={watchedValues}
        isDisabledMode={isDisabledMode}
        data={data}
        watchedValues={watchedValues}
        setWatchedValues={setWatchedValues}
        fieldComments={fieldComments}
        setFieldComments={setFieldComments}
        openField={openField}
        setOpenField={setOpenField}
        mutateDoi={mutateDoi}
        mutateCategoryThemeOptions={mutateCategoryThemeOptions}
        currentStep={currentStep}
        commonProps={commonProps}
        locale={locale}
        params={params}
        queryClient={queryClient}
        localSchema={localSchema}
        preventResetRef={preventResetRef!}
      />
    );
  }

  if (field.type === "button") {
    const handleButtonClick = () => {
      switch (field.action) {
        case "emptyfields":
          form.setFieldsValue({
            porter_lastname: "",
            porter_firstname: "",
            porter_function: "",
            porter_adress: undefined,
            porter_phone: undefined,
            porter_email: undefined,
            porter_institution: undefined,
            porter_laboratory: undefined,
            porter_orcid: undefined,
          });
          break;

        default:
          console.warn(`Action inconnue: ${field.action}`);
      }
    };
    return (
      <div key={field.reference} className={`d-flex justify-content-end align-items-center ${field.col}`}>
        <Button
          type="primary"
          disabled={isDisabledMode}
          onClick={handleButtonClick}
        >
          {translate(field.label)}
        </Button>
      </div>
    );
  }

  if (field.type === "buttonModal" && field.dynamicContent && field.linkedField) {
    const dynamicValue = watchedValues?.[field.linkedField];

    let extraContents: string[] = [];
    if (Array.isArray(field.conditionalExtraContent)) {
      field.conditionalExtraContent.forEach(extra => {
        const watchedValue = watchedValues?.[extra.linkedField];
        const match = extra.conditions?.[String(watchedValue)];
        if (match) extraContents.push(translate(match));
      });
    }

    const specificContentConfig =
      dynamicValue && dynamicValue !== "standard"
        ? field.dynamicContent?.[dynamicValue]
        : null;

    const hasOtherInfo = Boolean(specificContentConfig || extraContents.length > 0);

    const guardMessage =
      locale === "fr"
        ? "Merci de compléter votre demande pour utiliser cette fonction"
        : "Please complete your request to use this feature";

    return (
      <div key={field.reference} className={`d-flex justify-content-end ${field.col}`}>
        <Button type="primary" onClick={() => setOpenField(field.reference)}>
          {translate(field.label)}
        </Button>

        <Modal
          className="w-100"
          open={openField === field.reference}
          onCancel={() => setOpenField(null)}
          footer={null}
          title={translate(field.label)}
          maskClosable={true}
          closable={true}
        >
          {!hasOtherInfo && (
            <div className="mb-3">
              <p dangerouslySetInnerHTML={{ __html: guardMessage }} />
            </div>
          )}

          {field.alwaysVisibleContent1 && (
            <div className="mb-3">
              <p
                dangerouslySetInnerHTML={{
                  __html: translate(field.alwaysVisibleContent1),
                }}
              />
            </div>
          )}

          {specificContentConfig && (
            <div className="mb-3">
              <p
                dangerouslySetInnerHTML={{
                  __html: translate(specificContentConfig),
                }}
              />
            </div>
          )}

          {extraContents.map((txt, i) => {
            const plainText = txt.replace(/<[^>]+>/g, "").trim();
            const startsWithAttention =
              plainText.toLowerCase().startsWith("attention") ||
              plainText.toLowerCase().startsWith("warning");

            return startsWithAttention ? (
              <div key={i} className="mt-3 alert alert-warning">
                <p dangerouslySetInnerHTML={{ __html: txt }} />
              </div>
            ) : (
              <div key={i} className="mt-3">
                <p dangerouslySetInnerHTML={{ __html: txt }} />
              </div>
            );
          })}

          {field.alwaysVisibleContent2 && (
            <div className="mb-3">
              <p
                dangerouslySetInnerHTML={{
                  __html: translate(field.alwaysVisibleContent2),
                }}
              />
            </div>
          )}
        </Modal>
      </div>
    );
  }


  if (field.type === "title") {
    return (
      <>
        <div key={field.reference} className={field.col}>
          <span >
            {translate(field.label)}
          </span>
          {field.tooltip && (
            <Tooltip
              title={
                <div
                  dangerouslySetInnerHTML={{ __html: translate(field.tooltip) }}
                />
              }
            >
              <InfoCircleOutlined
                className="info-icon"
              />
            </Tooltip>
          )}
        </div>
      </>
    );
  }

  if (field.type === "checkbox") {
    return (
      <Form.Item key={field.reference} {...commonProps} rules={rules} name={field.reference} valuePropName="checked">
        <Checkbox disabled={field.disabled || isDisabledMode}>{translate(field.label)}</Checkbox>
      </Form.Item>
    );
  }

  if (field.type === "radio") {
    return (
      <Form.Item key={field.reference} {...commonProps} rules={rules} name={field.reference} >
        <Radio.Group disabled={field.disabled || isDisabledMode}
          onChange={(e) => {
            const newValues = {
              ...form.getFieldsValue(true),
              [field.reference]: e.target.value,
            };
            clearHiddenFields(localSchema.fields, newValues, form);
          }}>
          {field.options?.map((opt, idx) => (
            <span
              key={idx}
              className="inline-flex-center"
            >
              <Radio value={opt.value}>{translate(opt.label)}</Radio>
              {opt.subField && watchedValues?.[field.reference] === opt.value && (
                <div className="ms-1">
                  {renderField(
                    opt.subField,
                    form,
                    data,
                    watchedValues,
                    setWatchedValues,
                    fieldComments,
                    setFieldComments,
                    openField,
                    setOpenField,
                    mutateDoi,
                    preventResetRef,
                    currentStep,
                    mutateCategoryThemeOptions,
                    locale,
                    params,
                    queryClient,
                    localSchema
                  )
                  }
                </div>
              )}
            </span>
          ))}
        </Radio.Group>
      </Form.Item>
    );
  }

  const projectId = params?.slug;

  const normalizeValue = (val: any) => {
    if (Array.isArray(val)) return val.join(", ");
    return val ?? "";
  };

  const autoFillDoiFields = (res: any, reference: string, form: any) => {
    if (!res?.data) return;

    const { title, authorsString, publisher, type } = res.data;
    const indexMatch = reference.match(/_(\d+)$/);
    const indexSuffix = indexMatch ? `_${indexMatch[1]}` : "";

    const basePrefix = reference.replace(/_doi.*/, "")
      .replace(/membre$/, "member");
    const mapping = {
      name: title,
      author: authorsString,
      journal: publisher,
      publisher: publisher,
      type: type,
    };

    const updatedValues = Object.entries(mapping).reduce(
      (acc, [key, value]) => {
        acc[`${basePrefix}_doi_${key}${indexSuffix}`] = normalizeValue(value);
        return acc;
      },
      {} as any
    );

    form.setFieldsValue(updatedValues);
  };

  const can_resolve = data?.actions?.can_resolve;
  const hasMatchingOption = (input: string) => {
    if (!input) return true;

    return field.options?.some(opt => {
      const label = opt.label;

      return label.toLowerCase().includes(input.toLowerCase());
    });
  };

  const selectAutreOption = (field: any, form: any, setWatchedValues: (values: any) => void) => {
    const match = field.reference.match(/_(\d+)$/);
    const index = match ? match[1] : null;

    const baseRef = field.reference.replace(/_\d+$/, "");
    const hiddenRef = index ? `${baseRef}_hidden_${index}` : `${baseRef}_hidden`;
    const otherRef = index ? `${baseRef}_other_${index}` : `${baseRef}_other`;

    const lastSearch = form.__lastSelectSearch?.[field.reference] || "";

    form.setFieldsValue({
      [field.reference]: "autre",
      ...(lastSearch ? { [hiddenRef]: lastSearch, [otherRef]: lastSearch } : {}),
    });

    setWatchedValues(form.getFieldsValue(true));

    setTimeout(() => {
      form.__selectRefs?.[field.reference]?.blur?.();
    }, 0);
  };

  return (
    <div className={`d-flex position-relative ${field.col} ${field.type === "hidden" ? "d-none" : ""}`}>
      <Form.Item key={field.reference} {...commonProps} rules={rules} name={field.reference} validateTrigger={["onBlur", "onChange"]} preserve={true}
        valuePropName={field.type === "file" ? "fileList" : undefined}
        getValueFromEvent={
          field.type === "file"
            ? (e) => e?.fileList
            : undefined
        }>
        {field.type === "hidden" &&
          <Input type="hidden" id={field.reference} />
        }
        {(field.type === "text" || field.type === "email") && (
          <Input
            type={
              field.type === "email"
                ? "email"
                : field.reference.includes("phone")
                  ? "tel"
                  : "text"
            }
            placeholder={field.placeholder ? field.placeholder : translate(field.label)}
            id={field.reference}
            style={{
              fontWeight: (field.disabled || isDisabledMode) ? 'bold' : 'normal'
            }}
            disabled={inputDisabled}
            onChange={(e) => {
              let value = e.target.value;
              if (field.reference && field.reference.includes("orcid")) {
                value = formatOrcid(value);
              }
            }}

            onBlur={() => {
              if (field.autoFillFromDoi) {
                const doiValue = form.getFieldValue(field.reference)?.trim();
                if (!doiValue) {
                  const indexMatch = field.reference.match(/_(\d+)$/);
                  const indexSuffix = indexMatch ? `_${indexMatch[1]}` : "";
                  const basePrefix = field.reference.replace(/_doi.*/, "").replace(/membre$/, "member");

                  const fieldsToClear = ["name", "author", "journal", "publisher", "type"];
                  const resetObj: Record<string, any> = {};

                  fieldsToClear.forEach((key) => {
                    resetObj[`${basePrefix}_doi_${key}${indexSuffix}`] = "";
                  });

                  form.setFieldsValue(resetObj);
                  return;
                }

                mutateDoi(
                  { doi: doiValue },
                  {
                    onSuccess: (res: any) => {
                      autoFillDoiFields(res, field.reference, form);
                    },
                  }
                );

              }
            }}
          />
        )}

        {field.type === "tel" && <PhoneInput
          disabled={field.disabled || isDisabledMode}
          country={"fr"}
          value={form.getFieldValue(field.reference)}
          onChange={(value) =>
            form.setFieldsValue({ [field.reference]: value })
          }
          inputStyle={{ width: "100%" }}
          placeholder="+33 6 99 99 99 99"
        />}

        {field.type === "date" && <DatePicker format="DD/MM/YYYY" disabled={field.disabled || isDisabledMode} className="w_100" />}

        {field.type === "textarea" && (
            <CkeditorComponent
              maxLength={MAX_LENGHT_CKEDITOR}
              disabled={field.disabled || isDisabledMode}
              value={form.getFieldValue(field.reference) || ""}
              onChange={(val: string) => {
                form.setFieldValue(field.reference, val);
              }}
              showToolbar={true}
            />
          )}
        {field.type === "select" && (
          <Select
            ref={(node) => {
              if (!node) return;
              (form as any).__selectRefs = {
                ...(form as any).__selectRefs,
                [field.reference]: node,
              };
            }}
            mode={field.mode as "multiple" | "tags" | undefined}
            placeholder={translate(field.label)}
            disabled={field.disabled || isDisabledMode}
            showSearch
            allowClear
            className="w_100"
            onSearch={(inputValue) => {
              if (
                field.reference === "responsible_processing_name" ||
                field.reference.startsWith("sub_contractors_name_")
              ) {
                (form as any).__lastSelectSearch = {
                  ...(form as any).__lastSelectSearch,
                  [field.reference]: inputValue,
                };
              }

              if (
                field.reference === "responsible_processing_name" &&
                inputValue &&
                !hasMatchingOption(inputValue)
              ) {
                const match = field.reference.match(/_(\d+)$/);
                const index = match ? match[1] : null;

                const baseRef = field.reference.replace(/_\d+$/, "");
                const hiddenRef = index ? `${baseRef}_hidden_${index}` : `${baseRef}_hidden`;
                const otherRef = index ? `${baseRef}_other_${index}` : `${baseRef}_other`;

                form.setFieldsValue({
                  [field.reference]: "autre",
                  [hiddenRef]: inputValue,
                  [otherRef]: inputValue,
                });

                setWatchedValues(form.getFieldsValue(true));
              }

              if (
                field.reference.startsWith("sub_contractors_name_") &&
                inputValue &&
                !hasMatchingOption(inputValue)
              ) {
                const match = field.reference.match(/_(\d+)$/);
                const index = match ? match[1] : null;

                const baseRef = field.reference.replace(/_\d+$/, "");
                const hiddenRef = index ? `${baseRef}_hidden_${index}` : `${baseRef}_hidden`;
                const otherRef = index ? `${baseRef}_other_${index}` : `${baseRef}_other`;

                form.setFieldsValue({
                  [field.reference]: "autre",
                  [hiddenRef]: inputValue,
                  [otherRef]: inputValue,
                });

                setWatchedValues(form.getFieldsValue(true));
              }
            }}
            onChange={(value, option) => {
              if (field.reference === "choice_data_base" && value) {
                mutateCategoryThemeOptions(
                  { idCohorte: value },
                  {
                    onSuccess: () => {
                      form.setFieldsValue({ variables_interest_input: undefined });
                      form.setFieldsValue({ project_theme: undefined });
                    },
                  }
                );
              }

              if (!form.isFieldsTouched([field.reference], false)) return;

              const match = field.reference.match(/_(\d+)$/);
              const index = match ? match[1] : null;

              const baseRef = field.reference.replace(/_\d+$/, "");
              const hiddenRef = index ? `${baseRef}_hidden_${index}` : `${baseRef}_hidden`;
              const otherRef = index ? `${baseRef}_other_${index}` : `${baseRef}_other`;

              const selectedOption = field.options?.find((opt) => opt.value === value);
              const selectedLabel =
                typeof selectedOption?.label === "string"
                  ? selectedOption.label
                  : selectedOption?.label || "";

              form.setFieldsValue({ [hiddenRef]: selectedLabel });

              if (value === "autre") {
                const currentOther = form.getFieldValue(otherRef);
                if (!currentOther) {
                  form.setFieldsValue({ [otherRef]: "" });
                }
              } else {
                form.setFieldsValue({ [otherRef]: "" });
              }
            }}
            filterOption={(input, option) => {
              const optValue = (option as any)?.value;
              if (optValue === "autre") return true;

              const label =
                typeof option?.children === "string"
                  ? option.children
                  : String(option?.children ?? "");

              return label.toLowerCase().includes(input.toLowerCase());
            }}
            dropdownRender={(menu) => {
              const isTarget =
                field.reference === "responsible_processing_name" ||
                field.reference.startsWith("sub_contractors_name_");

              if (!isTarget) return menu;

              const autreOpt = field.options?.find((o) => o.value === "autre");
              const autreLabel = autreOpt ? translate(autreOpt.label) : "Autre";

              const isSelected = form.getFieldValue(field.reference) === "autre";

              return (
                <div>
                  <div className="stickyheader">
                    <div
                      role="button"
                      tabIndex={0}
                      onMouseDown={(e) => e.preventDefault()}
                      onClick={() => {
                        selectAutreOption(field, form, setWatchedValues);
                      }}
                      onKeyDown={(e) => {
                        if (e.key === "Enter" || e.key === " ") {
                          e.preventDefault();
                          selectAutreOption(field, form, setWatchedValues);
                        }
                      }}
                      className={`itemRow ${isSelected ? "itemRowSelected" : ""}`}
                    >
                      {autreLabel}
                    </div>
                  </div>
                  {menu}
                </div>
              );
            }}
          >
            {
              (() => {
                const isTarget =
                  field.reference === "responsible_processing_name" ||
                  field.reference.startsWith("sub_contractors_name_");

                const autreOpt = field.options?.find((o) => o.value === "autre");
                const autreLabel = autreOpt ? translate(autreOpt.label) : "Autre";
                return (
                  <>
                    {isTarget && (
                      <Select.Option value="autre" className="d-none">
                        {autreLabel}
                      </Select.Option>
                    )}

                    {field.options
                      ?.filter((opt) => {
                        if (isTarget) return opt.value !== "autre";
                        return true;
                      })
                      .map((opt, idx) => (
                        <Select.Option key={idx} value={opt.value}>
                          {translate(opt.label)}
                        </Select.Option>
                      ))}
                  </>
                );
              })()
            }
          </Select>
        )}

        {field.type === "file" && (
          <Upload
            disabled={field.disabled || isDisabledMode}
            listType="text"
            maxCount={1}
            onChange={({ fileList: newFileList }) => {
              form.setFieldsValue({ [field.reference]: newFileList });
            }}
            onPreview={async (file: any) => {
              await downloadDocument({
                filePath: file.url.replace(process.env.NEXT_APP_ASSETS, ""),
                originFileName: file.name,
              });
            }}
            defaultFileList={Array.isArray(form.getFieldValue(field.reference)) ? form.getFieldValue(field.reference) : []}
            showUploadList={{ showRemoveIcon: true }}
            beforeUpload={() => false}>
            <Button icon={<UploadOutlined />}>Déposer fichier</Button>
          </Upload>
        )}
      </Form.Item>

      <div className="position-absolute top-0 end-0 zIndex-10">
        <Commentbox
          can_resolve={can_resolve}
          applicationId={Number(projectId)}
          applicationStatus={data?.statusKey}
          fieldId={field.reference}
          openField={openField}
          setOpenField={setOpenField}
          initialComments={
            (() => {
              const raw = fieldComments[field.reference];
              const comments = Array.isArray(raw) ? raw : [];
              return comments.map(c => ({
                ...c,
                status: c.status ?? "pending",
              }));
            })()
          }
          onCommentAdded={async (newComment: AppComment) => {
            const fieldRef = field.reference;
            //order to verify with the backk
            setFieldComments(prev => ({
              ...prev,
              [fieldRef]: [
                ...(prev[fieldRef] || []),
                {
                  ...newComment,
                  status: "pending",
                  isResolved: false,
                }
              ],
            }));
            const match = fieldRef.match(/_(\d+)$/);
            const index = match ? Number(match[1]) : null;
            if (index !== null && localSchema) {
              const allFields = getAllFields(localSchema);
              const repeaterField = allFields.find(
                (f: any) =>
                  f.type === "repeater" &&
                  f.fields?.some((sf: any) =>
                    fieldRef.startsWith(sf.reference + "_")
                  )
              );
              if (repeaterField?.fields) {
                const updates: Record<string, any> = {};
                repeaterField.fields.forEach((sub: any) => {
                  const ref = `${sub.reference}_${index}`;
                  if (form.getFieldValue(ref) === undefined) {
                    updates[ref] = ""; 
                  }
                });
                if (Object.keys(updates).length > 0) {
                  form.setFieldsValue(updates);
                }
              }
            }
            preventResetRef.current = true;
            const currentValues = form.getFieldsValue(true);
            await queryClient.invalidateQueries({
              queryKey: ["application-details", projectId],
              refetchType: "active",
            });
            form.setFieldsValue(currentValues);
            setTimeout(() => {
              preventResetRef.current = false;
            }, 300);
          }}
        />
      </div>
    </div>
  );
};

const renderPanel = (
  panel: Panel & { displayCondition?: Field["displayCondition"] },
  form: any,
  data: any,
  watchedValues: FormValues,
  setWatchedValues: React.Dispatch<React.SetStateAction<FormValues>>,
  fieldComments: Record<string, AppComment[]>,
  setFieldComments: React.Dispatch<
  React.SetStateAction<Record<string, AppComment[]>>>,
  openField: string | null,
  setOpenField: (id: string | null) => void,
  mutateDoi: any,
  preventResetRef: React.RefObject<boolean>,
  currentStep?: any,
  mutateCategoryThemeOptions?: any,
  locale?: any,
  params?: any,
  queryClient?: any,
  localSchema?: any,
  
): any | null => {
  if (panel.displayCondition && !shouldDisplayField(panel, watchedValues))
    return null;

  const content = (
    <div className="row">
      {panel.fields?.map((field) =>
        renderField(
          field,
          form,
          data,
          watchedValues,
          setWatchedValues,
          fieldComments,
          setFieldComments,
          openField,
          setOpenField,
          mutateDoi,
          preventResetRef as React.RefObject<boolean>,
          currentStep,
          mutateCategoryThemeOptions,
          locale,
          params,
          queryClient,
          localSchema
          
        )
      )}
    </div>
  );

  return translate(panel.label) ? (
    <>
      <Divider className="dividerCustom" orientation="left">
        {translate(panel.label)}
      </Divider>
      <Card
        key={panel.reference}
        className="custom-card-bg"
      >
        {content}
      </Card>
    </>
  ) : (
    <div key={panel.reference}>{content}</div>
  );
};

function extractFields(fields: Field[] = [], values: any, data: any): PublicationField[] {
  const result: PublicationField[] = [];

  for (const field of fields) {
    if (field.type === "collapse") {
      for (const panel of field.panels || []) {
        result.push(...extractFields(panel.fields || [], values, data));
      }
    } else if (isRepeaterField(field)) {
        const subFields = field.fields;
        const indexes = getIndexesForRepeaterFieldFromValues(values, field);

        indexes.forEach((index: number) => {
          subFields.forEach((sub) => {
            const ref = `${sub.reference}_${index}`;
            result.push({
              reference: ref,
              fieldType: sub.type,
              fieldValue: values[ref] ?? "",
            });
          });
        });
      }
    else if (field.type === "file") {
      const fileList = values?.[field.reference] ?? [];
      const hasNewFile = fileList[0]?.originFileObj ? true : false;
      const hasExistingFile = fileList[0]?.url ? true : false;
      const hasNofile = !!hasNewFile || !!hasExistingFile;
      result.push({
        reference: field.reference,
        fieldType: "file",
        fieldValue: hasNofile ? "document_variables_interest_file" : "",
      });
    }
    else if (field.type === "radio") {
      const selectedValue = values[field.reference];
      result.push({
        reference: field.reference,
        fieldType: "radio",
        fieldValue: selectedValue ?? "",
      });

      const selectedOption = field.options?.find(opt => opt.value === selectedValue);
      if (selectedOption?.subField) {
        const sub = selectedOption.subField;
        const subValue = values[sub.reference] ?? "";
        result.push({
          reference: sub.reference,
          fieldType: sub.type,
          fieldValue: subValue,
        });
      }
    }
    else if (field.type !== "title") {
      let fieldValue = values[field.reference] ?? "";

      if (field.type === "select" && Array.isArray(fieldValue)) {
        fieldValue = fieldValue.join(", ");
      }

      result.push({
        reference: field.reference,
        fieldType: `${field.type}`,
        fieldValue: fieldValue,
      });
    }
  }
  return result;
}

const transformValuesToPayload = (
  values: FormValues,
  schema: FormSchema,
  isDraft: boolean,
  id: number,
  data: any
): { publications: Publication[]; id: number; is_draft: boolean } => ({
  publications: extractFields(schema.fields, values, data),
  id,
  is_draft: isDraft,
});

const buildFormData = (
  payload: { publications: any[]; id: number; is_draft: boolean },
  watchedValues: FormValues,
  data: any
): FormData => {
  const formData = new FormData();
  const normalizedPublications = payload.publications.map((pub) => {
    if (pub.fieldType === "date" && pub.fieldValue) {
      return {
        ...pub,
        fieldValue: dayjs(pub.fieldValue).format("YYYY-MM-DD"),
      };
    }
    return pub;
  });

  formData.append("is_draft", payload.is_draft ? "true" : "false");
  formData.append("publications", JSON.stringify(normalizedPublications));
  formData.append("id", payload.id.toString());



  payload.publications.forEach((pub) => {
    if (pub.fieldType === "file" && pub.fieldValue) {
      const formFieldName = pub.reference;
      const apiFieldName = pub.fieldValue;

      const fileObj =
        watchedValues[formFieldName][0]?.originFileObj;

      if (watchedValues[formFieldName][0]?.id) {
        formData.append("document_duplicate_variables_interest_file", watchedValues[formFieldName][0]?.id);
      }

      if (fileObj) {
        formData.append(apiFieldName, fileObj);
      }
    }
  });
  return formData;
}

function normalizeCheckbox(value: any): boolean {
  return value === true || value === "1" || value === 1 || value === "true";
}

function getFullFileUrl(filePath: string): string {
  return `${process.env.NEXT_APP_ASSETS}${filePath}`;
}


const autoFillSelectsFromHidden = (
  values: Record<string, any>,
  schema: any,
  form: any
) => {
  if (!values) return;

  const updatedSelects: Record<string, any> = {};
  const allFields = getAllFields(schema);

  Object.keys(values).forEach((ref) => {
    const hiddenMatch = ref.match(/^(.*)_hidden(?:_(\d+))?$/);
    if (!hiddenMatch) return;

    const baseRef = hiddenMatch[1];
    const index = hiddenMatch[2];

    const hiddenLabel = values[ref];
    if (!hiddenLabel) return;

    const fieldSchema = allFields.find(f => f.reference === baseRef);
    if (!fieldSchema?.options) return;

    const matched = fieldSchema.options.find((opt: any) => {
      const label =
        typeof opt.label === "string"
          ? opt.label
          : opt.label?.fr || opt.label?.en;

      return label === hiddenLabel;
    });

    if (!matched) return;

    const selectRef = index !== undefined
      ? `${baseRef}_${index}`
      : baseRef;

    updatedSelects[selectRef] = matched.value;
  });

  if (Object.keys(updatedSelects).length > 0) {
    form.setFieldsValue(updatedSelects);
  }
};

function DynamicForm({
  schema,
  currentStep,
  mode = "create",
  defaultValues,
  isDuplicated
}: {
  schema: FormSchema;
  currentStep?: number;
  mode?: "create" | "edit";
  defaultValues?: Record<string, any>
  isDuplicated?: any
}) {
  const [lng, setLng] = useState("fr");
  const { locale } = useLocale();
  const preventResetRef = useRef(false);
  useEffect(() => {
    setLng(locale);
  }, [locale]);

  const [openField, setOpenField] = useState<string | null>(null);
  const [form] = useForm();
  const [formValues, setFormValues] = useState<FormValues>({});
  const queryClient = useQueryClient();
  const router = useRouter();
  const params = useParams();
  const projectId = params?.slug;
  const { role } = useAuth();

  const [decisionType, setDecisionType] = useState<boolean | null>(null);
  const [modalOpen, setModalOpen] = useState(false);
  const [fieldComments, setFieldComments] = useState<Record<string, AppComment[]>>({});

  const [showEvaluationModal, setShowEvaluationModal] = useState(false);
  const [desicionAdmin, setDesicionAdmin] = useState(false);
  const [PopupDesicion, setPopupDesicion] = useState(false);
  const [watchedValues, setWatchedValues] = useState<FormValues>({});
  const [localSchema, setLocalSchema] = useState(schema);

  useEffect(() => {
    if (schema) {
      setLocalSchema(schema)
    }
  }, [schema])

  const { data } = useQuery({
    queryKey: ["application-details", projectId],
    queryFn: () => applicationDetails(projectId),
    enabled: !!projectId,
  });

  const { mutate: sendPendingComments } = useMutation({
    mutationFn: (projectId: number) => sendComments(projectId),
    onSuccess: async (res) => {
      message.success(res?.message);
      preventResetRef.current = true;
      const currentValues = form.getFieldsValue(true);
      await queryClient.invalidateQueries({
        queryKey: ["application-details", projectId],
        refetchType: "active",
      });
      form.setFieldsValue(currentValues);
      setTimeout(() => {
        preventResetRef.current = false;
      }, 300);
        setLoadingAction(null);
      },
    onError: (err) => {
      message.error("");
    },
  });

  useEffect(() => {
    if (data) {
      const commentsMap: Record<string, AppComment[]> = {};
      Object.values(data).forEach((field: any) => {
        if (field && field.reference) {
          commentsMap[field.reference] = field.comments || [];
        }
      });
      setFieldComments(prev => {
        const merged = { ...prev };
        Object.entries(commentsMap).forEach(([ref, comments]) => {
          merged[ref] = comments;
        });
        return merged;
      });
    }
  }, [data]);

  const base64ToBlob = (base64: any, type = "application/pdf") => {
    const binary = atob(base64);
    const len = binary.length;
    const bytes = new Uint8Array(len);
    for (let i = 0; i < len; i++) bytes[i] = binary.charCodeAt(i);
    return new Blob([bytes], { type });
  };

  const exportPdfMutation = useMutation({
    mutationFn: (id: number) => exportApplicationPDF(id),
    onSuccess: (response) => {
      const filename = response.data.data.title || "export.pdf";
      const blob = base64ToBlob(response.data.data.pdf);

      const url = window.URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.setAttribute("download", filename);
      document.body.appendChild(link);
      link.click();
      link.remove();
    },
    onError: async (error: any) => {
      let message = intl.formatMessage({ id: "error.generic" });

      try {
        if (error.response?.data instanceof Blob) {
          const text = await error.response.data.text();
          const json = JSON.parse(text);
          message = json?.message || message;
        } else {
          message = error.response?.data?.message || message;
        }
      } catch (err) {
      }

      Modal.error({
        content: message,
      });
    }
  });

  const transformedApiValues = useMemo(() => {
    if (!data) return {};
    const values: Record<string, any> = {};
    const repeaterMap: Record<string, string[]> = {};
    Object.values(data).forEach((entry: any) => {
      if (!entry || typeof entry !== "object") return;
      const ref = entry.reference;
      if (!ref) return;
      const match = ref.match(/^(.+?)_(\d+)$/);
      if (match) {
        const [_, baseRef, index] = match;
        if (!repeaterMap[baseRef]) {
          repeaterMap[baseRef] = [];
        }
        repeaterMap[baseRef].push(ref);
      }

      let val = entry.fieldValue;
      if (entry?.fieldType === "repeater") {
        val = Array.isArray(val) ? val : [];
      }
      else if (entry?.fieldType === "checkbox") {
        values[ref] = normalizeCheckbox(val);
      }
      else if (entry?.fieldType === "radio") {
        if (entry.fieldValue === true || entry.fieldValue === "1" || entry.fieldValue === 1 || entry.fieldValue === "true") {
          values[ref] = normalizeCheckbox(val);
        } else { values[ref] = val; }
      }
      else if (entry?.fieldType === "date") {
        values[ref] = val ? dayjs(val, "YYYY-MM-DD") : null;
      }
      else if (entry?.fieldType === "file") {
        if (entry.documents && Array.isArray(entry.documents)) {

          const fileUrl = getFullFileUrl(entry.documents[0].filePath);

          values[ref] = entry.documents.map((doc: any, index: number) => ({
            uid: doc.id?.toString() || `${ref}_${index}`,
            name: doc.fileOrigin,
            status: 'done',
            url: fileUrl,
          }));
        } else {
          values[ref] = [];
        }
      }
      else if (entry.fieldType === "select") {
        const fieldSchema = schema.fields.find((f) => f.reference === ref);

        if (fieldSchema?.options) {
          const optById = fieldSchema.options.find((opt: any) => opt.value === val);

          if (optById) {
            values[ref] = optById.value;
          } else {
            const optByLabel = fieldSchema.options.find(
              (opt: any) => opt.label === val || opt.label === entry.label
            );

            if (optByLabel) {
              values[ref] = optByLabel.value;
            } else {
              values[ref] = val ?? null;
            }
          }
        } else {
          values[ref] = val ?? null;
        }
      }
      else {
        values[ref] = val;
      }
    });
    return values;

  }, [data, schema?.fields]);

  const mergedInitialValues = useMemo(() => {
    const defaults = extractInitialValues(schema.fields);
    if (!data) return defaults;

    const apiVals = transformedApiValues;
    const result: Record<string, any> = { ...defaults };

    Object.entries(apiVals).forEach(([key, val]) => {
      if (val !== undefined && val !== null) {
        result[key] = val;
      }
    });

    return result;
  }, [data, schema.fields, transformedApiValues]);


  useEffect(() => {
    if (mode !== "create") return;

    let valuesToApply: Record<string, any>;

    if (isDuplicated && defaultValues && Object.keys(defaultValues).length > 0) {
      valuesToApply = defaultValues;
    } else {
      valuesToApply = extractInitialValues(schema.fields);
    }

    form.setFieldsValue(valuesToApply);
    setWatchedValues(valuesToApply);

    if (isDuplicated) {
      autoFillSelectsFromHidden(
        valuesToApply,
        schema,
        form
      );
    }
  }, [mode, isDuplicated, defaultValues, schema.fields, form]);

  useEffect(() => {
    if (preventResetRef.current) return; 
    const isEditMode = mode === "edit";
    if (!isEditMode) return;

    const initialValues = mergedInitialValues || {};
    form.setFieldsValue(initialValues);
    setWatchedValues(form.getFieldsValue(true));

    const preselectedDbId = initialValues["choice_data_base"];
    if (preselectedDbId) {
      Promise.all([
        getCatList({ databaseId: preselectedDbId, compact: true }),
        getThemeList({ databaseId: preselectedDbId, compact: true }),
      ])
        .then(([categorieRes, themeRes]) => {
          setLocalSchema((prevSchema) => {
            const updatedFields = prevSchema.fields.map((field) => {
              if (field.reference === "expected_data" && field.panels) {
                const updatedPanels = field.panels.map((panel) => ({
                  ...panel,
                  fields: panel.fields?.map((f) =>
                    f.reference === "variables_interest_input"
                      ? { ...f, options: categorieRes }
                      : f
                  ) || [],
                }));
                return { ...field, panels: updatedPanels };
              }

              if (field.reference === "project_" && field.panels) {
                const updatedPanels = field.panels.map((panel) => ({
                  ...panel,
                  fields: panel.fields?.map((f) =>
                    f.reference === "project_theme"
                      ? { ...f, options: themeRes }
                      : f
                  ) || [],
                }));
                return { ...field, panels: updatedPanels };
              }

              return field;
            });

            return { ...prevSchema, fields: updatedFields };
          });
        })
        .catch(() => {
          message.error("Erreur lors du chargement des catégories et thèmes.");
        });
    }
  }, [mode, mergedInitialValues, form]);
  const hasInitializedEditSelectsRef = useRef(false);

  useEffect(() => {
    if (mode !== "edit") return;
    if (!transformedApiValues) return;
    if (hasInitializedEditSelectsRef.current) return;

    form.setFieldsValue(transformedApiValues);

    autoFillSelectsFromHidden(
      transformedApiValues,
      localSchema,
      form
    );

    hasInitializedEditSelectsRef.current = true;
  }, [mode, transformedApiValues]);


  const { mutate } = useMutation({
    mutationFn: ({ formdata }: any) => addAppliaction(formdata),
    onSuccess: (res: any, variables) => {
      message.success(res?.message);
      queryClient.invalidateQueries({ queryKey: ["application-details", projectId] });
      queryClient.invalidateQueries({ queryKey: ["projectList"] });
      if (!variables.isDraft) {
        router.push("/dashboard/projects");
      } else {
        const step = params?.step || 0;
        const id_application = params?.projectId || res?.id_application
        router.push(`/dashboard/projects/${id_application}/${step}`);
      }

      setLoadingAction(null);
      setShowConfirmModal(false);
    },
    onError: (err: any) => {
      message.error(err?.response?.data?.message || err?.message);
      setLoadingAction(null);
    },
  });

  const handleDesisionEligibilityAdmin = (isAccept: boolean) => {
    setDecisionType(isAccept);
    setModalOpen(true);
    setLoadingAction(null);
  };

  const handleDesisionAdmin = (des: boolean) => {
    setDesicionAdmin(des);
    setPopupDesicion(true);
    setLoadingAction(null);
  };

  const [activeKeys, setActiveKeys] = useState<string[]>([]);

  const renderCollapse = (
    collapseItem: CollapseField,
    form: any,
    data: any,
    watchedValues: FormValues,
    fieldComments: Record<string, AppComment[]>,
    openField: string | null,
    setOpenField: (id: string | null) => void,
    mutateDoi: any,
    preventResetRef: React.RefObject<boolean>,
    mutateCategoryThemeOptions: any,
    locale?: any,
    params?: any,
    queryClient?: any,
    localSchema?: any,
  ): any => {

    const unresolvedCount =
      collapseItem.panels?.reduce((count, panel) => {
        const panelCount =
          panel.fields?.reduce((fieldCount, field) => {
            const unresolvedCommentIds = new Set<string>();

            if (isRepeaterField(field)) {
              field.fields?.forEach((subField) => {
                const subPrefix = subField.reference;

                Object.keys(fieldComments)
                  .filter((key) => key.startsWith(subPrefix + "_"))
                  .forEach((key) => {
                    const raw = fieldComments[key];
                    const list = Array.isArray(raw) ? raw : [];
                    list
                      .filter((c) => !c.isResolved)
                      .forEach((c: any) => unresolvedCommentIds.add(c.id));
                  });
              });
            } else {
              const raw = fieldComments[field.reference];
              const list = Array.isArray(raw) ? raw : [];
              list
                .filter((c) => !c.isResolved)
                .forEach((c: any) => unresolvedCommentIds.add(c.id));
            }

            return fieldCount + unresolvedCommentIds.size;
          }, 0) || 0;

        return count + panelCount;
      }, 0) || 0;

    return (
      <Collapse
        activeKey={activeKeys}
        onChange={(keys) => setActiveKeys(Array.isArray(keys) ? keys : [keys])}
        className="requestCollapse"
        items={[
          {
            key: collapseItem.reference,
            label: (
              <div className="flex items-center gap-2">
                <span>{translate(collapseItem.label)}</span>
                {unresolvedCount > 0 && params?.step === '2' && data?.statusKey === "instruction" && (
                  <Badge
                    className="badge-collapse"
                    count={unresolvedCount}
                  />
                )}
              </div>
            ),
            children: collapseItem.panels?.map((panel) =>
              renderPanel(
                panel,
                form,
                data,
                watchedValues,
                setWatchedValues,
                fieldComments,
                setFieldComments,
                openField,
                setOpenField,
                mutateDoi,
                preventResetRef,
                currentStep,
                mutateCategoryThemeOptions,
                locale,
                params,
                queryClient,
                localSchema,
              )
            ),
            forceRender: true,
          },
        ]}
      />
    )
  };

  function flattenFields(fields: Field[] = []): Field[] {
    const result: Field[] = [];

    for (const field of fields) {
      if (field.type === "collapse") {
        for (const panel of field.panels || []) {
          result.push(...flattenFields(panel.fields || []));
        }
      } else if (field.type === "repeater") {
        result.push(...(field.fields || []));
      } else {
        result.push(field);
      }
    }

    return result;
  }

  function extractFieldNames(field: any, values?: any): string[] {
  if (field.type === "collapse") {
      return field.panels?.flatMap((panel: any) =>
        panel.fields?.flatMap(extractFieldNames) || []
      ) || [];
    } else if (field.type === "repeater") {
      const items = getIndexesForRepeaterFieldFromValues(values, field);
      return field.fields?.flatMap((subField: any) =>
        items.flatMap(index => `${subField.reference}_${index}`)
      ) || [];
    } else {
  return [field.reference];
    }
}

  function findInvalidCollapseKeys(errorFields: any[], schemaFields: Field[]): string[] {
    const invalidKeys: string[] = [];

    const checkField = (field: Field, parentCollapseRef?: string) => {
      if (field.type === "collapse") {
        field.panels?.forEach(panel => {
          panel.fields?.forEach(sub => checkField(sub, field.reference));
        });
      } else if (field.type === "repeater") {
        field.fields?.forEach(sub => checkField(sub, parentCollapseRef));
      } else {
        const hasError = errorFields?.some(err => err.name?.includes(field.reference));
        if (hasError && parentCollapseRef) {
          invalidKeys.push(parentCollapseRef);
        }
      }
    };

    schemaFields.forEach(f => checkField(f));
    return Array.from(new Set(invalidKeys)); // remove duplicates
  }

  const [loadingAction, setLoadingAction] = useState<string | null>(null);
  const [loadingReturn, setLoadingReturn] = useState(false);
  const [showConfirmModal, setShowConfirmModal] = useState(false);
  const [showConfirmReturnModal, setShowConfirmReturnModal] = useState(false);
  const [pendingAction, setPendingAction] = useState<string | null>(null);
  const [confirmLoading, setConfirmLoading] = useState(false);
  const [pendingValues, setPendingValues] = useState<any>(null);


  const handleConfirmSend = () => {
    if (!pendingAction || !pendingValues) return;
    setConfirmLoading(true);

     try {
        handleFinish(pendingValues, pendingAction);
      } finally {
        setConfirmLoading(false);
        setShowConfirmModal(false);
      }
  };

  const handleCancelConfirm = () => {
    setShowConfirmModal(false);
    setPendingAction(null);
    setLoadingAction(null);
  };

  const handleButtonAction = (action: string) => {
    setLoadingAction(action);

    const validateAndProceed = (validateFieldsFn: () => Promise<any>) => {
      validateFieldsFn()
        .then((values) => {
          if (action === "saveAsDraft") {
            handleFinish(values, action);
          } else {
            setShowConfirmModal(true);
            setPendingAction(action);
            setPendingValues(values);
          }
        })
        .catch((errorInfo) => {
          setLoadingAction(null);
          const invalidKeys = findInvalidCollapseKeys(errorInfo.errorFields, schema.fields);
          setActiveKeys((prevKeys) => Array.from(new Set([...prevKeys, ...invalidKeys])));

          if (errorInfo?.errorFields?.length > 0) {
            const firstErrorField = errorInfo.errorFields[0].name;
            setTimeout(() => {
              const firstpblmlabel = document.querySelector(`[for="${firstErrorField[0]}"]`);
              if (firstpblmlabel) {
                firstpblmlabel.scrollIntoView({
                  behavior: "smooth",
                  block: "center",
                });
              }
            }, 400);
          }

          message.error(
            intl.formatMessage({ id: "Application.soumise.confirmation.error" })
          );
        });
    };

    switch (action) {
      case "saveAsDraft":
        if (currentStep === 2) {
          const values = form.getFieldsValue(true);
          handleFinish(values, action);
        } else {
          validateAndProceed(() => form.validateFields());
        }
        break;

      case "sendComments":
        sendPendingComments(Number(projectId));
        break;

      case "sendApplication":
      case "soumisApplication":
        if (currentStep === 2) {
          const allFieldNames = schema.fields.flatMap((field) =>
            extractFieldNames(field)
          );

          const allCollapseRefs = schema.fields
            .filter((f) => f.type === "collapse")
            .map((f) => f.reference);

          setActiveKeys(allCollapseRefs);

          setTimeout(() => {
            validateAndProceed(() => form.validateFields(allFieldNames));
          }, 0);
        } else {
          validateAndProceed(() => form.validateFields());
        }
        break;

      case "close":
        setLoadingAction(null);
        setShowConfirmReturnModal(true)
        break;

      case "export":
        exportPdfMutation.mutate(Number(projectId), {
          onSettled: () => setLoadingAction(null),
        });
        break;

      case "evalApplication":
        setShowEvaluationModal(true);
        break;

      case "refusAppliacation":
        handleDesisionAdmin(false);
        break;

      case "acceptApplication":
        handleDesisionEligibilityAdmin(true);
        break;

      default:
        setLoadingAction(null);
        console.warn("Action inconnue :", action);
    }
  };

  const handleFinish = (values: any, action: string) => {
    const isDraft = action === "saveAsDraft";
    const allFields = flattenFields(schema.fields);
    const missingAlwaysRequired = allFields.filter(
      (f: any) => f.alwaysRequired && !values[f.reference]
    );

    if (missingAlwaysRequired.length > 0) {
      const errors = missingAlwaysRequired.map((f) => ({
        name: f.reference,
        errors: [
          lng === "fr"
            ? "Champ obligatoire"
            : "Required field",
        ],
      }));

      form.setFields(errors);
      setLoadingAction(null);

      const firstError = errors[0]?.name;
      if (firstError) {
        setTimeout(() => {
          form.scrollToField(firstError, { behavior: "smooth", block: "center" });
        }, 300);
      }
      return;
    }

    const actionsThatTriggerSubmit = ["saveAsDraft", "sendApplication", "soumisApplication"];
    if (actionsThatTriggerSubmit.includes(action)) {
      const fullValues = form.getFieldsValue(true);

      const parmId = projectId ? Number(projectId) : 0;
      const payload = transformValuesToPayload(fullValues, schema, isDraft, parmId, data);

      payload.publications = payload.publications.map((item: any) => {
        const targets = ["data_matching", "request_samples", "const_identification"];
        if (targets.includes(item.reference) && typeof item.fieldValue === "boolean") {
          return {
            ...item,
            fieldValue: item.fieldValue.toString(),
          };
        }
        return item;
      });

      mutate({
        formdata: buildFormData(payload, fullValues, data),
        isDraft,
      });
    }
  };

  const isOwner = data?.isOwner;

  const context = {
    data,
    role,
    formValues,
    isOwner,
    currentStep,
  };
  const intl = useIntl();
  const evaluateCondition = (condition?: string): boolean => {
    if (!condition) return true;
    try {
      const fn = new Function("context", `with (context) { return ${condition}; }`);
      return fn(context);
    } catch (e) {
      console.warn("Erreur dans otherCondition:", condition, e);
      return false;
    }
  };

  const { mutate: mutateDoi } = useMutation({
    mutationFn: (data: any) => doiData(data),
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const [themeOptions, setThemeOptions] = useState<any[]>([]);
  const [categorieOptions, setCategorieOptions] = useState<any[]>([]);
  const [selectedIdBD, setSelectedIdBD] = useState<any>(null);

  const { data: cohortesData } = useQuery({
    queryKey: ["cohortes", selectedIdBD],
    queryFn: () => getCohortList(false, 1, 9, { databaseId: selectedIdBD }),
    enabled: !!selectedIdBD,
  });

  useEffect(() => {
    const timer = setTimeout(() => {
      setSelectedIdBD(cohortesData?.data?.[0]?.id);
    }, 1000);
    return () => clearTimeout(timer);
  }, [cohortesData]);

  useEffect(() => {
    if (!selectedIdBD || !cohortesData?.data) return;

    const selectedCohort = cohortesData.data.find(
      (c: any) => c.id === selectedIdBD
    );
    if (!selectedCohort) return;

    const webSite = selectedCohort?.webSite || "";
    const responsable = selectedCohort?.responsable || "";

    const newFields = schema.fields.map((field) => {
      if (field.reference === "expected_data" && field.panels) {
        const newPanels = field.panels.map((panel) => ({
          ...panel,
          fields: panel.fields?.map((f) => {
            if (f.reference === "variables_interest_input") {
              return { ...f, options: categorieOptions };
            }
            if (f.reference === "variables_interest_type") {
              const tooltipValue =
                typeof f.tooltip === "string"
                  ? f.tooltip
                  : f.tooltip?.fr || f.tooltip?.en || "";

              const noLinkMsg = intl.formatMessage({
                id: "Cohorte.noLink",
              });

              const webSiteText = webSite
                ? `<strong>${webSite}</strong>`
                : `<strong>${noLinkMsg}</strong>`;

              const tooltipFr = f.tooltip?.fr?.replace(
                /<strong class='changeLinKBD'>.*?<\/strong>/,
                webSiteText
              );
              const tooltipEn = f.tooltip?.en?.replace(
                /<strong class='changeLinKBD'>.*?<\/strong>/,
                webSiteText
              );
              const accessText = intl.formatMessage({
                id: "tooltip.access_documentary",
              });

              const link =
                mode === "edit"
                  ? `<a href="/dashboard/projects/${projectId}/documentarySpace"
                        target="_blank"
                        class="tooltip-doc-link"
                    >
                        <i class="bi bi-folder tooltip-doc-icon"></i>
                        ${accessText}
                    </a>`
                  : "";


              return {
                ...f,
                tooltip: {
                  fr: (tooltipFr || f.tooltip?.fr) + link,
                  en: (tooltipEn || f.tooltip?.en) + link,
                },
              };
            }
            return f;
          }) || [],
        }));
        return { ...field, panels: newPanels };
      }

      if (field.reference === "project_" && field.panels) {
        const newPanels = field.panels.map((panel) => ({
          ...panel,
          fields: panel.fields ? panel.fields.map((f) =>
            f.reference === "project_theme" ? { ...f, options: themeOptions } : f
          ) : [],
        }));
        return { ...field, panels: newPanels };
      }

      if (field.reference === "legal_admin" && field.panels) {
        const newPanels = field.panels.map((panel) => ({
          ...panel,
          fields: panel.fields?.map((f) => {

            if (f.reference === "responsible_processing_statut_identique_ou_differe") {
              const tooltipValue =
                typeof f.tooltip === "string"
                  ? f.tooltip
                  : f.tooltip?.fr || f.tooltip?.en || "";

              const noRespMsg = intl.formatMessage({
                id: "Cohorte.noResp",
              });

              let respText = "";
              if (Array.isArray(responsable)) {
                const validResponsables = responsable.filter((r) => r && r.trim() !== "");
                respText =
                  validResponsables.length > 0
                    ? `<strong>${validResponsables.join(", ")}</strong>`
                    : `<strong>${noRespMsg}</strong>`;
              } else if (typeof responsable === "string" && responsable.trim() !== "") {
                respText = `<strong>${responsable}</strong>`;
              } else {
                respText = `<strong>${noRespMsg}</strong>`;
              }

              const tooltipFr = f.tooltip?.fr?.replace(
                /<strong class='changeRespoBD'>.*?<\/strong>/,
                respText
              );
              const tooltipEn = f.tooltip?.en?.replace(
                /<strong class='changeRespoBD'>.*?<\/strong>/,
                respText
              );

              return {
                ...f,
                tooltip: {
                  fr: tooltipFr || f.tooltip?.fr,
                  en: tooltipEn || f.tooltip?.en,
                },
              };
            }
            return f;
          }) || [],
        }));
        return { ...field, panels: newPanels };
      }

      return field;
    });
    setLocalSchema((prevSchema) => ({
      ...prevSchema,
      fields: newFields,
    }));

  }, [categorieOptions, themeOptions, schema, cohortesData, selectedIdBD, intl, mode, projectId]);

  const { mutate: mutateCategoryThemeOptions } = useMutation({
    mutationFn: async (data: any) => {
      const [categorieRes, themeRes] = await Promise.all([
        getCatList({ databaseId: data.idCohorte, compact: true }),
        getThemeList({ databaseId: data.idCohorte, compact: true }),
      ]);
      setSelectedIdBD(data.idCohorte)
      setCategorieOptions(categorieRes);
      setThemeOptions(themeRes);
      return { categorieRes, themeRes };
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });
  useEffect(() => {
    const preselectedDbId = form.getFieldValue("choice_data_base");

    const isEditOrDuplicate = (mode === "edit") || (mode === "create" && isDuplicated);

    if (isEditOrDuplicate && preselectedDbId && !selectedIdBD) {
      mutateCategoryThemeOptions({ idCohorte: preselectedDbId });
    }
  }, [mode, isDuplicated, form, mutateCategoryThemeOptions, selectedIdBD]);

  useEffect(() => {
    const isDuplicateMode = mode === "create" && isDuplicated;
    const preselectedDbId = form.getFieldValue("choice_data_base");

    if (isDuplicateMode && preselectedDbId && !selectedIdBD) {
      mutateCategoryThemeOptions(
        { idCohorte: preselectedDbId },
        {
          onSuccess: () => {
            setTimeout(() => {
              form.setFieldsValue({
                variables_interest_input: defaultValues?.variables_interest_input,
                project_theme: defaultValues?.project_theme,
              });
            }, 0);
          },
        }
      );
    }
  }, [mode, isDuplicated, form, mutateCategoryThemeOptions, selectedIdBD, defaultValues]);

  const titleForm = translate(schema.title);
  const pathname = usePathname();
  return (
    <Card className="requestForm" >
      <Form
        requiredMark={customizeRequiredMark}
        form={form}
        layout="vertical"
        onValuesChange={(_, allValues) => {
          setFormValues(allValues);
          setWatchedValues(allValues);
        }}
        onFinish={(values) => handleFinish(values, "sendApplication")}
      >
        <Typography.Title level={3}>
          {titleForm}
        </Typography.Title>

        {localSchema.fields.map((field) =>
          field.type === "collapse"
            ? renderCollapse(
              field as CollapseField,
              form,
              data,
              watchedValues,
              fieldComments,
              openField,
              setOpenField,
              mutateDoi,
              preventResetRef,
              mutateCategoryThemeOptions,
              locale,
              params,
              queryClient,
              localSchema
            )
            : renderField(
              field,
              form,
              data,
              watchedValues,
              setWatchedValues,
              fieldComments,
              setFieldComments,
              openField,
              setOpenField,
              mutateDoi,
              preventResetRef,
              currentStep,
              mutateCategoryThemeOptions,
              locale,
              params,
              queryClient,
              localSchema
            )
        )}

        <div className="d-flex flex-wrap justify-content-end gap-2 mt-4">
          {localSchema.buttons
            ?.filter((btn) => {
              const roleMatch =
                !btn.roles ||
                (Array.isArray(role)
                  ? btn.roles.some((r) => role.includes(r))
                  : btn.roles.includes(role));

              const stepMatch =
                !btn.steps || btn.steps.includes(currentStep ?? 0);

              const conditionMatch = evaluateCondition(btn.otherCondition);

              const urlCondition =
                btn.action === "export"
                  ? !pathname.includes("addNew")
                  : true;

              return roleMatch && stepMatch && conditionMatch && urlCondition;
            })

            .map((btn, idx) => {
              const tooltipText = btn.tooltip ? translate(btn.tooltip) : null;

              const buttonElement = (
                <Button
                  type="primary"
                  loading={loadingAction === btn.action}
                  onClick={() => handleButtonAction(btn.action)}
                >
                  {translate(btn.label)}
                </Button>
              );

              return tooltipText ? (
                <Tooltip key={idx} title={tooltipText}>
                  {buttonElement}
                </Tooltip>
              ) : (
                <span key={idx}>{buttonElement}</span>
              );
            })}
        </div>
      </Form>

      {modalOpen && decisionType !== null && (
        <DesicionModal
          open={modalOpen}
          onClose={() => setModalOpen(false)}
          isAccept={decisionType}
          applicationId={String(projectId)}
        />
      )}

      {PopupDesicion &&
        <DesicionRefusAcceptAdminModal
          open={PopupDesicion}
          onClose={() => setPopupDesicion(false)}
          desicion={desicionAdmin}
          applicationId={String(projectId)}
        />
      }

      <AddEvalModal
        open={showEvaluationModal}
        onClose={() => { setShowEvaluationModal(false); setLoadingAction(null); }}
        applicationId={String(projectId)}
      />

      <Modal
        closable={true}
        open={showConfirmModal}
        onCancel={handleCancelConfirm}
        centered
        maskClosable={true}
        footer={null}
      >
        <Title level={3}>
          {intl.formatMessage({ id: 'Application.soumise.confirmation.title' })}
        </Title>
        <p className="delete-confirmation-text">
          {currentStep === 0 && (
            intl.formatMessage({ id: 'Application.envoyer.confirmation.description' })
          )}

          {currentStep === 2 && (
            intl.formatMessage({ id: 'Application.soumise.confirmation.description' })
          )}
        </p>
        <div className="d-flex justify-content-center gap-2">
          <Button onClick={handleCancelConfirm}>
            {intl.formatMessage({ id: 'Application.soumise.confirmation.btnReset' })}
          </Button>
          <Button type="primary" onClick={handleConfirmSend} loading={confirmLoading}>
            {intl.formatMessage({ id: 'Application.soumise.confirmation.btnConfirm' })}
          </Button>
        </div>
      </Modal>

      <Modal
        maskClosable={true}
        closable={true}
        open={showConfirmReturnModal}
        onCancel={() => setShowConfirmReturnModal(false)}
        onOk={() => {
          router.push("/dashboard/projects");
          setLoadingReturn(true)
        }}
        title={intl.formatMessage({ id: 'confirmModal.title' })}
        okText={intl.formatMessage({ id: 'confirmModal.button.confirm' })}
        okButtonProps={{ loading: loadingReturn }}
        cancelText={intl.formatMessage({ id: 'deleteModal.cancel' })}
      >
        <p>{intl.formatMessage({ id: 'confirmModal.description' })}</p>
      </Modal>
    </Card>
  );
}

export default DynamicForm;