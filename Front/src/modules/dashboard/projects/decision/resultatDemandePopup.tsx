'use client';
import { Button, Modal, Typography } from 'antd';
import { useRouter } from 'next/navigation';
import { useIntl } from 'react-intl';

const { Title, Text } = Typography;

const ResultatDemandePopup: React.FC<AffectDecisionModalProps> = ({ open, onClose, descision }) => {
  const router = useRouter();
  const intl = useIntl();

  return (
    <>
      <Modal
        closable={true}
        maskClosable={true}
        open={open}
        onCancel={onClose}
        footer={null}
        centered
      >
        <Title level={3}> {descision ? intl.formatMessage({ id: 'approvalModal.title.approved' }) : intl.formatMessage({ id: 'approvalModal.title.rejected' })}</Title>
        <Text type="secondary">
          {descision
            ? intl.formatMessage({ id: 'approvalModal.text.approved' })
            : intl.formatMessage({ id: 'approvalModal.text.rejected' })}
        </Text>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button type="default" size='large' onClick={onClose} >
            {intl.formatMessage({ id: 'AssignModal.button.cancel' })}
          </Button>
          <Button type="primary" onClick={() => router.push('/dashboard/projects')}>
            {intl.formatMessage({ id: 'approvalModal.button.confirm' })}
          </Button>
        </div>
      </Modal>
    </>
  );
};

export default ResultatDemandePopup;
