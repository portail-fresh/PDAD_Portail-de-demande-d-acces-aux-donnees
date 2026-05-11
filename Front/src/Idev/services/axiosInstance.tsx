import { ExclamationCircleFilled } from '@ant-design/icons';
import { Modal } from 'antd';
import axios from 'axios';
import { getLang } from './localeStore';
import { notifySessionExpired } from './sessionManager';

const jwtAxios = axios.create({
  baseURL: process.env.NEXT_API_URL,
});


jwtAxios.interceptors.request.use(
  (config) => {
    // Ajouter le header 'lng' à toutes les requêtes
    config.headers['Accept-Language'] = getLang();

    const requiresAuth = config.headers.requiresAuth !== false;

    if (requiresAuth) {
      const token = localStorage.getItem('token');
      if (token) {
        config.headers.Authorization = `Bearer ${token}`;
      }
    } else {
      delete config.headers.Authorization;
    }

    return config;
  },
  (err) => Promise.reject(err),
);

jwtAxios.interceptors.response.use(
  (res) => {
    if (res.config.url?.includes('/user-infos') &&
      (res.data === null || res.data?.user === null)) {
      notifySessionExpired();
      if (typeof window !== 'undefined') {
        localStorage.removeItem('token');
      }
      setAuthToken();
    }
    return res;
  },
  (err: any) => {
    if (err.response && err.response.status === 401) {
      const token = localStorage.getItem('token');
      if (token) {
        localStorage.removeItem('token');
        setAuthToken();
        notifySessionExpired();
      }
    } else {
      if (err.response && (err.response.status == 404 || err.response.status == 500)) {
      }
    }

    return Promise.reject(err);
  },
);

export const setAuthToken = (token?: string) => {
  if (token) {
    jwtAxios.defaults.headers.common.Authorization = `Bearer ${token}`;
  } else {
    delete jwtAxios.defaults.headers.common.Authorization;
  }
};

export const showModalLogin = () => {

  const { info } = Modal;
  Modal.destroyAll();
  info({
    title: 'Votre session a expiré',
    icon: <ExclamationCircleFilled />,
    content: <>
      <span>Pour des raisons de sécurité, votre session a expiré. Veuillez vous reconnecter pour continuer à utiliser nos services.</span>
    </>,
    okText: 'Se connecter',
    okType: 'primary',
    onOk() {
      window.location.href = '/signin'
    }
  });
}

export const showModalError = () => {
  const { info } = Modal;
  Modal.destroyAll();
  info({
    title: 'Une erreur est survenue',
    icon: <ExclamationCircleFilled />,
    content: <>
      <span>Veuillez réessayer plus tard ou contacter l'administrateur si le problème persiste.</span>
    </>,
    okText: 'Se connecter',
    okType: 'primary',
    onOk() {
      window.location.href = '/signin'
    }
  });
}

export default jwtAxios;
