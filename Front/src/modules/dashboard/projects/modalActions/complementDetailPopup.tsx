
'use client';
import { getLastComplement } from '@/services/demande';
import { useQuery } from '@tanstack/react-query';
import { Button, Modal, Typography } from 'antd';
import { useIntl } from 'react-intl';

const { Title, Text } = Typography;

const ComplementDetailPopup: React.FC<ComplementDetailPopupProps> = ({ open, onClose, applicationId }) => {
  const intl = useIntl();
  const { data: complement, isLoading, isError, refetch } = useQuery({
    queryKey: ['last-complement', applicationId],
    queryFn: () => {
      if (!applicationId) throw new Error("Missing application ID");
      return getLastComplement(applicationId);
    },
  });
  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={open}
      onCancel={onClose}
      footer={null}
      centered
      width={700}
    >
      <Title level={3}>
        {intl.formatMessage({ id: "ApplicationList.complementModal.title" })}
      </Title>

      {isLoading ? (
        <Text type="secondary">
          {intl.formatMessage({ id: "ApplicationList.complementModal.loading" })}
        </Text>
      ) : isError || !complement ? (
        <Text type="danger">
          {intl.formatMessage({ id: "ApplicationList.complementModal.error" })}
        </Text>
      ) : (
        <>
          <Text type="secondary" className="whitespace-pre-line">{complement.note}</Text>
          <br />
          <Text type="secondary">({complement.date})</Text>
        </>
      )}

      <div className="d-flex justify-content-center gap-2 mt-3">
        <Button type="primary" onClick={onClose}>
          {intl.formatMessage({ id: "ApplicationList.complementModal.button.ok" })}
        </Button>
      </div>
    </Modal>
  );
};

export default ComplementDetailPopup;

