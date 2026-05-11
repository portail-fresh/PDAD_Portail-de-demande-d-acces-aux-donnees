import { Button, Modal, Typography } from "antd";
import { useIntl } from "react-intl";

interface DeleteConfirmationProps {
  visible: boolean;
  onCancel: () => void;
  onConfirm: () => void;
}

const { Title } = Typography;

const DeleteConfirmationStructure: React.FC<DeleteConfirmationProps> = ({
  visible,
  onCancel,
  onConfirm,
}) => {
  const intl = useIntl();
  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      onCancel={onCancel}
      centered
      className="delete-confirmation-modal"
      footer={null}
    >
      <Title level={2}>{intl.formatMessage({ id: 'structureList.modaldelete.title' })}</Title>
      <p className="delete-confirmation-text">
        {intl.formatMessage({ id: 'structureList.modaldelete.message' })} <br />
        {intl.formatMessage({ id: 'structureList.modaldelete.warning' })}<strong>{intl.formatMessage({ id: 'structureList.modaldelete.warning.irreversible' })}</strong>.
      </p>
      <div className="d-flex justify-content-center gap-2">
        <Button onClick={onCancel}>{intl.formatMessage({ id: 'structureList.modaldelete.button.cancel' })}</Button>
        <Button
          type="primary"
          className="standard-button"
          onClick={onConfirm}
        >
          {intl.formatMessage({ id: 'structureList.modaldelete.button.delete' })}
        </Button>
      </div>
    </Modal>
  );
};

export default DeleteConfirmationStructure;
