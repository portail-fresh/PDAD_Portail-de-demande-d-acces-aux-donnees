"use client";
import DynamicForm from "@/components/formbuilder";
import Messagerie from "@/components/Messagerie";
import { useAuth } from "@/contexts/AuthContext";
import { useGlobalVars } from "@/contexts/GlobalContext";
import { getFormattedDate } from "@/Idev/helpers/DateHelper";
import { readMessages, transformJson } from "@/services/application";
import { getApplicationDetail } from "@/services/demande";
import { MailOutlined } from "@ant-design/icons";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Alert, Button, Card, Spin, Typography } from "antd";
import Image from "next/image";
import { notFound, useRouter, useSearchParams } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { useIntl } from "react-intl";
import ComplementDetailPopup from "../modalActions/complementDetailPopup";
import FinalAvisSteps from "./finalAvisSteps";
import axios from "axios";
interface ProjectProps {
  params: any;
  applicationId: string;
  step: string;
  roles: any;
}
const Project: React.FC<ProjectProps> = ({ params, applicationId, step }) => {
  const { Text, Title } = Typography;
  const router = useRouter();
  const intl = useIntl();
  const { currentStep, setCurrentStep } = useGlobalVars();
  const searchParams = useSearchParams();
  const [isComplementModalOpen, setIsComplementModalOpen] = useState(false);
  const [openMessagerie, setOpenMessagerie] = useState(false);
  const modeParam = searchParams.get("modec");
  const [showDetailForm, setShowDetailForm] = useState(false);

  const [showStepFormInstead, setShowStepFormInstead] = useState(false);
  const [showMessageNumber, setShowMessageNumber] = useState(true);
  const formRef = useRef<HTMLDivElement>(null);
  const queryClient = useQueryClient();

  const ToggleBar = ({ currentStep, applicationDetails, showMessageNumber, onClick }: any) => {
    if (currentStep === 0) return null;

    return (
      <div className="col-05">
        <div
          className="messagerie-toggle-bar"
          role="button"
          tabIndex={0}
          onClick={onClick}
          onKeyDown={(e) => {
            if (e.key === "Enter" || e.key === " ") {
              onClick();
            }
          }}
        >
          {showMessageNumber && applicationDetails?.countNotifications > 0 && (
            <span className="messagerie-toggle-bar_number">
              {applicationDetails?.countNotifications}
            </span>
          )}
          <MailOutlined className="text-white fs-28" />
        </div>
      </div>
    );
  };

  const MessagePanel = ({ openMessagerie, applicationId, profileId, currentStep }: any) => {
    if (!openMessagerie) return null;

    return (
      <div className="col35 messagerie-container">
        <Messagerie
          isVisible={true}
          onClose={() => setOpenMessagerie(false)}
          applicationId={applicationId}
          profileId={profileId}
          currentStep={currentStep}
        />
      </div>
    );
  };

  const DynamicFormBlock = ({ currentStep, openMessagerie, formRef, json }: any) => {
    const colClass =
      currentStep === 0 ? "col-md-12" : openMessagerie ? "col75" : "col-115";

    return (
      <div className={colClass}>
        <div ref={formRef} className="dynamic-form-wrapper">
          <DynamicForm schema={json} mode="edit" currentStep={currentStep} />
        </div>
      </div>
    );
  };

  const MainFormSection = ({
    currentStep,
    applicationDetails,
    openMessagerie,
    showMessageNumber,
    handleToggle,
    applicationId,
    profileId,
    formRef,
    json,
  }: any) => (
    <div className="col-12">
      <div className="row full-height-wrapper align-items-stretch">
        <ToggleBar
          currentStep={currentStep}
          applicationDetails={applicationDetails}
          showMessageNumber={showMessageNumber}
          onClick={handleToggle}
        />

        <MessagePanel
          openMessagerie={openMessagerie}
          applicationId={applicationId}
          profileId={profileId}
          currentStep={currentStep}
        />

        <DynamicFormBlock
          currentStep={currentStep}
          openMessagerie={openMessagerie}
          formRef={formRef}
          json={json}
        />
      </div>
    </div>
  );

  useEffect(() => {
    if (modeParam === "complement") {
      setIsComplementModalOpen(true);
    }
    const stepNumber = Number(params.step);
    setCurrentStep(stepNumber);
  }, [modeParam, params.step, setCurrentStep]);

  const { user } = useAuth();

  const { data: json } = useQuery({
    queryKey: ["transform-json", user?.id],
    queryFn: () => transformJson(user?.id),
  });

  const {
    data: applicationDetails,
    isFetched,
    isError,
    error,
  } = useQuery({
    queryKey: ["applicationDetail", applicationId],
    queryFn: () => getApplicationDetail(Number(applicationId)),
    enabled: !!applicationId,
  });

  const { mutate: markAsRead } = useMutation({
    mutationFn: () => readMessages(applicationId, profileId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["application-details"] });
    },
  });

  const handleToggle = () => {
    setOpenMessagerie((prev) => !prev);

    if (applicationDetails?.countNotifications > 0) {
      setShowMessageNumber(false);

      markAsRead();
    }
  };


  const profileId = applicationDetails?.highestProfile?.id

  useEffect(() => {
    if (!isFetched) return;

    if ((error as any)?.status === 404 || !applicationDetails) {
      notFound();
    }

    if (currentStep !== applicationDetails.step) {
      router.replace(
        `/dashboard/projects/${applicationId}/${applicationDetails.step}`
      );
    }
  }, [isFetched, isError, applicationDetails, currentStep]);

  if (!json || !isFetched) {
    return (
      <div className="d-flex justify-content-center p-5">
        <Spin />
      </div>
    );
  }

  const baseText = intl.formatMessage({ id: "Application.addNew.information.description" });
  const linkText = intl.formatMessage({ id: "Application.addNew.information.description.complement" });


  if (step == "5" && !applicationDetails.actions.can_transmit_data) {
    return (
      <>
        <div className="d-flex justify-content-center my-5">
          <Button
            type="primary"
            onClick={() => setShowDetailForm((prev) => !prev)}
          >
            {showDetailForm ?
              intl.formatMessage({
                id:
                  applicationDetails?.statusKey === "data_transmitted"
                    ? "ApplicationList.dataStatus.transmitted"
                    : "ApplicationList.dataStatus.pending",
              })
              : intl.formatMessage({
                id: "ApplicationList.tooltips.seeRequestDetail",
              })
            }
          </Button>
        </div>

        {!showDetailForm ? (
          <div className="d-flex justify-content-center align-items-center mt-4">
            <Card className="activation-box">
              <div className="text-center">
                <Image
                  src="/assets/images/user-done.png"
                  alt="user-done"
                  width={150}
                  height={150}
                  className="mb-2"
                />

                <Title level={3} className="mt-3 text-success">
                  {intl.formatMessage({
                    id:
                      applicationDetails?.statusKey === "data_transmitted"
                        ? "ApplicationList.dataStatus.transmitted"
                        : "ApplicationList.dataStatus.pending",
                  })}
                </Title>

                <Text className="text-muted d-block mb-4">
                  {applicationDetails?.statusKey === "data_transmitted"
                    ? intl.formatMessage(
                      { id: "ApplicationList.dataStatus.message.transmitted" },
                      {
                        firstName: applicationDetails?.dataManager?.firstname,
                        lastName: applicationDetails?.dataManager?.lastname,
                        date: getFormattedDate(applicationDetails?.transmittedDataAt?.date),
                      }
                    )
                    : intl.formatMessage({ id: "ApplicationList.dataStatus.message.pending" })}
                </Text>

                <Button
                  type="primary"
                  onClick={() => router.push("/dashboard/projects")}
                >
                  {intl.formatMessage({ id: "ApplicationList.dataStatus.button.back" })}
                </Button>
              </div>
            </Card>
          </div>
        ) : (
          <>
            <Alert
              message={intl.formatMessage({ id: "Application.addNew.information.title" })}
              description={intl.formatMessage({ id: "Application.addNew.information.description" })}
              type="info"
              showIcon
              className="my-3"
            />
            <MainFormSection
              currentStep={currentStep}
              applicationDetails={applicationDetails}
              openMessagerie={openMessagerie}
              showMessageNumber={showMessageNumber}
              handleToggle={handleToggle}
              applicationId={applicationId}
              profileId={profileId}
              formRef={formRef}
              json={json}
            />
          </>
        )}

      </>
    );
  }

  return (
    <>
      <div className="mt-4">
        <div className="d-flex justify-content-end">
          {currentStep === 4 && (
            <div className="ml-auto">
              <Button
                className="m-2"
                type="primary"
                onClick={() => setShowStepFormInstead((prev) => !prev)}
              >
                {showStepFormInstead
                  ? intl.formatMessage({ id: "ApplicationList.button.viewFinalDecision" })
                  : intl.formatMessage({ id: "ApplicationList.button.viewRequest" })}
              </Button>
            </div>
          )}
        </div>
        {applicationDetails?.actions?.can_make_decision &&
          <div className="d-flex justify-content-end mb-3">
            <Button
              type="primary"
              onClick={() => router.push(`/dashboard/projects/${applicationId}/${step}/decision`)}
            >
              {intl.formatMessage({ id: "decision.title" })}
            </Button>
          </div>
        }
        <div className="row d-flex">
          {currentStep === 4 && !showStepFormInstead ? (
            <FinalAvisSteps />
          ) : (
            <>
              <Alert
                message={intl.formatMessage({ id: "Application.addNew.information.title" })}
                description={
                  <div>
                    <span>{baseText}</span>

                    {modeParam === "complement" && (
                      <>
                        <br /><br />
                        <a
                          href="#"
                          className="clickable-primary"
                          onClick={(e) => {
                            e.preventDefault();
                            setIsComplementModalOpen(true);
                          }}
                        >
                          {linkText}
                        </a>
                      </>
                    )}
                    {(step == "2" && applicationDetails?.statusKey === "instruction") && (
                      <>
                        <div className="status-legend-intro mt-3">
                          {intl.formatMessage({ id: "status.legend.intro" })}
                        </div>

                        <div className="status-legend mt-2">
                          <div className="status-item">
                            <span className="status-dot dot-purple"></span>
                            <span>{intl.formatMessage({ id: "status.unresolved.notnotified" })}</span>
                          </div>
                          <div className="status-item">
                            <span className="status-dot dot-cyan"></span>
                            <span>{intl.formatMessage({ id: "status.unresolved.notified" })}</span>
                          </div>
                          <div className="status-item">
                            <span className="status-dot dot-yellow"></span>
                            <span>{intl.formatMessage({ id: "status.resolved" })}</span>
                          </div>
                        </div>
                      </>
                    )}
                  </div>
                }
                type="info"
                showIcon
                className="my-3"
              />
              <MainFormSection
                currentStep={currentStep}
                applicationDetails={applicationDetails}
                openMessagerie={openMessagerie}
                showMessageNumber={showMessageNumber}
                handleToggle={handleToggle}
                applicationId={applicationId}
                profileId={profileId}
                formRef={formRef}
                json={json}
              />
            </>
          )}
        </div>
      </div>

      {isComplementModalOpen && (
        <ComplementDetailPopup
          open={isComplementModalOpen}
          onClose={() => setIsComplementModalOpen(false)}
          applicationId={applicationId}
        />
      )}
    </>
  );
};



export default Project;
