import { Card, Form, Input, Button, message } from "antd";
import { SignUpProps } from "@/Idev/types/authType";
import Link from "next/link";
import { useMutation } from "@tanstack/react-query";
import { signUpAPI } from "@/services/auth";
import { useRouter } from "next/navigation";
import PhoneInput from "react-phone-input-2";
import "react-phone-input-2/lib/style.css";
import { useState } from "react";
import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { useIntl } from "react-intl";

const formatOrcid = (value: string) => {
  const cleaned = value.replace(/[^0-9xX]/g, "");
  const parts = [];
  for (let i = 0; i < cleaned.length && i < 16; i += 4) {
    parts.push(cleaned.substring(i, i + 4));
  }
  return parts.join("-").substring(0, 19);
};

const SignUp = () => {
  const [form] = Form.useForm();
  const router = useRouter();
  const intl = useIntl();

  const handleValuesChange = (changedValues: any) => {
    if (changedValues.orcidNumber !== undefined) {
      const formatted = formatOrcid(changedValues.orcidNumber);
      form.setFieldsValue({ orcidNumber: formatted });
    }
  };
  const [isFormValid, setIsFormValid] = useState(false);

  const { mutate, isPending } = useMutation({
    mutationFn: (data: SignUpProps) => signUpAPI(data),
    onSuccess: () => {
      message.success("Compte créé avec succès !");
      router.push("/signupsuccess");
    },
    onError: (error: any) => {
      message.error(error?.response?.data?.error);
    },
  });

  const onFinish = (values: SignUpProps & { confirmPassword?: string }) => {
    const { confirmPassword, ...rest } = values;
    const dataToSend = {
      ...rest,
    };

    mutate(dataToSend);
  };

  const passwordRules = [
    {
      required: true,
      message: intl.formatMessage({ id: 'register.form.required' }),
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

  return (
    <div className="authBloc p-0">
      <Card className="bg-light-custom">
        <span className="title fs-18 fs-md-20 mb-4">
          {intl.formatMessage({ id: 'register.title' })}
        </span>
        <Form
          requiredMark={customizeRequiredMark}
          layout="vertical"
          form={form}
          onFinish={onFinish}
          onValuesChange={handleValuesChange}
          onFieldsChange={() => {
            const hasErrors = form
              .getFieldsError()
              .filter(({ name }) => name[0] !== "orcidNumber") // Exclude orcidNumber from validation check
              .some(({ errors }) => errors.length > 0);

            const allTouched = form
              .getFieldsValue([
                "firstname",
                "lastname",
                "position",
                "phoneNumber",
                "email",
                "address",
                "institution",
                "laboratory",
                "password",
                "confirmPassword",
              ])
              && form.isFieldsTouched(
                [
                  "firstname",
                  "lastname",
                  "position",
                  "email",
                  "address",
                  "institution",
                  "laboratory",
                  "password",
                  "confirmPassword",
                ],
                true
              );

            setIsFormValid(!hasErrors && allTouched);
          }}

        >
          <div className="row">
            <div className="col-md-6">
              <Form.Item
                name="firstname"
                label={<span> {intl.formatMessage({ id: 'updateProfile.label.firstName' })}  </span>}
                className='noPoint'
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'register.form.required' }),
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
                <Input placeholder={intl.formatMessage({ id: 'register.form.placeholder.firstName' })} />
              </Form.Item>
            </div>
            <div className="col-md-6">
              <Form.Item
                name="lastname"
                label={<span>{intl.formatMessage({ id: 'updateProfile.label.lastName' })} </span>}
                className='noPoint'
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'register.form.required' }),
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
                <Input placeholder={intl.formatMessage({ id: 'register.form.placeholder.lastName' })} />
              </Form.Item>
            </div>
            <div className="col-md-6">
              <Form.Item
                name="position"
                label={intl.formatMessage({ id: 'updateProfile.label.position' })}
                className='noPoint'
                rules={[{ required: true, message: intl.formatMessage({ id: 'register.form.required' }) }]}
              >
                <Input placeholder={intl.formatMessage({ id: 'register.form.placeholder.position' })} />
              </Form.Item>
            </div>
            <div className="col-md-6">
              <Form.Item
                name="phoneNumber"
                label={intl.formatMessage({ id: 'updateProfile.label.phone' })}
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
            <div className="col-md-6">
              <Form.Item
                name="email"
                label={<span>{intl.formatMessage({ id: 'updateProfile.label.email' })} </span>}
                className="noPoint"
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'register.form.required' }),
                  },
                  {
                    type: "email",
                    message: intl.formatMessage({ id: 'register.form.email.invalid' }),
                  },
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'register.form.placeholder.email' })} />
              </Form.Item>
            </div>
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
                <Input placeholder={intl.formatMessage({ id: 'register.form.placeholder.professionalAddress' })} />
              </Form.Item>
            </div>
            <div className="col-md-6">
              <Form.Item
                name="institution"
                label={intl.formatMessage({ id: 'updateProfile.label.institution' })}
                className="noPoint"
                rules={[
                  { required: true, message: intl.formatMessage({ id: 'register.form.required' }) },
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'register.form.placeholder.institution' })} />
              </Form.Item>
            </div>
            <div className="col-md-6">
              <Form.Item
                name="laboratory"
                label={intl.formatMessage({ id: 'updateProfile.label.laboratory' })}
                className="noPoint"
                rules={[
                  { required: true, message: intl.formatMessage({ id: 'register.form.required' }) },
                ]}
              >
                <Input placeholder={intl.formatMessage({ id: 'register.form.placeholder.laboratory' })} />
              </Form.Item>
            </div>

            <div className="col-md-6">
              <Form.Item name="password" label={intl.formatMessage({ id: 'updateProfile.label.password' })} className="noPoint" rules={passwordRules}>
                <Input.Password placeholder={intl.formatMessage({ id: 'register.form.placeholder.password' })} />
              </Form.Item>
            </div>
            <div className="col-md-6">
              <Form.Item
                name="confirmPassword"
                label={intl.formatMessage({ id: 'register.form.confirmPassword' })}
                className="noPoint"
                hasFeedback
                dependencies={["password"]}
                rules={[
                  {
                    required: true,
                    message: intl.formatMessage({ id: 'register.form.required' }),
                  },
                  ({ getFieldValue }) => ({
                    validator(_, value) {
                      if (!value || getFieldValue("password") === value) {
                        return Promise.resolve();
                      }
                      return Promise.reject(
                        new Error(intl.formatMessage({ id: 'register.form.password.invalid' }))
                      );
                    },
                  }),
                ]}
              >
                <Input.Password placeholder={intl.formatMessage({ id: 'register.form.placeholder.confirmPassword' })} />
              </Form.Item>
            </div>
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
                <Input maxLength={19} placeholder={intl.formatMessage({ id: 'register.form.placeholder.orcid' })} />
              </Form.Item>
            </div>
          </div>
          <Form.Item className="d-flex justify-content-center">
            <Button
              type="primary"
              htmlType="submit"
              loading={isPending}
              disabled={!isFormValid}

            >
              {intl.formatMessage({ id: 'register.submit' })}
            </Button>
          </Form.Item>
        </Form>
        <div>
          <span className="signup-second-link">
            {intl.formatMessage({ id: 'register.alreadyHaveAccount' })}{" "}
          </span>
          <Link className="signInLink" href="/signin">{intl.formatMessage({ id: 'register.login' })} </Link>
        </div>
      </Card>
    </div>
  );
};

export default SignUp;
