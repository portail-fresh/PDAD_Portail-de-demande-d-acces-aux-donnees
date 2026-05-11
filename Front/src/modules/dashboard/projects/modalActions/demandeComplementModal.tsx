'use client';

import { SendOutlined } from "@ant-design/icons";
import { Button, Input, Modal, Tooltip, Typography, message as antdMessage } from "antd";
import { useRouter, useParams } from 'next/navigation';
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { sendComplementRequest } from "@/services/admin";
import { useIntl } from "react-intl";

const { Title } = Typography;
const { TextArea } = Input;

const DemandeComplementModal: React.FC<AddDemandeComplementModalProps> = ({ open, onClose, applicationId }) => {
  const [message, setMessage] = useState("");
  const router = useRouter();
  const params = useParams();
  const queryClient = useQueryClient()
  const intl = useIntl();
  const { mutate: sendRequest, isPending } = useMutation({
    mutationFn: sendComplementRequest,
    onSuccess: () => {
      antdMessage.success(intl.formatMessage({ id: "complement.success" }));
      onClose();
      router.push("/dashboard/projects");
      queryClient.invalidateQueries({ queryKey: ["projectList"] });
    },
    onError: () => {
      antdMessage.error(intl.formatMessage({ id: "complement.error" }));
    },
  });

  const handleSend = () => {
    if (!message.trim()) return;
    sendRequest({ id: applicationId, text: message });
  };

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={open}
      onCancel={onClose}
      footer={null}
      centered
    >
      <Title level={3}>{intl.formatMessage({ id: "complement.title" })}</Title>

      <TextArea
        className="mt-4"
        rows={4}
        placeholder={intl.formatMessage({ id: "complement.placeholder" })}
        value={message}
        onChange={(e) => setMessage(e.target.value)}
      />

      <div className="d-flex justify-content-center mt-3 gap-2">
        <Button onClick={onClose} size="large">
          {intl.formatMessage({ id: "common.cancel" })}
        </Button>
        <Tooltip
          title={
            !message.trim()
              ? intl.formatMessage({ id: "complement.tooltip.empty" })
              : intl.formatMessage({ id: "complement.tooltip.send" })
          }
          placement="topRight"
        >
          <Button
            type="primary"
            className="standard-button icon-button"
            onClick={handleSend}
            loading={isPending}
            disabled={!message.trim()}
          >
            <SendOutlined />
          </Button>
        </Tooltip>
      </div>
    </Modal>
  );
};

export default DemandeComplementModal;
