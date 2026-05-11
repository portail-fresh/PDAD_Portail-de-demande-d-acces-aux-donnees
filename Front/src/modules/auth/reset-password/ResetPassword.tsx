'use client';

import { customizeRequiredMark } from '@/Idev/helpers/commun';
import { ResetPwdProps } from '@/Idev/types/authType';
import { checkResetTokenAPI, resetPwdAPI } from '@/services/auth';
import { useMutation, useQuery } from '@tanstack/react-query';
import { Button, Card, Form, Input, Spin, Typography, message } from 'antd';
import Image from 'next/image';
import { useRouter, useSearchParams } from 'next/navigation';
import { useEffect, useState } from 'react';
import { useIntl } from 'react-intl';

const ResetPassword: React.FC = () => {
  const { Text, Title } = Typography;
  const [form] = Form.useForm();
  const router = useRouter();
  const searchParams = useSearchParams();
  const tokenReset = searchParams.get("token");
  const resetReset = searchParams.get("reset");
  const intl = useIntl();

  const [success, setSuccess] = useState(false);

  const passwordRules = [
    {
      required: true,
      message: intl.formatMessage({ id: 'resetPassword.password.required' }),
    },
    {
      validator: (_: any, value: any) => {
        if (!value) return Promise.resolve();
        const hasMinLength = value.length >= 13;
        const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(value);
        const hasNumber = /[0-9]/.test(value);
        if (!hasMinLength) {
          return Promise.reject(
            new Error(intl.formatMessage({ id: 'resetPassword.password.minLength' }))
          );
        }
        if (!hasSpecialChar) {
          return Promise.reject(
            new Error(intl.formatMessage({ id: 'resetPassword.password.specialChar' }))
          );
        }
        if (!hasNumber) {
          return Promise.reject(
            new Error(intl.formatMessage({ id: 'resetPassword.password.number' }))
          );
        }
        return Promise.resolve();
      },
    },
  ];

  const { mutate, isPending } = useMutation({
    mutationFn: ({ password, tokenResetPassword }: { password: string; tokenResetPassword: string }) =>
      resetPwdAPI({ password, tokenResetPassword }),
    onSuccess: () => {
      form.resetFields();
      setSuccess(true);
    },
    onError: (error: any) => {
      const errorMessage = error?.response?.data?.message;

      if (errorMessage === intl.formatMessage({ id: "expiredToken" })) {
        router.replace("/activation-compte");
        return;
      }

      message.error(
        errorMessage || intl.formatMessage({ id: "error.generic" })
      );
    }
  });

  const { data: isTokenValid, isLoading: isCheckingToken, isError } = useQuery({
    queryKey: ['check-reset-token', tokenReset],
    queryFn: () => checkResetTokenAPI(tokenReset!),
    enabled: !!tokenReset,
    retry: false,
  });

  const onFinish = async (values: ResetPwdProps) => {
    if (!tokenReset) {
      return message.error(intl.formatMessage({ id: 'resetPassword.link.invalid' }));
    }
    mutate({
      password: values.password,
      tokenResetPassword: tokenReset,
    });
  };

  useEffect(() => {
    if (success) {
      const timeout = setTimeout(() => {
        router.push('/signin');
      }, 10000);
      return () => clearTimeout(timeout);
    }
  }, [success, router]);

  useEffect(() => {
    if (!tokenReset) {
      router.replace('/activation-account');
      return;
    }

    if (isError) {
      router.replace('/activation-account');
      return;
    }

    if (isTokenValid?.expired === true) {
      router.replace('/activation-account?expiredToken=true');
    }
  }, [tokenReset, isTokenValid, router, isError]);

  if (isCheckingToken) {
    return (
      <div className="d-flex justify-content-center align-items-center vh-100">
        <Spin size="large" />
      </div>
    );
  }

  return (
    <div className="activation-container d-flex justify-content-center align-items-center">
      <Card className="text-center activation-box">
        {!success ? (
          <>
            <span className="title fs-18 fs-md-20 mb-4">
              {resetReset ?
                intl.formatMessage({ id: 'resetPassword.title' }) :
                intl.formatMessage({ id: 'resetPasswordNew.title' })}
            </span>
            <Text>
              {intl.formatMessage({ id: 'resetPassword.description' })}
            </Text>
            <Form requiredMark={customizeRequiredMark} form={form} onFinish={onFinish} layout='vertical'>
              <Form.Item name="password" rules={passwordRules}>
                <Input.Password placeholder={intl.formatMessage({ id: 'resetPassword.newPassword.placeholder' })} />
              </Form.Item>
              <Form.Item
                name="confirmPassword"
                hasFeedback
                dependencies={["password"]}
                rules={[
                  { required: true, message: intl.formatMessage({ id: 'resetPassword.confirmPassword.required' }) },
                  ({ getFieldValue }) => ({
                    validator(_, value) {
                      if (!value || getFieldValue('password') === value) {
                        return Promise.resolve();
                      }
                      return Promise.reject(new Error(intl.formatMessage({ id: 'resetPassword.confirmPassword.error' })));
                    },
                  }),
                ]}
              >
                <Input.Password placeholder={intl.formatMessage({ id: 'resetPassword.confirmPassword.placeholder' })} />
              </Form.Item>
              <div className="d-flex gap-3 justify-content-center">
                <Button size="large" onClick={() => router.push('/signin')}>
                  {intl.formatMessage({ id: 'resetPassword.cancel' })}
                </Button>
                <Button type="primary" htmlType="submit" className="h-50px" loading={isPending}>
                  {intl.formatMessage({ id: 'resetPassword.submit' })}
                </Button>
              </div>
            </Form>
          </>
        ) : (
          <div className="text-center">
            <Image
              src="/assets/images/cyber-safety-cyber-security-privacy-concept-man-holding-online-protection-shield_714605-11-removebg-preview.png"
              alt="Password reset confirmation"
              width={120}
              height={120}
              className="mb-3"
            />
            <Title level={3} className="mt-3 text-success">
              {intl.formatMessage({ id: 'resetPassword.success.title' })}
              </Title>
            <Text className="text-muted d-block mb-4">
              {intl.formatMessage({ id: 'resetPassword.success.message' })}
            </Text>
            <Button
              type="primary"
              onClick={() => router.push("/signin")}
              className="mt-2"
            >
              {intl.formatMessage({ id: 'resetPassword.success.button' })}
            </Button>
          </div>
        )}
      </Card>
    </div>
  );
};

export default ResetPassword;
