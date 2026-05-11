import { useEffect } from "react";
import { useAuth } from "@/contexts/AuthContext";
import { useLocale } from "@/contexts/LocaleContext";
import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { SignInProps } from "@/Idev/types/authType";
import CohortesList from "@/modules/dashboard/projects/cohortes";
import { signInAPI } from "@/services/auth";
import { getUserInfo } from "@/services/user";
import { UserAddOutlined } from "@ant-design/icons";
import { useMutation } from "@tanstack/react-query";
import { Button, Card, Form, Input, message, Typography } from "antd";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useIntl } from "react-intl";

const { Text } = Typography;

const SignIn = () => {
  const [form] = Form.useForm();
  const router = useRouter();
  const { setUser, setRole } = useAuth();
  const intl = useIntl();

  const { mutate, isPending } = useMutation({
    mutationFn: (data: SignInProps) => signInAPI(data),
    onSuccess: async (data) => {
      localStorage.setItem('token', data.token);
      document.cookie = `authToken=${data.token}; path=/; secure`;
      try {
        const user = await getUserInfo();
        setUser(user);
        setRole(user.roles || []);
        router.push('/dashboard/projects');
      } catch (err) {
        message.error("Impossible de récupérer les informations utilisateur.");
        localStorage.removeItem('token');
        router.push('/signin');
      }
    },
    onError: (error: any) => {
      const apiMessage = error?.response?.data?.message;
      message.error(apiMessage || intl.formatMessage({ id: "error.generic" }));
    }
  }); 

  const onFinish = (values: SignInProps) => {
    localStorage.removeItem('token');
    mutate(values);
  };
  const { locale } = useLocale();

  useEffect(() => {
    form.resetFields();
  });

  return (
    <>
      <div className="row d-flex justify-content-center bg-color-light" >
        <div className="authBloc">
          <Text className="authBloc__text">
            {intl.formatMessage({ id: 'login.welcome' })}
          </Text>
          <Text className="authBloc__subtitle">
            {intl.formatMessage({ id: 'login.description1' })}
          </Text>
          <Text className="authBloc__subtitle">
            {intl.formatMessage({ id: 'login.description2' })}
          </Text>
          <Card className="w-100 bg-light">
            <span className="title fs-18 fs-md-18 mb-1 py-0">
              {intl.formatMessage({ id: 'login.formTitle' })}
            </span>
            <Form key={locale} requiredMark={customizeRequiredMark} layout="vertical" form={form} onFinish={onFinish}>
              <Form.Item
                name="username"
                rules={[{ required: true, message: intl.formatMessage({ id: 'login.email.required' }) }]}
              >
                <Input placeholder={intl.formatMessage({ id: 'login.email' })} />
              </Form.Item>
              <Form.Item
                name="password"
                rules={[{ required: true, message: intl.formatMessage({ id: 'login.password.required' }) }]}
              >
                <Input.Password placeholder={intl.formatMessage({ id: 'login.password' })} />
              </Form.Item>
              <div className="d-flex justify-content-between mb-2">
                <Link href="/forget-password" className="authBloc__forgetpwd"> {intl.formatMessage({ id: 'login.forgotPassword' })}</Link>
              </div>
              <Form.Item className="d-flex justify-content-center">
                <Button type="primary" htmlType="submit" loading={isPending}>
                  {intl.formatMessage({ id: 'login.loginButton' })}
                </Button>
              </Form.Item>
            </Form>
            <div className="d-flex justify-content-center align-items-end">
              <Link href="/signup" className="authBloc__linksignup d-flex align-items-center rounded-5">
                <UserAddOutlined className="authBloc__iconsignup" />
                {intl.formatMessage({ id: 'login.createAccount' })}
              </Link>
            </div>
          </Card>
        </div>
      </div>
      <CohortesList />
    </>
  );
};
export default SignIn;