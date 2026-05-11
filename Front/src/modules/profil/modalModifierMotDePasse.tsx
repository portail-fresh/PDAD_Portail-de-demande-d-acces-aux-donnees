import { customizeRequiredMark } from '@/Idev/helpers/commun';
import { updateUser } from '@/services/user';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Form, Input, Button, Typography, message, Modal } from 'antd';
import React, { useState } from 'react';
import { useIntl } from 'react-intl';
import { EyeInvisibleOutlined, EyeTwoTone } from "@ant-design/icons";

const { Title } = Typography;

const ModalModifierMotDePasse: React.FC<any> = ({ visible, onCancel }) => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const intl = useIntl();
  const [passwVisible, setpasswVisible] = useState(false);
  const [confirmpasswVisible, setconfirmpasswVisible] = useState(false);



  const passwordRules = [
    {
      required: true,
      message: intl.formatMessage({ id: 'updateProfile.form.required' }),
    },
    {
      validator: (_: any, value: any) => {
        if (!value) return Promise.resolve();
        const hasMinLength = value.length >= 13;
        const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(value);
        const hasNumber = /[0-9]/.test(value);
        if (!hasMinLength) {
          return Promise.reject(
            new Error(intl.formatMessage({ id: 'register.form.password.hint' }))
          );
        }
        if (!hasSpecialChar) {
          return Promise.reject(
            new Error(intl.formatMessage({ id: 'register.form.password.hint' }))
          );
        }
        if (!hasNumber) {
          return Promise.reject(
            new Error(intl.formatMessage({ id: 'register.form.password.hint' }))
          );
        }

        return Promise.resolve();
      },
    },
  ];

  // to do: a modifier l'API
  const { mutate: updateUserMutation, isPending } = useMutation({
    mutationFn: async (data: any) => {
      return await updateUser(data); // This is your JSON version
    },
    onSuccess: () => {
      message.success(
        intl.formatMessage({ id: "password.update.success" })
      )
      queryClient.invalidateQueries({ queryKey: ["userinfos"] });
      onCancel()
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const onFinish = (values: any) => {

    const dataToSend = {
      password: values.password
    };

    updateUserMutation(dataToSend);
  };

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      onCancel={onCancel}
      centered
      footer={null}
    >
      <Title level={2} className="mb-4">{intl.formatMessage({ id: 'updateProfile.modal.title' })}</Title>
      <Form requiredMark={customizeRequiredMark} form={form} onFinish={onFinish} layout='vertical'>
        <Form.Item
          name="password"
          label={intl.formatMessage({ id: 'updateProfile.modal.label.newPassword' })}
          required={false}
          rules={passwordRules}
        >
          <Input
            autoComplete="new-password"
            type={passwVisible ? "text" : "password"}
            placeholder="Nouveau mot de passe"
            suffix={
              passwVisible ? (
                <EyeTwoTone
                  onClick={() => setpasswVisible(false)}
                  className='cursor-pointer'
                />
              ) : (
                <EyeInvisibleOutlined
                  onClick={() => setpasswVisible(true)}
                  className='cursor-pointer'
                />
              )
            }
          />
        </Form.Item>
        <Form.Item
          name="confirmPassword"
          label={intl.formatMessage({ id: 'updateProfile.modal.label.confirmNewPassword' })}
          dependencies={["password"]}
          required={false}
          rules={[
            { required: true, message: intl.formatMessage({ id: 'updateProfile.form.required' }) },
            ({ getFieldValue }) => ({
              validator(_, value) {
                if (!value || getFieldValue('password') === value) return Promise.resolve();
                return Promise.reject(new Error('Les mots de passe ne correspondent pas.'));
              },
            }),
          ]}
        >
          <Input
            autoComplete="new-password"
            type={confirmpasswVisible ? "text" : "password"}
            placeholder="Confirmer le mot de passe"
            suffix={
              confirmpasswVisible ? (
                <EyeTwoTone
                  onClick={() => setconfirmpasswVisible(false)}
                  className='cursor-pointer'
                />
              ) : (
                <EyeInvisibleOutlined
                  onClick={() => setconfirmpasswVisible(true)}
                  className='cursor-pointer'
                />
              )
            }
          />
        </Form.Item>
        <div className="d-flex gap-2 justify-content-center">
          <Button onClick={onCancel}>
            {intl.formatMessage({ id: 'updateProfile.modal.button.cancel' })}
          </Button>
          <Button type="primary" htmlType="submit" loading={isPending}>
            {intl.formatMessage({ id: 'updateProfile.modal.button.submit' })}
          </Button>
        </div>
      </Form>
    </Modal>
  )
}

export default ModalModifierMotDePasse