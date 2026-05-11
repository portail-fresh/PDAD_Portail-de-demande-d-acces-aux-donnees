"use client";

import { Modal, Typography, Alert, Form, Button, Upload, message } from "antd";
import dynamic from "next/dynamic";
import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { postEligibilityDecision } from "@/services/demande";
import { useRouter } from "next/navigation";
import { useIntl } from "react-intl";

const { Title, Text } = Typography;
const CkeditorComponent = dynamic(
  () => import("@/Idev/components/TextEditor/ckeditor"),
  {
    ssr: false,
  }
);

interface DesicionModalProps {
  open: boolean;
  onClose: () => void;
  isAccept: boolean;
  applicationId: string;
}

const DesicionModal: React.FC<DesicionModalProps> = ({
  open,
  onClose,
  isAccept,
  applicationId,
}) => {
  const [note, setNote] = useState("");
  const router = useRouter();
  const queryClient = useQueryClient();
  const intl = useIntl();
  const mutation = useMutation({
    mutationFn: (payload: {
      id: string;
      data: { is_eligible: boolean; note: string };
    }) => postEligibilityDecision(payload.id, payload.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["projectList"] });
      onClose();
      router.push("/dashboard/projects");
    },
    onError: () => {
      message.error(intl.formatMessage({ id: "ApplicationList.decisionModal.error" }));
    }
  });

  const handleSubmit = () => {
    if (!note.trim()) return;
    const data = {
      is_eligible: isAccept,
      note,
    };
    mutation.mutate({ id: applicationId, data });
    message.success(intl.formatMessage({ id: "ApplicationList.eligibility.success" }));
    onClose();
    router.push('/dashboard/projects');
  };

  return (
    <Modal
      open={open}
      onCancel={onClose}
      closable={true}
      maskClosable={true}
      footer={null}
      centered
      width={650}
    >
      <Title level={3}>
        {intl.formatMessage({
          id: isAccept
            ? "ApplicationList.eligibilityModal.title.accept"
            : "ApplicationList.eligibilityModal.title.reject"
        })}
      </Title>

      <Alert
        message={intl.formatMessage({ id: "ApplicationList.eligibilityModal.alert.title" })}
        description={intl.formatMessage({ id: "ApplicationList.eligibilityModal.alert.description" })}
        type="info"
        showIcon
        className="mb-3"
      />

      <Form layout="vertical">
        <Form.Item label={intl.formatMessage({ id: "ApplicationList.form.label.reasonedDecision" })}>
          <CkeditorComponent
            value={note}
            onChange={(data: string) => setNote(data)}
            showToolbar={true}
            hideToolbarToggleButton={true}
          />
        </Form.Item>
      </Form>

      <div className="d-flex justify-content-center gap-2 mt-3">
        <Button onClick={onClose}>
          {intl.formatMessage({ id: "ApplicationList.buttons.cancel" })}
        </Button>
        <Button
          type="primary"
          disabled={!note.trim()}
          onClick={handleSubmit}
          loading={mutation.isPending}
        >
          {intl.formatMessage({
            id: isAccept
              ? "ApplicationList.buttons.acceptRequest"
              : "ApplicationList.buttons.rejectRequest"
          })}
        </Button>
      </div>
    </Modal>
  );
};

export default DesicionModal;
