"use client";

import { Typography } from "antd";
import Image from "next/image";
import { CheckCircleTwoTone } from "@ant-design/icons";
import { useIntl } from "react-intl";

const { Title, Text } = Typography;

const SignupSuccess = () => {
const intl =useIntl();
  return (
    <div className="signup-success-container d-flex justify-content-center align-items-center">
      <div className="signup-success-box text-center">
        <Image
          src="/assets/images/cyber-safety-cyber-security-privacy-concept-man-holding-online-protection-shield_714605-11-removebg-preview.png"
          alt="Sécurité"
          width={120}
          height={120}
          className="mb-3"
        />
        <Title level={4} className="mb-1">
          {intl.formatMessage({ id: "Signup.success.title" })}{" "}
          <CheckCircleTwoTone twoToneColor="#52c41a" />
        </Title>
        <Text className="text-muted d-block">
          {intl.formatMessage({ id: "Signup.success.description" })}
        </Text>
      </div>
    </div>
  );
};

export default SignupSuccess;
