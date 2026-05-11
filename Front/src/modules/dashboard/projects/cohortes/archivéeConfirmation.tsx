import { deleteCohort } from "@/services/cohorte";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Modal, Button, message, Typography } from "antd";
import { useIntl } from "react-intl";
interface DeleteConfirmationProps {
  visible: boolean;
  onCancel: () => void;
  cohortToDelete: any;
}

const { Title } = Typography;

const ArchivedConfirmation: React.FC<DeleteConfirmationProps> = ({ visible, onCancel, cohortToDelete }) => {
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { mutate } = useMutation({
    mutationFn: deleteCohort,
    onSuccess: (res) => {
      message.success(res?.message);
      queryClient.invalidateQueries({ queryKey: ["cohortes"] });
      onCancel();
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "api.error.generic" });
      message.error(errorMessage);
    },
  });

  const handleDelete = () => {
    if (cohortToDelete !== null) {
      mutate(cohortToDelete);
    }
  };

  return (
    <Modal
      closable={true}
      open={visible}
      onCancel={onCancel}
      centered
      maskClosable={true}
      footer={null}
    >
      <Title level={2}>
        {intl.formatMessage({ id: "Cohorte.archiveModal.title" })}
      </Title>
      <p className="delete-confirmation-text">
        {intl.formatMessage({ id: "Cohorte.archiveModal.message" })}
      </p>
      <div className="d-flex justify-content-center gap-2">
        <Button onClick={onCancel}>
          {intl.formatMessage({ id: "Cohorte.archiveModal.cancel" })}
        </Button>
        <Button type="primary" onClick={handleDelete}>
          {intl.formatMessage({ id: "Cohorte.archiveModal.confirm" })}
        </Button>
      </div>
    </Modal>
  );
};

export default ArchivedConfirmation;
