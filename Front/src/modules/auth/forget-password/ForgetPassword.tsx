'use client';

import { ForgetPwdProps } from '@/Idev/types/authType';
import { forgetPwdAPI } from '@/services/auth';
import { useMutation } from '@tanstack/react-query';
import { Button, Card, Form, Input, message, Typography } from 'antd';
import { useRouter } from 'next/navigation';
import { useState } from 'react';
import Image from 'next/image';
import { customizeRequiredMark } from '@/Idev/helpers/commun';
import { useIntl } from 'react-intl';

const ForgetPassword = () => {
  const { Text, Title } = Typography;
  const [form] = Form.useForm();
  const router = useRouter();
  const [emailSent, setEmailSent] = useState(false);
  const intl = useIntl();

  const { mutate ,isPending } = useMutation({
    mutationFn: (data: ForgetPwdProps) => forgetPwdAPI(data),
    onSuccess: async () => {
      form.resetFields();
      setEmailSent(true);
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    }
  });

  const onFinish = async (values: ForgetPwdProps) => {
    mutate(values);
  }

  return (
    <div className="activation-container d-flex justify-content-center align-items-center">
      <Card className="text-center activation-box">
        {!emailSent ? (
          <>
            <span className="title fs-26 mb-4">{intl.formatMessage({ id: 'forgotPassword.title' })}</span>
            <Text>
              {intl.formatMessage({ id: 'forgotPassword.description' })}
            </Text>
            <Form requiredMark={customizeRequiredMark} form={form} onFinish={onFinish} layout='vertical'>
              <Form.Item
                name="email"
                rules={[
                  { required: true, message: intl.formatMessage({ id: 'forgotPassword.email.required' }) },
                  { type: "email", message: intl.formatMessage({ id: 'forgotPassword.email.invalid' }) }
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'forgotPassword.email.placeholder' })} />
              </Form.Item>
              <div className="d-flex gap-3 justify-content-center">
                <Button size="large" onClick={() => router.push('/signin')}>
                  {intl.formatMessage({ id: 'forgotPassword.cancel' })}
                </Button>
                <Button type="primary" htmlType="submit" className="h-50px"  loading={isPending}>
                  {intl.formatMessage({ id: 'forgotPassword.send' })}
                </Button>
              </div>
            </Form>
          </>
        ) : (
          <div className="text-center">
            <Image
              src="/assets/images/cyber-safety-cyber-security-privacy-concept-man-holding-online-protection-shield_714605-11-removebg-preview.png"
              alt="Activation illustration"
              width={120}
              height={120}
              className="mb-3"
            />
            <Title level={3} className="mt-3 text-success"> {intl.formatMessage({ id: 'forgotPassword.success.title' })}</Title>
            <Text className="text-muted d-block mb-4">
              {intl.formatMessage({ id: 'forgotPassword.success.message' })}
            </Text>
            <Button
              type="primary"
              onClick={() => router.push("/signin")}
              className="mt-2"
            >
              {intl.formatMessage({ id: 'forgotPassword.success.backToLogin' })}
            </Button>
          </div>
        )}
      </Card>
    </div>
  );

};

export default ForgetPassword;
