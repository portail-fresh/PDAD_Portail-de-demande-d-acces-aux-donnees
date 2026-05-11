"use client";
import {
  CheckCircleOutlined,
  ClockCircleOutlined,
  CloseCircleOutlined,
  ReloadOutlined,
} from "@ant-design/icons";
import { Alert, Button, Card, message, Spin, Tooltip, Typography } from "antd";
import { useState } from "react";
import DemandeComplementModal from "../modalActions/demandeComplementModal";
import DesicionRefusAcceptAdminModal from "../modalActions/desicionRefusAcceptAdminModal";
import ResultatDemandePopup from "./resultatDemandePopup";
import { useQuery } from "@tanstack/react-query";
import { getCommitteeEvaluations, getComplementsByApplicationId } from "@/services/demande";
import Link from "next/link";
import { useIntl } from "react-intl";
import { downloadDocument } from "@/services/download";

const { Title, Text } = Typography;

const DecisionPage = ({ applicationId }: { applicationId: string }) => {
  const [showPopup, setShowPopup] = useState(false);
  const [decisionApproved, setDecisionApproved] = useState(false);
  const [openDemandeModal, setOpenDemandeModal] = useState(false);
  const intl = useIntl();
  const [desicionAdmin, setDesicionAdmin] = useState(false);
  const [PopupDesicion, setPopupDesicion] = useState(false);

  const handleDesisionAdmin = (des: boolean) => {
    setDesicionAdmin(des);
    setPopupDesicion(true);
  };

  const copyToClipboard = (htmlString: string) => {
    const tempDiv = document.createElement("div");
    tempDiv.innerHTML = htmlString;
    const plainText = tempDiv.innerText;

    navigator.clipboard.writeText(plainText).then(() => {
      message.success("Note copiée dans le presse-papiers !");
    });
  };
  const {
    data: committeeAvis,
    isLoading: isLoadingAvis,
    isError: isErrorAvis,
  } = useQuery({
    queryKey: ["committeeEvaluations", applicationId],
    queryFn: () => getCommitteeEvaluations(applicationId),
    enabled: !!applicationId,
  });

  const {
    data: complements,
    isLoading: isLoadingComplements,
    isError: isErrorComplements,
  } = useQuery({
    queryKey: ["complements", applicationId],
    queryFn: () => getComplementsByApplicationId(applicationId),
    enabled: !!applicationId,
  });
  return (
    <>
      <Card className="mb-3">
        <Title level={2} className="decision-title">
          {intl.formatMessage({ id: "decision.title" })}
        </Title>

        <Alert
          message={intl.formatMessage({ id: "decision.alertTitle" })}
          description={intl.formatMessage({ id: "decision.alertDescription" })}
          type="info"
          showIcon
          className="alertBloc"
        />

        {/* Avis Section */}
        <Title level={3}>
          {intl.formatMessage({ id: "avis.title" })}
        </Title>

        {isLoadingAvis ? (
          <Spin tip={intl.formatMessage({ id: "avis.loading" })} />
        ) : isErrorAvis ? (
          <Text type="danger">
            {intl.formatMessage({ id: "avis.error" })}
          </Text>
        ) : committeeAvis.length === 0 ? (
          <Text>
            {intl.formatMessage({ id: "avis.empty" })}
          </Text>
        ) : (
          committeeAvis.map((item: any) => (
            <Card hoverable key={item.id} className="mb-3 position-relative">
              {/* Status Badge */}
              <div className="d-flex align-items-center gap-2 position-absolute top-0 end-0 me-3 mt-3" >
                <Tooltip title={`Copier l'avis de ${item.createdBy?.fullName || 'auteur inconnu'}`}>
                  <i
                    className="bi bi-copy copyOutlined_evaltext mr-3"
                    role="button"
                    tabIndex={0}
                    onClick={() => copyToClipboard(item.note)}
                    onKeyDown={(e) => {
                      if (e.key === "Enter" || e.key === " ") {
                        copyToClipboard(item.note);
                      }
                    }}
                  ></i>
                </Tooltip>

                <div
                  className={`badge-status  ${item.isFavorable === "Défavorable" ? "rejected" : ""
                    }`}

                >
                  {item.isFavorable}
                </div>

              </div>

              {/* Name */}
              <Title level={4}>{item.createdBy.fullName}</Title>

              {/* Date */}
              <Text type="secondary" className="d-flex gap-2 ms-2">
                <ClockCircleOutlined  className="text-yellow-custom" />
                {new Date(item.createdAt).toLocaleDateString("fr-FR")}
              </Text>

              {/* Note */}
              <div
                className="note-html mt-2 "
                dangerouslySetInnerHTML={{ __html: item.note }}
              />

              {/* Document */}
              {item.document?.fileName && (
                <div className="mt-2 ms-2">
                  <Title level={5} className="text-dark">
                    {intl.formatMessage({ id: "document.attached" })}
                  </Title>

                  <Text
                    className="ms-2 d-inline-block text-break cursor-pointer"
                    underline
                    strong
                    type="success"
                    role="button"
                    tabIndex={0}
                    onClick={() =>
                      downloadDocument({
                        filePath: item.document.filePath,
                        originFileName: item.document.originFileName,
                      })
                    }
                  >
                    {item.document.originFileName}
                  </Text>
                </div>
              )}

            </Card>
          ))
        )}

        {/* Compléments Section */}
        <Title level={3}>
          {intl.formatMessage({ id: "decision.complement.title" })}
        </Title>

        {isLoadingComplements ? (
          <Spin tip={intl.formatMessage({ id: "complement.loading" })}>
            <div className="min-h-50px" />
          </Spin>
        ) : isErrorComplements ? (
          <Text type="danger">
            {intl.formatMessage({ id: "decision.complement.error" })}
          </Text>
        ) : complements.length === 0 ? (
          <Text>{intl.formatMessage({ id: "complement.empty" })}</Text>
        ) : (
          complements.map((c: any, index: number) => (
            <Card
              key={c.id}
              className="mb-3 position-relative border-orange-custom"
              hoverable
            >
              <div
                className="badge-status status-warning-soft"
              >
                {intl.formatMessage({ id: "complement.badge" })}
              </div>

              <Text strong>
                {intl.formatMessage({ id: "complement.label" }, { index: index + 1 })}
              </Text>
              <br />

              <Text type="secondary" className="d-block">
                <ClockCircleOutlined className="text-yellow-custom" />{" "}
                {new Date(c.createdAt).toLocaleDateString("fr-FR")}
              </Text>

              <div
                className="note-html mt-2"
                dangerouslySetInnerHTML={{ __html: c.note }}
              />

              {c.document?.fileName && (
                <div className="mt-2">
                  <Title level={5} className="text-dark">
                    {intl.formatMessage({ id: "complement.documentTitle" })}
                  </Title>
                  <Link
                    href={`${process.env.NEXT_APP_ASSETS}/uploads/documents/${c.document.fileName}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="d-inline-block text-break"
                  >
                    <Text underline strong type="success">
                      {c.document.fileName}
                    </Text>
                  </Link>
                </div>
              )}
            </Card>
          ))
        )}


        {/* Button Row */}
        <div className="d-flex gap-2 justify-content-center">
          <Button
            type="primary"
            danger
            icon={<CloseCircleOutlined />}
            onClick={() => handleDesisionAdmin(false)}
          >
            {intl.formatMessage({ id: "admin.rejectRequest" })}
          </Button>

          <Button
            type="primary"
            className="orange"
            icon={<ReloadOutlined />}
            onClick={() => setOpenDemandeModal(true)}
          >
            {intl.formatMessage({ id: "admin.askComplement" })}
          </Button>

          <Button
            type="primary"
            icon={<CheckCircleOutlined />}
            onClick={() => handleDesisionAdmin(true)}
          >
            {intl.formatMessage({ id: "admin.acceptRequest" })}
          </Button>
        </div>
      </Card>

      {/* show modal desicion admin */}
      <DesicionRefusAcceptAdminModal
        open={PopupDesicion}
        onClose={() => setPopupDesicion(false)}
        desicion={desicionAdmin}
        applicationId={applicationId}
      />

      {/* {showPopup && decisionApproved !== null && ( */}
      <ResultatDemandePopup
        descision={decisionApproved}
        open={showPopup}
        onClose={() => setShowPopup(false)}
      />
      {/* )} */}

      <DemandeComplementModal
        open={openDemandeModal}
        onClose={() => setOpenDemandeModal(false)} // Close the modal
        applicationId={applicationId}
      />
    </>
  );
};

export default DecisionPage;
