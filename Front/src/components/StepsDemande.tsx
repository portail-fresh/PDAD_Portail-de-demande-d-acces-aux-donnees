import { getStepList } from "@/services/demande";
import { useQuery } from "@tanstack/react-query";
import { Steps, Typography } from "antd";
import { useState } from 'react';
import { useIsTabletOrLess } from "@/Idev/helpers/commun";
import { useIntl } from "react-intl";
import { useLocale } from "@/contexts/LocaleContext";
interface StepsDemandeProps {
  step: number;
  applicationId?: string;
}

const StepsDemande: React.FC<StepsDemandeProps> = ({ step, applicationId }) => {
  const [avisDate, setAvisDate] = useState<string | null>(null);
  const [decisionDate, setDecisionDate] = useState<string | null>(null);
  const intl = useIntl();
  const { Step } = Steps;
  const { Title } = Typography;
  const currentStep = Number(step) || 0;
  const { locale } = useLocale();


  const { data: stepsData } = useQuery({
    queryKey: ["applicationSteps", locale, applicationId],
    queryFn: () => getStepList(applicationId ? Number(applicationId) : undefined),
  });

  const stepsArray = Array.isArray(stepsData?.steps)
    ? stepsData.steps
    : stepsData?.steps
      ? [stepsData.steps]
      : [];

  return (
    <>
      <Title level={2} className="add-project-title">{stepsData?.title ? stepsData?.title : intl.formatMessage({ id: "status.newRequest" })}</Title>
      <Steps current={currentStep}
        direction={useIsTabletOrLess(991) ? "vertical" : "horizontal"}
        progressDot
      >
        {stepsArray.map((stepItem: any, index: number) => {
          const rawDate = stepItem.date?.split(" ")[0];
          const formattedDate = rawDate ? rawDate.split("-").reverse().join("/") : "";
          return (
            <Step
              key={stepItem.id}
              title={stepItem.name}
              subTitle={
                stepItem.name === "Evaluation de la demande" && avisDate
                  ? `Soumission`
                  : stepItem.name === "Avis sur la demande" && decisionDate
                    ? `Avis notifié le`
                    : stepItem.description
              }
              description={index <= currentStep && formattedDate ? formattedDate : ""}
            />
          );
        })}
      </Steps>
    </>
  );
};

export default StepsDemande;
