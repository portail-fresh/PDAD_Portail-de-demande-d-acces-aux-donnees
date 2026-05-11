

import { customizeRequiredMark } from '@/Idev/helpers/commun';
import { evaluateApplication } from '@/services/demande';
import { CheckCircleTwoTone, CloseCircleTwoTone, InboxOutlined } from '@ant-design/icons';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Button, Form, message, Modal, Tooltip, Typography, Upload } from 'antd';
import dynamic from 'next/dynamic';
import { useRouter } from 'next/navigation';
import { useState } from 'react';
import { useIntl } from 'react-intl';
const CkeditorComponent = dynamic(() => import('@/Idev/components/TextEditor/ckeditor'), {
  ssr: false,
});
const { Title, Text } = Typography;

const AddEvalModal: React.FC<AddEvalModalProps> = ({ open, onClose, applicationId }) => {
  const router = useRouter();
  const [evaluationText, setEvaluationText] = useState('');
  const [decision, setDecision] = useState<string | null>(null);
  const [uploadedFile, setUploadedFile] = useState<File | null>(null);
  const queryClient = useQueryClient()
  const intl = useIntl();
  const mutation = useMutation({
    mutationFn: ({ id, data }: { id: string; data: FormData }) =>
      evaluateApplication(id, data),
    onSuccess: () => {
      onClose();
      router.push("/dashboard/projects");
      queryClient.invalidateQueries({ queryKey: ["projectList"] });
    },
    onError: (err: any) =>
      message.error(err?.response?.data?.message || err?.message),
  });

  const handleSubmit = () => {
    if (!decision || !evaluationText.trim()) return;

    const formData = new FormData();
    formData.append("is_favorable", decision === "favorable" ? "true" : "false");
    formData.append("note", evaluationText);
    if (uploadedFile) {
      formData.append("document", uploadedFile);
    }

    mutation.mutate({ id: applicationId, data: formData });
  };

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={open}
      onCancel={onClose}
      footer={null}
      centered
      width={650}
    >
      <Title level={3}>{intl.formatMessage({ id: 'evaluationModal.title' })}</Title>
      {/* Content layer */}
      <Form requiredMark={customizeRequiredMark} layout="vertical">
        <Form.Item>
          <CkeditorComponent
            value={evaluationText}
            onChange={setEvaluationText}
            showToolbar={true}
            hideToolbarToggleButton={true}
          />
        </Form.Item>
        <Form.Item label={intl.formatMessage({ id: 'evaluationModal.upload.label' })}>
          <Upload.Dragger
            name="file"
            multiple={false}
            accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.xlsm,.pptx,.csv"
            beforeUpload={(file) => {
              setUploadedFile(file);
              return false;
            }}
            showUploadList={{
              showRemoveIcon: true,
            }}
          >
            <div className="d-flex justify-content-center flex-column align-items-center">
              <InboxOutlined className="eval-icon" />
              <Text>{intl.formatMessage({ id: 'evaluationModal.upload.text.clickOrDrag' })}</Text>
              <Text>
                {intl.formatMessage({ id: 'documentspace.uploadfile.drag.hint' })}
              </Text>
            </div>
          </Upload.Dragger>
        </Form.Item>
        <div className="d-flex justify-content-center mb-5 gap-4">
          <Tooltip title={intl.formatMessage({ id: 'evaluationModal.tooltip.favorable' })} placement="topRight">
            <CheckCircleTwoTone
              twoToneColor={decision === "favorable" ? "#28a745" : "#888"}
              onClick={() => setDecision("favorable")}
              className="decision-btn"
            />
          </Tooltip>
          <Tooltip title={intl.formatMessage({ id: 'evaluationModal.tooltip.defavorable' })} placement="topRight">
            <CloseCircleTwoTone
              twoToneColor={decision === "defavorable" ? "#dc3545" : "#888"}
              onClick={() => setDecision("defavorable")}
              className="decision-btn"
            />
          </Tooltip>
        </div>
        <div className="d-flex justify-content-center gap-2">
          <Button
            onClick={onClose}
          >
            {intl.formatMessage({ id: 'AssignModal.button.cancel' })}
          </Button>
          <Tooltip placement="topRight">
            <Button type="primary"
              disabled={(!evaluationText.trim() || !decision)}

              onClick={() => {
                handleSubmit();
              }}
            >

              {intl.formatMessage({ id: 'evaluationModal.button.submit' })}
            </Button>
          </Tooltip>
        </div>
      </Form>
    </Modal>
  );
};

export default AddEvalModal;

