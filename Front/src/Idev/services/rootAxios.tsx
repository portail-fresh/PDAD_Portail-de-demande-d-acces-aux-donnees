import axios from 'axios';
import { getLang } from './localeStore';
import { notifySessionExpired } from './sessionManager';

const rootAxios = axios.create({
  baseURL: process.env.NEXT_API_URL_PUBLIC,
});
rootAxios.interceptors.request.use(
  (config) => {
    config.headers['Accept-Language'] = getLang();

    const requiresAuth = config.headers?.requiresAuth !== false;
    delete config.headers?.requiresAuth;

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
  (error) => Promise.reject(error),
);

rootAxios.interceptors.response.use(
  (response) => response,
  (error: any) => {
    if (error.response?.status === 401) {
      const token = localStorage.getItem('token');

      if (token) {
        localStorage.removeItem('token');
        notifySessionExpired();
      }
    }

    return Promise.reject(error);
  },
);

export default rootAxios;
