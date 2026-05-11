import React, { createContext, useContext, ReactNode } from 'react';
import { CheckCircleOutlined, CloseCircleOutlined } from '@ant-design/icons';
import { message, notification } from 'antd';

interface NotificationContextType {
  showSuccessMessage: (content: string, title?: string) => void;
  showErrorMessage: (content: string, title?: string) => void;
  showWarningMessage: (content: string, title?: string) => void;
  showInfoMessage: (content: string, title?: string) => void;
  openNotification: (content: string, title?: string, type?: string) => void;
}

const NotificationContext = createContext<NotificationContextType | undefined>(undefined);
type NotificationProviderProps = {
  children: ReactNode;
};

export const NotificationProvider: React.FC<NotificationProviderProps> = ({ children }) => {
  const [messageApi, contextHolderMessage] = message.useMessage();
  const [api, contextHolderNotif] = notification.useNotification();

  const showSuccessMessage = (content: string, title: string = 'Succès') => {
    messageApi.open({
      type: 'success',
      content: (
        <div>
          {content}
        </div>
      ),
    });
  };

  const showErrorMessage = (content: string, title: string = 'Erreur') => {
    messageApi.open({
      type: 'error',
      content: (
        <div>
          {content}
        </div>
      ),
    });
  };

  const showWarningMessage = (content: string, title: string = 'Avertissement') => {
    messageApi.open({
      type: 'warning',
      content: (
        <div>
          <strong>{title}</strong>
          <br />
          {content}
        </div>
      ),
    });
  };

  const showInfoMessage = (content: string, title: string = 'Information') => {
    messageApi.open({
      type: 'info',
      content: (
        <div>
          <strong>{title}</strong>
          <br />
          {content}
        </div>
      ),
    });
  };

  const openNotification = (content: string, title: string = 'Information', type: string = 'info') => {
    let icon;
    if (type === 'error') {
      icon = <CloseCircleOutlined className="status-icon-error" />;
    } else {
      icon = <CheckCircleOutlined className="status-icon-success" />;
    }
    api.info({
      message: title,
      description: content,
      icon: icon,
    });
  };

  return (
    <>
    {contextHolderMessage}
    {contextHolderNotif}
    <NotificationContext.Provider
      value={{
        showSuccessMessage,
        showErrorMessage,
        showWarningMessage,
        showInfoMessage,
        openNotification,
      }}
    >
      {children}
    </NotificationContext.Provider>
  </>
  );
};
export const useNotification = (): NotificationContextType => {
  const context = useContext(NotificationContext);
  if (!context) {
    throw new Error('useNotification must be used within a NotificationProvider');
  }
  return context;
};
