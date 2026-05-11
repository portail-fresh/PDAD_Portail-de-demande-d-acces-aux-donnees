export interface AuthModel {
  token: string
  refreshToken?: string,
  data?:UserModel,
  status:number
}
export type AuthUserType = {
  id?: number;
  email?: string;
  phone: string;
  profile: null;
  token?: string;
};
export interface UserCommunicationModel {
  email: boolean
  sms: boolean
  phone: boolean
}
export interface UserModel {
  id: number;
  username: string;
  mobile: string;
  email: string;
  roles: string[];
  isActive: boolean;
}
