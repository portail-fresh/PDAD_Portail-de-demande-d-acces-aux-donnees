"use client";

import { useAuth } from "@/contexts/AuthContext";
import {
  getApplicationDecisionDetails,
  getCommitteeEvaluations,
} from "@/services/demande";
import { downloaddecisionDocument, downloadDocument } from "@/services/download";
import {
  CheckCircleTwoTone,
  ClockCircleOutlined,
  CloseCircleTwoTone,
} from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import {  Card, Spin, Typography } from "antd";
import { useParams } from "next/navigation";
import { useIntl } from "react-intl";

const { Title, Text } = Typography;

const FinalAvisSteps: React.FC<FinalAvisStepsProps> = () => {
  const intl = useIntl();
  const { role } = useAuth();
  const params = useParams();
  const applicationId = Array.isArray(params.slug)
    ? params.slug[0]
    : params.slug;
  const { data, isLoading, isError } = useQuery({
    queryKey: ["decisionDetails", applicationId],
    queryFn: () => {
      if (!applicationId) throw new Error("Missing application ID");
      return getApplicationDecisionDetails(applicationId);
    },
    enabled: !!applicationId,
  });
  const {
    data: committeeAvis,
    isLoading: isLoadingAvis,
    isError: isErrorAvis,
  } = useQuery({
    queryKey: ["committeeEvaluations", applicationId],
    queryFn: () => getCommitteeEvaluations(applicationId),
    enabled: !!applicationId,
  });

  if (isLoading) return <Spin />
  if (isError || !data)
    return <Text>{intl.formatMessage({ id: "error.loadData" })}</Text>;

  const isRejected = data.givingOpinion === "Défavorable";

  return (
    <>
      {/* Validation Status Card */}
      <Card className="mb-3">
        <div className="d-flex justify-content-center flex-column align-items-center">
          {isRejected ? (
            <CloseCircleTwoTone
              twoToneColor="#fe5442"
              className="fs-48"
            />
          ) : (
            <CheckCircleTwoTone
              twoToneColor="#52c41a"
              className="fs-48"
            />
          )}
          <Title level={3} className="mt-2">
            {isRejected
              ? intl.formatMessage({ id: "decision.rejected" })
              : intl.formatMessage({ id: "decision.approved" })}
          </Title>
        </div>
      </Card>

      {/*Admin Decision  */}
      <Card hoverable className="decision-card mb-3 p-4 shadow-sm">
        <div className=" mb-3">
          <Title level={4} className="m-0 standard-title">
            {intl.formatMessage({ id: "decision.adminTitle" })}
          </Title>
        </div>
        <div className="decision-date d-flex align-items-center gap-2 mt-2 mt-md-0">
          <ClockCircleOutlined className="text-yellow-custom" />
          <Text>{new Date(data.decisionDate?.date).toLocaleDateString("fr-FR")}</Text>
        </div>

        {data.expertName && (
          <Text strong className="mb-2 d-block">
            {data.expertName}
          </Text>
        )}

        <div className="note-html formatted-note mt-3" dangerouslySetInnerHTML={{ __html: data.note }} />
        {data.documentFilename && data.documentPath && (
          <div className="mt-3">
            <Text strong className="d-block mb-1">
              {intl.formatMessage({ id: "document.attached" })}
            </Text>

            <Text
              underline
              strong
              type="success"
              role="button"
              tabIndex={0}
              className="d-inline-block text-break cursor-pointer"
              onClick={() =>
                downloaddecisionDocument({
                  documentPath: data.documentPath,
                  originFileName: data.originFileName,
                })
              }
            >
              {data.originFileName}
            </Text>
          </div>
        )}

      </Card>

      {!role.includes("ROLE_RESEARCHER") &&

        <Card className="mb-3 p-4 shadow-sm">
          <Title level={3} className="mb-4 mt-3 ms-4 standard-title">
            {intl.formatMessage({ id: "committee.reviewTitle" })}
          </Title>

          {isLoadingAvis ? (
            <Spin />
          ) : isErrorAvis ? (
            <Text type="danger">
              {intl.formatMessage({ id: "committee.errorLoading" })}
            </Text>
          ) : committeeAvis.length === 0 ? (
            <Text>
              {intl.formatMessage({ id: "committee.noReviews" })}
            </Text>
          ) : (
            committeeAvis.map((item: any) => (
              <Card hoverable key={item.id} className="mb-3 position-relative">
                {/* Status Badge */}
                <div
                  className={`badge-status ${item.isFavorable === "Défavorable" ? "rejected" : ""
                    }`}
                >
                  {item.isFavorable}
                </div>

                {/* Name */}
                <Title level={4}>{item.createdBy.fullName}</Title>

                {/* Date */}
                <Text type="secondary" className="d-block">
                  <ClockCircleOutlined className="text-yellow-custom" />
                  {new Date(item.createdAt).toLocaleDateString("fr-FR")}
                </Text>

                {/* Note */}
                <div
                  className="note-html mt-2"
                  dangerouslySetInnerHTML={{ __html: item.note }}
                />

                {/* Document */}
                {item.document?.fileName && (
                  <div className="mt-2">
                    <Title level={5} className="text-dark">
                      {intl.formatMessage({ id: "document.attached" })}
                    </Title>
                    <Text
                      underline
                      strong
                      type="success"
                      role="button"
                      tabIndex={0}
                      className="d-inline-block text-break cursor-pointer"
                      onClick={() => downloadDocument(item.document)}
                    >
                      {item.document.fileName}
                    </Text>
                  </div>
                )}

              </Card>
            ))

          )}
        </Card>
      }

    </>
  );
};

export default FinalAvisSteps;
