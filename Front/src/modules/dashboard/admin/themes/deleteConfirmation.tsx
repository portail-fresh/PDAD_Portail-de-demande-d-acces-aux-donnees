import { deleteTheme } from "@/services/themes";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button, message, Modal, Typography } from "antd";
import { useIntl } from "react-intl";

const { Title } = Typography;
const DeleteConfirmation: React.FC<any> = ({
  visible,
  onCancel,
  themeToDelete,
}) => {
  const queryClient = useQueryClient();
  const intl = useIntl();
  const { mutate } = useMutation({
    mutationFn: deleteTheme,
    onSuccess: (res) => {
      message.success(res?.message);
      queryClient.invalidateQueries({ queryKey: ["listtheme"] });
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
    if (themeToDelete !== null) {
      mutate(themeToDelete);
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
      <Title level={2}>{intl.formatMessage({ id: 'theme.modaldelete.title' })}</Title>
      <p className="delete-confirmation-text">
        {intl.formatMessage({ id: 'theme.modaldelete.question' })} <br />
        <strong>{intl.formatMessage({ id: 'theme.modaldelete.warning' })}</strong>
      </p>
      <div className="d-flex justify-content-center gap-2">
        <Button onClick={onCancel}>
          {intl.formatMessage({ id: 'theme.modaldelete.cancel' })}
        </Button>
        <Button type="primary" onClick={handleDelete}>
          {intl.formatMessage({ id: 'theme.modaldelete.confirm' })}
        </Button>
      </div>


    </Modal>
  );
};

export default DeleteConfirmation;
