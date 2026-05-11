import { deleteOperator } from "@/services/user";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button, message, Modal, Typography } from "antd";
import { useIntl } from "react-intl";
interface DeleteConfirmationProps {
  visible: boolean;
  onCancel: () => void;
  operatorToDelete?: any;
}

const { Title } = Typography;

const DeleteConfirmation: React.FC<DeleteConfirmationProps> = ({ visible, onCancel, operatorToDelete }) => {
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { mutate } = useMutation({
    mutationFn: deleteOperator,
    onSuccess: (res) => {
      message.success(res?.data?.message);
      queryClient.invalidateQueries({ queryKey: ["listoperator"] });
      onCancel();
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const handleDelete = () => {
    if (operatorToDelete !== null) {
      mutate(operatorToDelete);
    }
  };
  return (
    <Modal
      closable={true}
      open={visible}
      onCancel={onCancel}
      footer={null}
      maskClosable={true}
      centered
    >
      <Title level={2}>{intl.formatMessage({ id: 'structureList.modaldelete.title' })}</Title>

      <p className="delete-confirmation-text">
        {intl.formatMessage({ id: 'OperatorList.modaldelete.message' })} <br />
        {intl.formatMessage({ id: 'adminList.modaldelete.warning' })}<strong>{intl.formatMessage({ id: 'adminList.modaldelete.warning.irreversible' })}</strong>
      </p>
      <div className="d-flex justify-content-center gap-2">
        <Button onClick={onCancel}>{intl.formatMessage({ id: 'adminList.modaldelete.button.cancel' })}</Button>
        <Button type="primary" onClick={handleDelete}>
          {intl.formatMessage({ id: 'adminList.modaldelete.button.delete' })}
        </Button>
      </div>
    </Modal>
  );
};

export default DeleteConfirmation;
