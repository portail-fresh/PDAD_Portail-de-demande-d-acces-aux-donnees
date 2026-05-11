'use client';

import StepsDemande from "@/components/StepsDemande";
import DecisionPage from "@/modules/dashboard/projects/decision/page";
import { Button } from "antd";
import { useRouter } from "next/navigation";
import { useIntl } from "react-intl";


const DecisionPageWrapper = ({ params }: any) => {
  const intl = useIntl();
  const router = useRouter();

  return (
    <>
      <StepsDemande step={params.step} applicationId={params.slug as string} />
      <div className="d-flex justify-content-end my-5">
        <Button
          type="primary"
          onClick={() => router.push(`/dashboard/projects/${params?.slug}/${params?.step}`)}
        >
          {intl.formatMessage({ id: "ApplicationList.tooltips.seeRequestDetail" })}
        </Button>
      </div>
      <DecisionPage applicationId={params.slug as string} />
    </>
  );
};

export default DecisionPageWrapper;
