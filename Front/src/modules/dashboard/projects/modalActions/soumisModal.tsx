import { Button, Modal, Typography } from "antd";
import { useIntl } from "react-intl";
const { Text, Title } = Typography;

const SoumisModal: React.FC<SoumisModalProps> = ({ visible, onCancel }) => {
  const intl = useIntl();
  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      onCancel={onCancel}
      centered
      footer={null}
    >
      <Title level={3}>
        {intl.formatMessage({ id: "confirmation.title" })}
      </Title>
      <Text className="text-confirmation-style">
        {intl.formatMessage({ id: "confirmation.message" })}
      </Text>
      <div className="d-flex justify-content-center gap-2 mt-4">
        <Button size="large" onClick={onCancel}>
          {intl.formatMessage({ id: "common.cancel" })}
        </Button>
        <Button type="primary" onClick={onCancel}>
          {intl.formatMessage({ id: "confirmation.submit" })}
        </Button>
      </div>
    </Modal>
  );
};

export default SoumisModal;
