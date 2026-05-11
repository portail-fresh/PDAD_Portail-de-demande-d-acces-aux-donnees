
'use client';
const CkeditorComponent = dynamic(() => import('@/Idev/components/TextEditor/ckeditor'), {
  ssr: false,
});
import { customizeRequiredMark } from '@/Idev/helpers/commun';
import { getCommitteeEvaluations, postDecision } from '@/services/demande';
import { InboxOutlined } from '@ant-design/icons';
import { useMutation, useQuery } from '@tanstack/react-query';
import { Alert, Button, Checkbox, Form, message, Modal, Typography, Upload } from 'antd';
import dynamic from 'next/dynamic';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect, useState } from 'react';
import { useIntl } from 'react-intl';



interface DesicionRefusAcceptAdminModalProps {
  open: boolean;
  onClose: () => void;
  desicion: boolean;
  applicationId: string;
}


const DesicionRefusAcceptAdminModal: React.FC<DesicionRefusAcceptAdminModalProps> = ({ open, onClose, desicion, applicationId }) => {
  const [note, setNote] = useState<string>("");
  const [file, setFile] = useState<File | null>(null);
  const [copyAllChecked, setCopyAllChecked] = useState(false);
  const pathname = usePathname();
  const isDecisionPage = pathname?.endsWith("/decision");


  const router = useRouter();
  const intl = useIntl();
  const mutation = useMutation({
    mutationFn: ({ id, data }: { id: string; data: FormData }) => postDecision(id, data),
    onSuccess: () => {
      message.success(intl.formatMessage({ id: "ApplicationList.decision.success" }));
      onClose();
      router.push("/dashboard/projects");
    },
    onError: () => {
      message.error(intl.formatMessage({ id: "ApplicationList.decision.error" }));
    },
  });
  const handleSubmit = () => {
    if (!note.trim()) return;

    const formData = new FormData();
    formData.append("is_favorable", desicion ? "true" : "false");
    formData.append("note", note);
    if (file) {
      formData.append("document", file);
    }

    mutation.mutate({ id: applicationId, data: formData });
  };
  const {
    data: committeeAvis
  } = useQuery({
    queryKey: ["committeeEvaluations", applicationId],
    queryFn: () => getCommitteeEvaluations(applicationId),
    enabled: !!applicationId,
  });
  const { Title } = Typography;

  useEffect(() => {
    if (copyAllChecked && Array.isArray(committeeAvis)) {
      const combinedNotes = committeeAvis
        .map((item) => {
          const author = item.createdBy?.fullName || "Auteur inconnu";
          const note = item.note || "";
          return `<p><strong>${author} :</strong></p>${note}`;
        })
        .join("<hr />");

      setNote((prevNote) => prevNote + combinedNotes);
    }


  }, [copyAllChecked, committeeAvis]);


  function handleClose() {
    onClose();
    setNote("");
    setCopyAllChecked(false);
  }

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={open}
      onCancel={handleClose}
      footer={null}
      centered
      width={650}
    >
      <Title level={3}>
        {intl.formatMessage({
          id: desicion
            ? "ApplicationList.decision.title.accept"
            : "ApplicationList.decision.title.reject",
        })}
      </Title>

      <Alert
        message={intl.formatMessage({ id: "ApplicationList.decision.alert.title" })}
        description={intl.formatMessage({ id: desicion ? "approvalModal.text.approved" : "approvalModal.text.rejected" })}
        type="info"
        showIcon
        className='mb-3'
      />
      <Form requiredMark={customizeRequiredMark} layout="vertical">
        {isDecisionPage && (
          <Form.Item>
            <Checkbox
              className="copy-all-checkbox-wrapper"
              checked={copyAllChecked}
              onChange={(e) => setCopyAllChecked(e.target.checked)}
            >
              {intl.formatMessage({ id: "ApplicationList.decision.checkbox.copyAll" })}
            </Checkbox>
          </Form.Item>
        )}

        <Form.Item label={intl.formatMessage({ id: "ApplicationList.decision.label.note" })}>
          <CkeditorComponent
            value={note}
            onChange={(data: string) => setNote(data)}
            showToolbar={true}
            hideToolbarToggleButton={true}
          />

          <Upload.Dragger
            name="file"
            multiple={false}
            accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.xlsm,.pptx,.csv"
            fileList={
              file
                ? [
                  {
                    uid: "-1",
                    name: file.name,
                    status: "done",
                    originFileObj: file,
                  } as any,
                ]
                : []
            }
            beforeUpload={(newFile) => {
              setFile(newFile);
              return false;
            }}
            onRemove={() => setFile(null)}
            showUploadList={{ showRemoveIcon: true }}
            className="radius-top-0"

          >
            <div className="d-flex justify-content-center flex-column align-items-center">
              <InboxOutlined className="eval-icon"  />
              <Typography.Text>
                {intl.formatMessage({ id: "ApplicationList.decision.upload.text" })}
              </Typography.Text>
              <Typography.Text>
                {intl.formatMessage({ id: "documentspace.uploadfile.drag.hint" })}
              </Typography.Text>
            </div>
          </Upload.Dragger>
        </Form.Item>
      </Form>

      <div className="d-flex justify-content-center gap-2">
        <Button onClick={handleClose}>
          {intl.formatMessage({ id: "ApplicationList.decision.button.cancel" })}
        </Button>
        <Button
          type="primary"
          onClick={handleSubmit}
          disabled={!note.trim()}
          loading={mutation.isPending}
        >
          {intl.formatMessage({
            id: desicion
              ? "ApplicationList.decision.button.accept"
              : "ApplicationList.decision.button.reject"
          })}
        </Button>
      </div>
    </Modal>
  );
};

export default DesicionRefusAcceptAdminModal;

