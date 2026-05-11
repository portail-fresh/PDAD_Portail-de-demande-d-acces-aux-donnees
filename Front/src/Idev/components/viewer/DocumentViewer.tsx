import { Modal, Spin } from 'antd';
import { useEffect } from 'react';
import { useIntl } from 'react-intl';

const DocumentViewer = ({ open, onClose, pathFile, mimeType,loading }: any) => {
  const intl = useIntl();

  useEffect(() => {
    return () => {
      if (pathFile?.startsWith('blob:')) {
        URL.revokeObjectURL(pathFile);
      }
    };
  }, [pathFile]);

  // if (!pathFile || !mimeType) return null;

  const isPdf = mimeType === 'application/pdf';
  const isImage = mimeType?.startsWith('image/');

  return (
    <Modal
      open={open}
      title={intl.formatMessage({ id: 'docList.title.modal.view' })}
      width="95vw"
      onCancel={onClose}
      footer={null}
    >

      {loading && (
        <div
          className="spin-document-viewer"
        >
          <Spin size="large" tip={intl.formatMessage({ id: 'loading' })} />
        </div>
      )}
      {!loading &&isPdf && (
        <iframe
          src={pathFile}
          width="100%"
          height="800px"
          className='border-0'
        />
      )}

      {!loading &&isImage && (
        <img
          src={pathFile}
          alt="preview"
          className='img-display-document-viewer'
        />
      )}

      {!loading &&!isPdf && !isImage && (
        <p>{intl.formatMessage({ id: 'docList.view.file.no' })}</p>
      )}
    </Modal>
  );
};

export default DocumentViewer;
