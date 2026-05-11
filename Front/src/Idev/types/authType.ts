export interface SignInProps {
  username: string;
  password: string;
}
export interface SignUpProps {
  firstname: string;
  lastname: string;
  email: string;
  password: string;
  position: string,
  phoneNumber: string;
  institution: string;
  laboratory: string;
  orcidNumber: string;
  address: string;
  cohortDatabases: number;
}
export interface ForgetPwdProps {
  email: string;
}
export interface ResetPwdProps {
  password: string;
  tokenResetPassword: string;
}

