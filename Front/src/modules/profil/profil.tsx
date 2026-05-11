'use client';
import { useAuth } from "@/contexts/AuthContext";
import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { SignUpProps } from "@/Idev/types/authType";
import { getAffiliatedStructures, getUserInfo, updateUser } from "@/services/user";
import { EditOutlined } from "@ant-design/icons";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button, Card, Form, Input, message, Select, Tooltip } from "antd";
import { useEffect, useState } from "react";
import { useIntl } from "react-intl";
import PhoneInput from "react-phone-input-2";
import "react-phone-input-2/lib/style.css";
import ModalModifierMotDePasse from "./modalModifierMotDePasse";

const formatOrcid = (value: string) => {
  const cleaned = value.replace(/[^0-9xX]/g, "");
  const parts = [];
  for (let i = 0; i < cleaned.length && i < 16; i += 4) {
    parts.push(cleaned.substring(i, i + 4));
  }
  return parts.join("-").substring(0, 19);
};

const Profil = () => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const [visibleModalPassword, setVisibleModalPassword] = useState(false)
  const [isFormValid, setIsFormValid] = useState(false);
  const [isDirty, setIsDirty] = useState(false);

  const intl = useIntl();
  const { refreshUser } = useAuth();

  const { data: userInfoData } = useQuery({
    queryKey: ["userinfos"],
    queryFn: () => getUserInfo(),
  });



  const resetToUserInfo = () => {
    if (userInfoData) {
      form.resetFields();
      form.setFieldsValue({
        ...userInfoData,
        affiliatedStructureIds: userInfoData?.affiliatedStructureIds?.map((s: any) => s.id) || [],
      });
    } else {
      form.resetFields();
    }
  };



  useEffect(() => {
    resetToUserInfo();
  }, [userInfoData]);

  const { data: listaffiliated } = useQuery({
    queryKey: ["listaffiliated"],
    queryFn: () => getAffiliatedStructures(),
  });

  const handleValuesChange = (changedValues: any) => {
    if (changedValues.orcidNumber !== undefined) {
      const formatted = formatOrcid(changedValues.orcidNumber);
      form.setFieldsValue({ orcidNumber: formatted });
    }
  };

  const { mutate: updateUserMutation, isPending } = useMutation({
    mutationFn: async (data: SignUpProps) => {
      return await updateUser(data);
    },
    onSuccess: async (res) => {
      message.success(res.message ?? intl.formatMessage({ id: "profile.update.success" }));
      await refreshUser();
      queryClient.invalidateQueries({ queryKey: ["userinfos"] });
      setIsFormValid(false);
      setIsDirty(false)
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message ?? intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const handleFinish = (values: SignUpProps) => {
    updateUserMutation(values);
  };

  return (
    <div className="authBloc p-0">
      <Card className="bg-light-custom">
        <span className="title fs-18 fs-md-20 mb-4">
          {intl.formatMessage({ id: 'updateProfile.title' })}
        </span>
        <Form
          requiredMark={customizeRequiredMark}
          layout="vertical"
          labelAlign="left"
          form={form}
          onFinish={handleFinish}
          onValuesChange={handleValuesChange}
          onFieldsChange={() => {
            const hasErrors = form
              .getFieldsError()
              .some(({ errors }) => errors.length > 0);
            setIsFormValid(!hasErrors);
            setIsDirty(true)
          }}
        >
          <div className="row">
            {/* firstname */}
            <div className="col-md-6">
              <Form.Item
                name="firstname"
                label={<span> {intl.formatMessage({ id: 'updateProfile.label.firstName' })}  </span>}
                className='noPoint'
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'updateProfile.form.required' }),
                  },
                  {
                    pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
                    message: intl.formatMessage({
                      id: 'updateProfile.form.noSpecialChars',
                    }),
                  },
                  {
                    pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
                    message: intl.formatMessage({ id: "updateProfile.form.firstname.length" }),
                  }
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.firstName' })} />
              </Form.Item>
            </div>
            {/* lastname */}
            <div className="col-md-6">
              <Form.Item
                name="lastname"
                label={<span>{intl.formatMessage({ id: 'updateProfile.label.lastName' })} </span>}
                className='noPoint'
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'updateProfile.form.required' }),
                  },
                  {
                    pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
                    message: intl.formatMessage({ id: "updateProfile.form.noSpecialChars" }),
                  },
                  {
                    pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
                    message: intl.formatMessage({ id: "updateProfile.form.lastname.length" })
                  }
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.lastName' })} />
              </Form.Item>
            </div>
            {/* position */}
            <div className="col-md-6">
              <Form.Item
                label={intl.formatMessage({ id: 'updateProfile.label.position' })}
                name="position"
                className='noPoint'
                rules={[{ required: true, message:intl.formatMessage({ id: 'register.form.required' }) }]}
              >
                <Input placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.position' })} />
              </Form.Item>
            </div>
            {/* phoneNumber */}
            <div className="col-md-6">
              <Form.Item
                label={intl.formatMessage({ id: 'updateProfile.label.phone' })}
                name="phoneNumber"
              >
                <PhoneInput
                  country={"fr"}
                  value={form.getFieldValue("phoneNumber")}
                  onChange={(value) =>
                    form.setFieldsValue({ phoneNumber: value })
                  }
                  inputStyle={{ width: "100%" }}
                  placeholder="+33 6 99 99 99 99"
                />
              </Form.Item>
            </div>
            {/* email */}
            <div className="col-md-6">
              <Form.Item
                name="email"
                label={<span>{intl.formatMessage({ id: 'updateProfile.label.email' })} </span>}
                className="noPoint"
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'updateProfile.form.required' }),
                  },
                  {
                    type: "email",
                    message: intl.formatMessage({ id: 'updateProfile.form.email.invalid' }),
                  }
                ]}
              >
                <Input placeholder="ex. prenom.nom@universite.fr" />
              </Form.Item>
            </div>
            {/* address */}
            <div className="col-md-6">
              <Form.Item
                name="address"
                label={intl.formatMessage({ id: 'updateProfile.label.professionalAddress' })}
                className="noPoint"
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'register.form.required' }),
                  },
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.professionalAddress' })} />
              </Form.Item>
            </div>
            {/* institution */}
            <div className="col-md-6">
              <Form.Item
                name="institution"
                label={intl.formatMessage({ id: 'updateProfile.label.institution' })}
                className="noPoint"
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'register.form.required' }),
                  },
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.institution' })} />
              </Form.Item>
            </div>
            {/* Structure de rattachement */}
            <div className="col-md-6">
              <Form.Item
                name="affiliatedStructureIds"
                label={intl.formatMessage({ id: 'updateProfile.label.structure' })}
              >
                <Select
                  mode="multiple"
                  placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.structure' })}
                  optionFilterProp="children"
                  className=" text-start"
                >
                  {listaffiliated?.data?.map((affi: any) => (
                    <Select.Option key={affi.id} value={affi.id}>
                      {affi.designation}
                    </Select.Option>
                  ))}
                </Select>
              </Form.Item>
            </div>
            {/* Laboratoire */}
            <div className="col-md-6">
              <Form.Item
                name="laboratory"
                label={intl.formatMessage({ id: 'updateProfile.label.laboratory' })}
                className="noPoint"
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'register.form.required' }),
                  },
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.laboratory' })} />
              </Form.Item>
            </div>
            {/* N° ORCID */}
            <div className="col-md-6">
              <Form.Item
                name="orcidNumber"
                label={intl.formatMessage({ id: 'updateProfile.label.orcid' })}
                rules={[
                  {
                    pattern: /^\d{4}-\d{4}-\d{4}-\d{3}[\dXx]$/,
                    message: intl.formatMessage({ id: 'register.form.orcid.invalid' })
                  },
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.orcid' })} maxLength={19} />
              </Form.Item>
            </div>
            {/* Mot de passe */}
            <div className="col-md-6">
              <Form.Item name="password" label={intl.formatMessage({ id: 'updateProfile.label.password' })} className="noPoint">
                <div className="d-flex align-items-center gap-2">
                  <Input.Password
                    disabled
                    value="000000000"
                    placeholder={intl.formatMessage({ id: 'updateProfile.placeholder.password' })}
                    className="flex-1"
                  />
                  <Button icon={<EditOutlined />} type="primary" onClick={() => setVisibleModalPassword(true)}>
                    {intl.formatMessage({ id: 'updateProfile.button.changePassword' })}
                  </Button>
                </div>
              </Form.Item>
            </div>
          </div>
          <Form.Item className="d-flex justify-content-center gap-2">
            <Button className="me-2" disabled={!isDirty}
              onClick={() => {
                resetToUserInfo();
                setIsDirty(false);
                setIsFormValid(false);
              }}>
              {intl.formatMessage({ id: 'updateProfile.modal.button.cancel' })}
            </Button>
            <Tooltip title={!isFormValid ? intl.formatMessage({ id: "updateProfile.tooltip.noChanges" }) : ""}>
              <Button
                type="primary"
                htmlType="submit"
                loading={isPending}
                disabled={!isFormValid}
              >
                {intl.formatMessage({ id: 'updateProfile.button.submit' })}
              </Button>
            </Tooltip>
          </Form.Item>
        </Form>
      </Card>

      <ModalModifierMotDePasse
        visible={!!visibleModalPassword}
        onCancel={() => setVisibleModalPassword(false)}
      />
    </div>
  );
};

export default Profil;
