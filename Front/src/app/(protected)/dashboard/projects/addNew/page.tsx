'use client'
import DynamicForm from '@/components/formbuilder';
import StepsDemande from '@/components/StepsDemande';
import { useAuth } from '@/contexts/AuthContext';
import { admin, resercher, superadmin } from '@/Idev/constants/AppConst';
import { useRoleGuard } from '@/Idev/helpers/commun';
import { applicationDetails, transformJson } from '@/services/application';
import { useQuery } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import dayjs from "dayjs";
import { useSearchParams } from 'next/navigation';
import { useIntl } from 'react-intl';
import { Alert } from 'antd';

function getFullFileUrl(filePath: string): string {
  if (filePath.startsWith("http")) return filePath;
  return `${process.env.NEXT_APP_ASSETS}${filePath}`;
}

async function formatDuplicatedData(data: any[]): Promise<Record<string, any>> {
  const result: Record<string, any> = {};

  const filePromises = data.map(async (item) => {
    if (!item?.reference) return;

    if (item?.fieldType === "file" && Array.isArray(item?.documents) && item.documents.length > 0) {
      const document = item.documents[0];
      const fileUrl = getFullFileUrl(document.filePath);

      result[item.reference] = [
        {
          uid: `rc-upload-${Date.now()}`,
          name: document.fileOrigin,
          status: "done",
          url: fileUrl,
          id: document.id
        }
      ];
    } else {
      result[item.reference] = item?.fieldValue ?? null;
    }

    if (item?.fieldType === "date") {
      let val = item.fieldValue;

      const parsedDate = dayjs(val);
      result[item.reference] = parsedDate.isValid() ? parsedDate : null;
    } else if (item?.fieldType === "radio") {
      if (item.fieldValue === true || item.fieldValue === "1" || item.fieldValue === 1 || item.fieldValue === "true") {
        result[item.reference] = normalizeCheckbox(item.fieldValue);
      } else { result[item.reference] = item.fieldValue; }
    }
  });

  await Promise.all(filePromises);

  return result;
}
function normalizeCheckbox(value: any): boolean {
  return value === true || value === "1" || value === 1 || value === "true";
}
const AddNew = () => {
  const [schema, setSchema] = useState(null);
  const { user } = useAuth();
  const [initialValues, setInitialValues] = useState({});
  const searchParams = useSearchParams();
  const duplicatedFrom = searchParams?.get("duplicatedFrom");
  const intl = useIntl();

  const duplicatedId = typeof window !== "undefined" ? sessionStorage.getItem("duplicatedId") : null;
  const { data: duplicatedDetails } = useQuery({
    queryKey: ["duplicated-details", duplicatedId],
    queryFn: () => applicationDetails(duplicatedId),
    enabled: !!duplicatedId,
  });

  const { data } = useQuery({
    queryKey: ["transform-json", user?.id],
    queryFn: () => transformJson(user?.id),
  });

  useEffect(() => {
    if (data) {
      setSchema(data);
    }
  }, [data]);

  const [isReady, setIsReady] = useState(false);
  useEffect(() => {
    if (duplicatedFrom) {
      sessionStorage.setItem("duplicatedId", duplicatedFrom);
    }
  }, [duplicatedFrom]);

  useEffect(() => {
    const duplicatedFieldsRaw = sessionStorage.getItem("duplicatedFields");
    async function processDuplication() {
      if (duplicatedFieldsRaw) {
        const duplicatedFields = JSON.parse(duplicatedFieldsRaw);
        const arrayData = Object.values(duplicatedFields);
        const formatted = await formatDuplicatedData(arrayData);

        // Inject porter_* values from details API if available
        if (duplicatedDetails) {
          const entriesArray = Object.values(duplicatedDetails);

          const porterRefs = [
            "porter_lastname",
            "porter_firstname",
            "porter_function",
            "porter_adress",
            "porter_phone",
            "porter_email",
            "porter_institution",
            "porter_laboratory",
            "porter_orcid",
          ];

          porterRefs.forEach((ref) => {
            const item = entriesArray.find((f: any) => f.reference === ref);
            if (item && typeof item === 'object' && 'fieldValue' in item) {
              formatted[ref] = (item as any).fieldValue ?? null;
            }

          });
        }


        setInitialValues(formatted);
        setIsReady(true);
        sessionStorage.removeItem("duplicatedFields");
        sessionStorage.removeItem("duplicatedId");
      } else {
        setIsReady(true);
      }
    }

    processDuplication();
  }, [duplicatedDetails]);



  useRoleGuard([resercher, superadmin, admin]);
  if (!schema || !isReady) return <div>{intl.formatMessage({ id: "ApplicationList.complementModal.loading" })}</div>;

  return (
    <>
      <StepsDemande step={0} />
      <Alert
        message={intl.formatMessage({ id: "Application.addNew.information.title" })}
        description={intl.formatMessage({ id: "Application.addNew.information.description" })}
        type="info"
        showIcon
        className="my-3"
      />
      <DynamicForm
        schema={schema}
        mode="create"
        currentStep={0}
        defaultValues={initialValues}
        isDuplicated={!!Object.keys(initialValues).length}
      />
    </>
  )
}

export default AddNew