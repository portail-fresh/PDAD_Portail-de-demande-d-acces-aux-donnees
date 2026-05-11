import { deletComite } from "@/services/commitee";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button, Modal, Typography, message } from "antd";
import { useIntl } from "react-intl";

const { Title } = Typography;

const DeleteConfirmation: React.FC<any> = ({ visible, onCancel, comiteToDelete }) => {
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { mutate } = useMutation({
    mutationFn: deletComite,
    onSuccess: (res) => {
      message.success(res?.data?.message);
      queryClient.invalidateQueries({ queryKey: ["listcomitelist"] });
      onCancel();
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
      onCancel();
    },
  });

  const handleDelete = () => {
    if (comiteToDelete !== null) {
      mutate(comiteToDelete);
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
      <Title level={2}>{intl.formatMessage({ id: 'structureList.modaldelete.title' })}</Title>
      <p className="delete-confirmation-text">
        {intl.formatMessage({ id: 'committeeList.modaldelete.message' })} <br />
        {intl.formatMessage({ id: 'modaldelete.warning' })} <strong>{intl.formatMessage({ id: 'modaldelete.warning.irreversible' })}</strong>.
      </p>
      <div className="d-flex justify-content-center gap-2">
        <Button onClick={onCancel}>{intl.formatMessage({ id: 'modaldelete.button.cancel' })}</Button>
        <Button type="primary" onClick={handleDelete}>
          {intl.formatMessage({ id: 'modaldelete.button.delete' })}
        </Button>
      </div>
    </Modal>
  );
};

export default DeleteConfirmation;


