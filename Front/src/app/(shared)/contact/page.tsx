"use client";

import { Form, Input, Button, message, Card, Breadcrumb } from "antd";
import { useMutation } from "@tanstack/react-query";
import { sendToContact } from "@/services/user";
import { useIntl } from "react-intl";
import Turnstile from "react-turnstile";
import { useEffect, useState } from "react";
import { useRouter } from "next/navigation"
import { HomeOutlined } from "@ant-design/icons";
const { TextArea } = Input;

export default function ContactForm() {
  const [form] = Form.useForm();
  const intl = useIntl();
  const [captchaToken, setCaptchaToken] = useState<string | null>(null);
  const [CaptchaLoading, setCaptchaLoading] = useState(false);
  const router = useRouter();

  const { mutate, isPending } = useMutation({
    mutationFn: sendToContact,
    onSuccess: (data) => {
      message.success(data?.message);
      form.resetFields();
      router.push("/");
    },
    onError: () => {
      message.error(intl.formatMessage({ id: "contact.error.message" }));
    },
  });

  const onFinish = (values: any) => {
    mutate({ ...values, captchaToken });
  };
  const onCaptchaVerify = (token: string) => {
    setCaptchaToken(token);
  };

  useEffect(() => {
  setCaptchaLoading(true);
  }, []);


  return (
    <>
    <p>
      <Breadcrumb separator=">">
        <Breadcrumb.Item href="/">
          <HomeOutlined className="fs-6"  />
        </Breadcrumb.Item>
        <Breadcrumb.Item>
          <span
            className="breadcrumb-current"
          >
            {intl.formatMessage({ id: "footer.contact" })}
          </span>
        </Breadcrumb.Item>

      </Breadcrumb>
    </p>
    <p className="standard-title">
      {intl.formatMessage({ id: "contact.title" })}
        <span className="filet"></span>
    </p>
    <Card className="card-style p-4 mt-4">
      <Form form={form} layout="vertical" onFinish={onFinish}>
        <div className="row">
          <div className="col-md-6">
            <Form.Item
              label={intl.formatMessage({ id: "contact.label.nom" })}
              name="lastName"
              rules={[{ required: true, message: intl.formatMessage({ id: "contact.required.nom" }) },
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
              <Input placeholder={intl.formatMessage({ id: "contact.placeholder.nom" })} />
            </Form.Item>
          </div>

          <div className="col-md-6">
            <Form.Item
              label={intl.formatMessage({ id: "contact.label.prenom" })}
              name="firstName"
              rules={[{ required: true, message: intl.formatMessage({ id: "contact.required.prenom" }) },
              {
                pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
                message: intl.formatMessage({ id: "updateProfile.form.noSpecialChars" }),
              },
              {
                pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
                message: intl.formatMessage({ id: "updateProfile.form.firstname.length" }),
              }
              ]}
            >
              <Input placeholder={intl.formatMessage({ id: "contact.placeholder.prenom" })} />
            </Form.Item>
          </div>
        </div>

        <div className="row">
          <div className="col-md-12">
            <Form.Item
              label={intl.formatMessage({ id: "contact.label.email" })}
              name="email"
              rules={[{ required: true, message: intl.formatMessage({ id: "contact.required.email" }) },
                  {
                    pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                    message: intl.formatMessage({ id: "contact.invalid.email" }),
                  },
              ]}
            >
              <Input placeholder={intl.formatMessage({ id: "contact.placeholder.email" })} />
            </Form.Item>
          </div>
        </div>

        <div className="row">
          <div className="col-md-12">
            <Form.Item
              label={intl.formatMessage({ id: "contact.label.object" })}
              name="subject"
              rules={[{ required: true, message: intl.formatMessage({ id: "contact.required.object" }) }]}
            >
              <Input placeholder={intl.formatMessage({ id: "contact.placeholder.object" })} />
            </Form.Item>
          </div>
        </div>
        <div className="row">
          <div className="col-md-12">
            <Form.Item
              label={intl.formatMessage({ id: "contact.label.message" })}
              name="content"
              rules={[{ required: true, message: intl.formatMessage({ id: "contact.required.message" }) }]}
            >
              <TextArea rows={6} placeholder={intl.formatMessage({ id: "contact.placeholder.message" })} showCount maxLength={1000} />
            </Form.Item>
          </div>
        </div>
        <div className="row">
          <div className='col-md-8 d-flex justify-content-end'> 
            <Turnstile
              sitekey={process.env.NEXT_PUBLIC_TURNSTILE_KEY as string}
              onVerify={onCaptchaVerify}
              onLoad={() => setCaptchaLoading(false)}
              onExpire={() => setCaptchaToken(null)}
            /> 
          </div>
          <div className="col-md-4 d-flex justify-content-end mt-3">
            <Button
              type="primary"
              htmlType="submit"
              loading={isPending}
              disabled={isPending || CaptchaLoading || !captchaToken}
            >
              {intl.formatMessage({ id: "contact.button.send" })}
            </Button>
          </div>
        </div>
      </Form>
    </Card>
    </>
  );
}
