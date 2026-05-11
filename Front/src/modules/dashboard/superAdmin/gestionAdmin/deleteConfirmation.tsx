import { archiveAdministrator } from "@/services/admin";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button, message, Modal, Typography } from "antd";
import { useIntl } from "react-intl";

const { Title } = Typography;

// Delete confirmation modal component
const DeleteConfirmation: React.FC<any> = ({
  visible,
  onCancel,
  adminToDelete
}) => {
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { mutate } = useMutation({
    mutationFn: archiveAdministrator,
    onSuccess: (res) => {
      message.success(res?.message);
      queryClient.invalidateQueries({ queryKey: ["listadmin"] });
      onCancel();
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const handleDelete = () => {
    if (adminToDelete !== null) {
      mutate(adminToDelete);
    }
  };

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      onCancel={onCancel}
      centered
      footer={null}
    >
      <Title level={2}>{intl.formatMessage({ id: 'adminList.modaldelete.title' })}</Title>

      <p className="delete-confirmation-text">
        {intl.formatMessage({ id: 'adminList.modaldelete.message' })}<br />
        {intl.formatMessage({ id: 'adminList.modaldelete.warning' })} <strong>{intl.formatMessage({ id: 'adminList.modaldelete.warning.irreversible' })}</strong>.
      </p>

      <div className="d-flex justify-content-center gap-2">
        <Button onClick={onCancel}> {intl.formatMessage({ id: 'adminList.modaldelete.button.cancel' })}</Button>
        <Button type="primary" className="standard-button" onClick={handleDelete}>
          {intl.formatMessage({ id: 'adminList.modaldelete.button.delete' })}
        </Button>
      </div>
    </Modal>
  );
};

export default DeleteConfirmation;
