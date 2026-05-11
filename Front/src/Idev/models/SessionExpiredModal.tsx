import React from 'react';
import { Modal } from 'antd';
import { useAuth } from '@/contexts/AuthContext';
import { useIntl } from 'react-intl';

const SessionExpiredModal: React.FC = () => {
  const { sessionExpired, setSessionExpired } = useAuth();
  const intl = useIntl();
  return (
    <Modal
      open={sessionExpired}
      title={intl.formatMessage({ id: 'Modal.sessionExpired.title' })}
      okText={intl.formatMessage({ id: 'Modal.sessionExpired.okText', defaultMessage: 'Se connecter' })}
      closable={true}
      maskClosable={true}
      onOk={() => {
        setSessionExpired(false);
        window.location.href = '/signin';
      }}
      cancelButtonProps={{ style: { display: 'none' } }}
    >
      <p>
        {intl.formatMessage({
          id: 'Modal.sessionExpired.content'
        })}
      </p>
    </Modal>
  );
};

export default SessionExpiredModal;
