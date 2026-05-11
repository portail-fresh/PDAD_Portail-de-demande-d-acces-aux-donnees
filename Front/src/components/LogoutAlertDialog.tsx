import { Button, Modal } from "antd";
import { useRouter } from "next/navigation";
import { useState } from "react";

interface ModalProps {
  showModal: boolean;
  handleClose: () => void;
}
const LogoutAlertDialog = ({ showModal, handleClose }: ModalProps) => {
  const router = useRouter();
  const [loading, setLoading] = useState(false);

  const onLogout = async () => {
    setLoading(true)
    try {
      //api à consommer 
      setLoading(false)
      router.push(`/signin`);
    } catch (error) {
    }
  };

  return (
    <Modal
      closable={true}
      className="modalDefault w-30"
      open={showModal}
      maskClosable={true}
      onCancel={handleClose}
      title={<h3 className="fw-bold"> Déconnexion </h3>}
      footer={[
        <Button
          key="btn-reset-logout"
          className="retourbtn"
          onClick={handleClose}
        >
          Annuler
        </Button>,
        <Button key="btn-submit" loading={loading} type="primary" className="primary-button" onClick={onLogout}>
          Déconnexion
        </Button>
      ]}
    >
      <div className="contentModal py-0 px-0">
        <div className="mb-4 mt-4">
          <div className="font-size-18 mb-4">
            <span className="text-center">
              Êtes-vous sûr de vouloir vous déconnecter ?
            </span>
          </div>
        </div>
      </div>
    </Modal>
  );
};
export default LogoutAlertDialog;