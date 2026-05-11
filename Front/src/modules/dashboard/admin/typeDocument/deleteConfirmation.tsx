import { deleteTypeDocument } from "@/services/typeDocument";
import { useQueryClient, useMutation } from "@tanstack/react-query";
import { Button, message, Modal, Typography } from "antd";
import { useIntl } from "react-intl";

const { Title } = Typography;
const DeleteConfirmation: React.FC<any> = ({
  visible,
  onCancel,
  documentToDelete,
}) => {
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { mutate, isPending } = useMutation({
    mutationFn: deleteTypeDocument,
    onSuccess: (res) => {
      message.success(res?.message);
      queryClient.invalidateQueries({ queryKey: ["listtypedocument"] });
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
    if (documentToDelete !== null) {
      mutate(documentToDelete);
    }
  };
  return (
    <Modal
      closable={true}
      open={visible}
      onCancel={onCancel}
      centered
      className="delete-confirmation-modal"
      footer={null}
    >
      <Title level={2}>{intl.formatMessage({ id: 'typesdocument.modaldelete.title' })}</Title>

      <p className="delete-confirmation-text">
        {intl.formatMessage({ id: 'typesdocument.modaldelete.question' })} <br />
        <strong>{intl.formatMessage({ id: 'typesdocument.modaldelete.warning' })}</strong>
      </p>

      <div className="d-flex justify-content-center gap-2">
        <Button onClick={onCancel}>
          {intl.formatMessage({ id: 'typesdocument.modaldelete.cancel' })}
        </Button>
        <Button
          type="primary"
          className="standard-button"
          onClick={handleDelete}
          loading={isPending}
        >
          {intl.formatMessage({ id: 'typesdocument.modaldelete.confirm' })}
        </Button>
      </div>
    </Modal>

  );
};

export default DeleteConfirmation;
