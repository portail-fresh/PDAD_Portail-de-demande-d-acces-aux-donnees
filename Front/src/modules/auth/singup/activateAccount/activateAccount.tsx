"use client";

import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { activateAccountAPI, activateAccountEmail, checkResetTokenAPI } from "@/services/auth";
import { CheckCircleTwoTone, CloseCircleTwoTone } from "@ant-design/icons";
import { useMutation, useQuery } from "@tanstack/react-query";
import { Button, Form, Input, Spin, Typography, message } from "antd";
import { useRouter, useSearchParams } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { useIntl } from "react-intl";
const { Title, Text, Paragraph } = Typography;

const ActivateAccount = () => {
  const [form] = Form.useForm();
  const searchParams = useSearchParams();
  const token = searchParams.get("token");
  const expiredToken = searchParams.get("expiredToken");
  const router = useRouter();
  const [isActivated, setIsActivated] = useState(false);


  const intl = useIntl();

  const { mutate: activateAccount } = useMutation({
    mutationFn: () => activateAccountAPI(token || ""),
    onSuccess: () => {
      message.success(intl.formatMessage({ id: "activation.successMessage" }));
      setIsActivated(true);
      setTimeout(() => router.push("/signin"), 10000);
    },
    onError: (error: any) => {
      message.error(error?.response?.data?.message || intl.formatMessage({ id: "activation.errorToken" }));
    },
  });

  const tokenReset = searchParams.get("token");

  const { data: isTokenValid, isLoading: isCheckingToken, isError } = useQuery({
    queryKey: ['check-reset-token', tokenReset],
    queryFn: () => checkResetTokenAPI(tokenReset!),
    enabled: !!tokenReset,
    retry: false,
  });

  useEffect(() => {
    if (isTokenValid?.expired === true) {
      router.replace('/activation-account?expiredToken=true');
    }
  }, [isTokenValid]);


  const handleActivation = () => {
    activateAccount();
  };

  const { mutate: sendActivationEmail, isPending: isSendingEmail } = useMutation({
    mutationFn: ({ email }: { email: string }) => activateAccountEmail(email),
    onSuccess: (rep) => {
      form.resetFields();
      message.success(rep.message ?? "Un nouveau lien de connexion a été envoyé.");
      router.push("/signin");
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const handleSubmit = (values: { email: string }) => {
    sendActivationEmail({ email: values.email });
  };

  const hasActivated = useRef(false);

  useEffect(() => {
    if (token && !hasActivated.current) {
      hasActivated.current = true;
      handleActivation();
    }
  }, [token]);

  if (isCheckingToken) {
    return (
      <div className="d-flex justify-content-center align-items-center vh-100">
        <Spin size="large" />
      </div>
    );
  }

  return (
    <div className="activation-container d-flex justify-content-center align-items-center">
      <div className="activation-box text-center d-flex flex-column align-items-center">
        {isActivated ? (
          <div className="success-animation">
            <CheckCircleTwoTone twoToneColor="#52c41a" className="fs-64" />
            <Title level={3} className="mt-3 text-success"> {intl.formatMessage({ id: 'activation.success.title' })}</Title>
            <Text className="text-muted d-block mb-4">
              {intl.formatMessage({ id: 'activation.success.description' })}
            </Text>
            <Button
              type="primary"
              onClick={() => router.push("/signin")}
              className="mt-2"
            >
              {intl.formatMessage({ id: 'activation.success.button' })}
            </Button>
          </div>
        ) : (
          <>
            {expiredToken?.length &&
              <div className="error-animation w-100">
                <Form requiredMark={customizeRequiredMark} form={form} onFinish={handleSubmit} layout="vertical">
                  <div className="error-animation">
                    <CloseCircleTwoTone twoToneColor="#ff4d4f" className="fs-64" />
                    <Title level={3} className="mt-3 text-danger">  {intl.formatMessage({ id: 'activation.error.emailTitle' })}</Title>
                    <Paragraph className="mt-3 text-center" type="secondary" >
                      {intl.formatMessage({ id: 'activation.error.emailDescription' })}
                    </Paragraph>
                    <Form.Item
                      name="email"
                      className="w-100"
                      rules={[
                        { required: true, message: intl.formatMessage({ id: 'activation.error.emailRequired' }), },
                        { type: "email", message: intl.formatMessage({ id: 'activation.error.emailInvalid' }) },
                      ]}
                    >
                      <Input placeholder={intl.formatMessage({ id: 'activation.error.emailPlaceholder' })} />
                    </Form.Item>

                    <Form.Item>
                      <Button type="primary" htmlType="submit" block loading={isSendingEmail}>
                        {intl.formatMessage({ id: 'activation.error.reactivateButton' })}
                      </Button>
                    </Form.Item>
                  </div>
                </Form>
              </div>
            }
          </>
        )}
        {(isError || (!isActivated && !expiredToken)) &&
          <div className="error-animation">
            <CloseCircleTwoTone twoToneColor="#ff4d4f" className="fs-64" />
            <Title level={3} className="mt-3 text-danger">{intl.formatMessage({ id: 'activation.error.expiredTitle' })}</Title>
            <Text className="text-muted"> {intl.formatMessage({ id: 'activation.error.expiredDescription' })}</Text>
            <div className="mt-3">
              <Button type="primary" onClick={() => { router.push('/signin') }} >
                {intl.formatMessage({ id: 'activation.account.signin.redirection' })}
              </Button>
            </div>
          </div>
        }
      </div>
    </div>
  );
};

export default ActivateAccount;
