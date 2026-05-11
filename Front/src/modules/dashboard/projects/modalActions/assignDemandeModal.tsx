'use client';

import { Alert, Button, message, Modal, Select, Typography } from "antd";
import { useState } from "react";
import DesicionRefusAcceptAdminModal from "./desicionRefusAcceptAdminModal";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { getComiteList } from "@/services/commitee";
import { assignApplication, sendToEvaluation } from "@/services/demande";
import { getOperatorList } from "@/services/user";
import { useIntl } from "react-intl";

const { Text, Title } = Typography;
const { Option } = Select;

const AssignDemandeModal: React.FC<AssignModalProps> = ({ open, onClose, demande }) => {
  const [selectedUsers, setSelectedUsers] = useState<number[]>([]);
  const [selectedCommittees, setSelectedCommittees] = useState<number[]>([]);
  const [selectedDM, setSelectedDM] = useState<number[]>([]);

  const [showAssignSuccess, setShowAssignSuccess] = useState(false);
  const [showRefuseConfirmation, setShowRefuseConfirmation] = useState(false);
  const [desicionAdmin, setDesicionAdmin] = useState(false);
  const [PopupDesicion, setPopupDesicion] = useState(false);
  const [overrideStatus, setOverrideStatus] = useState<string | null>(null);

  const computedStatus = overrideStatus ?? demande?.statusKey;

  const handleDesisionAdmin = (des: boolean) => {
    setDesicionAdmin(des)
    setPopupDesicion(true)
  }

  const {
    data: operatorData,
    isLoading: loadingOperators,
  } = useQuery({
    queryKey: ["operators", open, demande?.cohortId],
    queryFn: () => getOperatorList({ compact: true, cohortId: demande?.cohortId ? Number(demande?.cohortId) : undefined, nbPage: 1, itemsPerPage: 100 }),
    enabled: open && !!demande?.cohortId, // only fetch si le modal is openeeedd
  });
  const users = operatorData ?? [];
  const intl = useIntl();

  const {
    data: comiteData,
  } = useQuery({
    queryKey: ["committees", open, demande?.cohortId],
    queryFn: () => getComiteList({ compact: true, cohortId: demande?.cohortId ? Number(demande?.cohortId) : undefined, nbPage: 1, itemsPerPage: 100 }),
    enabled: open,
  });

  const committees = comiteData ?? [];

  const queryClient = useQueryClient();

  const assignMutation = useMutation({
    mutationFn: ({ id, userIds, committeeIds }: { id: string; userIds: number[]; committeeIds: number[] }) =>
      assignApplication(id, { userIds, committeeIds }),
    onSuccess: (res: any) => {
      message.success(res?.message);
      queryClient.invalidateQueries({ queryKey: ["projectList"] });
      setShowAssignSuccess(false);
      onClose();
    },
    onError: () => {
      Modal.error({
        title: intl.formatMessage({ id: "api.error.title" }),
        content: intl.formatMessage({ id: "api.error.generic" }),
      });
    },
  });

  const assignDispo = computedStatus === "approved" || computedStatus === "data_accessible";

  const assignationTypeKey =
    computedStatus === "instruction" || computedStatus === "inquiry_requested"
      ? "instruction"
      : assignDispo
        ? "mise_a_disposition"
        : "evaluation";

  const tooltipTitle =
    computedStatus === "instruction" || computedStatus === "inquiry_requested"
      ? intl.formatMessage({ id: "ApplicationList.tooltips.assignation.instruction" })
      : assignDispo
        ? intl.formatMessage({ id: "ApplicationList.tooltips.assignation.mise_a_disposition" })
        : intl.formatMessage({ id: "ApplicationList.tooltips.assignation.evaluation" });

  const [isModalOpen, setIsModalOpen] = useState(false);


  const isDisabled =
    assignDispo
      ? selectedDM.length === 0
      : selectedUsers.length === 0 && selectedCommittees.length === 0;

  const sendToEvaluationMutation = useMutation({
    mutationFn: (id: string) => sendToEvaluation(id),
    onSuccess: () => {
      Modal.success({
        title: intl.formatMessage({ id: "ApplicationList.evaluation.success.title" }),
        content: intl.formatMessage({ id: "ApplicationList.evaluation.success.content" }),
      });
      queryClient.invalidateQueries({ queryKey: ["projectList"] });
      onClose();
    },
    onError: (error: any) => {
      const message = error?.response?.data?.message
      Modal.error({
        title: "",
        content: message,
      });
    },
  });

  return (
    <>
      <Modal
        closable={true}
        maskClosable={true}
        open={open}
        onCancel={() => {
          onClose()
          setSelectedUsers([]);
          setSelectedCommittees([]);
          setSelectedDM([]);
        }}
        title={null}
        footer={null}
        centered
        width={650}
      >
        <div className="">
          <h2 className="standard-modal__title">{tooltipTitle}</h2>

          {/* btn passed to evoluation */}
          {(computedStatus === "instruction" || computedStatus === "inquiry_requested") &&
            <div className="d-flex justify-content-end mb-2">
              <Button type="primary"
                onClick={() => setIsModalOpen(true)}>
                {intl.formatMessage({ id: "ApplicationList.assignation.goToEvaluation" })}
              </Button>
            </div>
          }

          {assignDispo ? (
            <Alert
              message={intl.formatMessage({ id: "ApplicationList.alert.assignation.title" })}
              description={intl.formatMessage({ id: "ApplicationList.alert.assignation.validated" })}
              type="info"
              showIcon
              className="alertBloc"
            />
          ) : (
            <Alert
              message={intl.formatMessage({ id: "ApplicationList.alert.assignation.title" })}
              description={intl.formatMessage(
                { id: "ApplicationList.alert.assignation.generic" },
                { assignationType: intl.formatMessage({ id: `ApplicationList.status.${assignationTypeKey}` }) }
              )}
              type="info"
              showIcon
              className="alertBloc"
            />
          )}

          {demande && (
            <div className="standard-modal__info">
              <div>
                <Text strong>{intl.formatMessage({ id: "ApplicationList.details.reference" })} :</Text> {demande.reference}
              </div>
              <div>
                <Text strong>{intl.formatMessage({ id: "ApplicationList.details.project" })} :</Text> {demande.title}
              </div>
              <div>
                <Text strong>{intl.formatMessage({ id: "ApplicationList.details.acronym" })} :</Text> {demande.acronym}
              </div>
              <div>
                <Text strong>{intl.formatMessage({ id: "ApplicationList.details.date" })} :</Text> {demande.createdAt?.split(" ")[0].split("-").reverse().join("/")}
              </div>
              <div>
                <Text strong>{intl.formatMessage({ id: "ApplicationList.details.initiatedBy" })} :</Text> {demande.fullName}
              </div>
              <div>
                <Text strong>{intl.formatMessage({ id: "ApplicationList.details.cohort" })} :</Text> {demande.cohortes}
              </div>
            </div>
          )}

          {computedStatus !== "approved" && computedStatus !== "data_accessible" ?
            (
              <>
                <div className="my-3">
                  <Text strong>
                    {intl.formatMessage(
                      { id: "ApplicationList.assignation.title" },
                      {
                        assignationType: intl.formatMessage({
                          id: `ApplicationList.status.${assignationTypeKey}`
                        }),
                      }
                    )}
                  </Text>

                  <Select
                    mode="multiple"
                    className="w-100"
                    placeholder={intl.formatMessage({ id: "ApplicationList.assignation.placeholder" })}
                    value={selectedUsers}
                    onChange={(val) => setSelectedUsers(val)}
                    loading={loadingOperators}
                    optionFilterProp="children"
                  >
                    {users.map((user: any) => (
                      <Option key={user.id} value={user.id}>
                        {user.firstname} {user.lastname}
                      </Option>
                    ))}
                  </Select>
                </div>

                <div className="my-3">
                  <Text strong>
                    {intl.formatMessage(
                      { id: "ApplicationList.assignation.committees.title" },
                      {
                        assignationType: intl.formatMessage({
                          id: `ApplicationList.status.${assignationTypeKey}`,
                        }),
                      }
                    )}
                  </Text>

                  <Select
                    mode="multiple"
                    className="w-100"
                    placeholder={intl.formatMessage({ id: "ApplicationList.assignation.committees.placeholder" })}
                    value={selectedCommittees}
                    onChange={(val) => setSelectedCommittees(val)}
                    optionFilterProp="children"
                  >
                    {committees.map((group: any) => (
                      <Option key={group.id} value={group.id}>
                        {group.name}
                      </Option>
                    ))}
                  </Select>
                </div>
              </>
            ) : (
              <div className="my-3">
                <Text strong>
                  {intl.formatMessage({ id: "ApplicationList.assignation.dm.title" })}
                </Text>
                <Select
                  mode="multiple"
                  className="w-100"
                  placeholder={intl.formatMessage({ id: "ApplicationList.assignation.dm.placeholder" })}
                  value={selectedDM}
                  onChange={(val) => setSelectedDM(val)}
                  optionFilterProp="children"
                >
                  {users.map((user: any) => (
                    <Option key={user.id} value={user.id}>
                      {user.firstname} {user.lastname}
                    </Option>
                  ))}
                </Select>
              </div>
            )
          }

          <div className="d-flex justify-content-end mt-3 gap-2">
            {assignDispo ? (
              <Button onClick={onClose}>
                {intl.formatMessage({ id: "ApplicationList.buttons.close" })}
              </Button>
            ) : (
              computedStatus !== "new" && (
                <Button danger onClick={() => handleDesisionAdmin(false)}>
                  {intl.formatMessage({ id: "ApplicationList.buttons.reject" })}
                </Button>
              )
            )}

            <Button
              type="primary"
              disabled={isDisabled}
              onClick={() => setShowAssignSuccess(true)}
            >
              {intl.formatMessage({ id: "ApplicationList.buttons.confirmAssignation" })}
            </Button>
          </div>
        </div>
      </Modal>
      {/* show modal desicion admin */}
      <DesicionRefusAcceptAdminModal
        open={PopupDesicion}
        onClose={() => { setPopupDesicion(false); onClose(); queryClient.invalidateQueries({ queryKey: ["projectList"] }); }}
        desicion={desicionAdmin}
        applicationId={demande?.key ?? ""}
      />

      {/* Confirmation Modal */}
      <Modal open={isModalOpen} footer={null} closable={true} maskClosable={true} centered onCancel={() => setIsModalOpen(false)}>
        <div>
          <Title level={3}>
            {intl.formatMessage({ id: "ApplicationList.confirmationModal.title" })}
          </Title>
          <Text type="secondary">
            {intl.formatMessage({ id: "ApplicationList.confirmationModal.description" })}
          </Text>
          <div className="d-flex justify-content-center gap-2 mt-3">
            <Button
              type="default"
              onClick={() => setIsModalOpen(false)}
            >
              {intl.formatMessage({ id: "ApplicationList.confirmationModal.cancel" })}
            </Button>
            <Button
              type="primary"
              onClick={() => {
                if (demande?.key) {
                  sendToEvaluationMutation.mutate(demande.key);
                }
                setIsModalOpen(false);
              }}
            >
              {intl.formatMessage({ id: "ApplicationList.confirmationModal.confirm" })}
            </Button>
          </div>
        </div>
      </Modal>

      {/* Refuse Confirmation Modal */}
      <Modal open={showRefuseConfirmation} footer={null} closable={true} maskClosable={true} centered >
        <div>
          <Title level={3}>
            {intl.formatMessage({ id: "ApplicationList.refuseModal.title" })}
          </Title>
          <Text type="secondary">
            {intl.formatMessage({ id: "ApplicationList.refuseModal.description" })}
          </Text>

          <div className="d-flex justify-content-center gap-2 mt-3">
            <Button
              type="default"
              onClick={() => setShowRefuseConfirmation(false)}
            >
              {intl.formatMessage({ id: "ApplicationList.refuseModal.cancel" })}
            </Button>
            <Button
              type="primary"
              onClick={() => {
                setShowRefuseConfirmation(false);
                setShowAssignSuccess(false);
                onClose();
              }}
            >
              {intl.formatMessage({ id: "ApplicationList.refuseModal.confirm" })}
            </Button>
          </div>
        </div>
      </Modal>

      {/* Success Modal for Assignation */}
      <Modal open={showAssignSuccess} footer={null} closable={true} maskClosable={true} centered>
        <div>
          <Title level={3}>{tooltipTitle}</Title>
          <Text type="secondary">
            {intl.formatMessage({ id: "ApplicationList.assignModal.description" })}
          </Text>
          <div className="d-flex justify-content-center gap-2 mt-3">
            <Button
              type="default"
              onClick={() => setShowAssignSuccess(false)}
            >
              {intl.formatMessage({ id: "ApplicationList.assignModal.cancel" })}
            </Button>
            <Button
              type="primary"
              loading={assignMutation.isPending}
              onClick={() => {
                assignMutation.mutate({
                  id: demande?.key ?? "",
                  userIds: assignDispo ? selectedDM : selectedUsers,
                  committeeIds: selectedCommittees,
                });
                setSelectedCommittees([]);
                setSelectedUsers([]);
                setSelectedDM([]);
              }}
            >
              {intl.formatMessage({ id: "ApplicationList.assignModal.confirm" })}
            </Button>
          </div>
        </div>
      </Modal>
    </>
  );
};

export default AssignDemandeModal;
