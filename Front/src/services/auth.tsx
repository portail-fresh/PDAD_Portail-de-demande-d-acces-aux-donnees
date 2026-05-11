import { ForgetPwdProps, ResetPwdProps, SignInProps, SignUpProps } from '@/Idev/types/authType';
import jwtAxios from '@/Idev/services/axiosInstance';

export const signInAPI = async (data: SignInProps) => {
  const response = await jwtAxios.post('/login', {
    email: data.username,
    password: data.password,
  });
  return response.data;
};

export const signUpAPI = (data: SignUpProps) => {
  return jwtAxios.post("/register", data).then(res => res.data);
};

export const forgetPwdAPI = (data: ForgetPwdProps) => {
  return jwtAxios.post("/password-reset-request", data).then(res => res.data);
};

export const checkResetTokenAPI = async (token: any) => {
  const { data } = await jwtAxios.get('/check-token', {
    params: { token },
  });
  return data;
};

export const resetPwdAPI = (data: ResetPwdProps) => {
  return jwtAxios.post(`/password-change`, data).then(res => res.data);
};

export const activateAccountAPI = async (token: string) => {
  const response = await jwtAxios.get(`/activate`, {
    params: { token },
  });
  return response.data;
};

export const activateAccountEmail = async (email: string) => {
  const response = await jwtAxios.get(`/create-new-token`, {
    params: { email },
  });
return response.data;
};