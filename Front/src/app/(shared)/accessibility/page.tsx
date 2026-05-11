"use client";

import { HomeOutlined } from "@ant-design/icons";
import { Typography, Divider, Breadcrumb } from "antd";
import { useIntl } from "react-intl";

const { Title, Paragraph, Link, Text } = Typography;

const AccessibilityPage = () => {
  const intl = useIntl();
  const frontUrl = process.env.NEXT_FRONT_URL!;
  const contactUrl = `${frontUrl.replace(/\/$/, "")}/contact`;
  return (
    <div className="mx-4 ">
      <p>
        <Breadcrumb separator=">">
          <Breadcrumb.Item href="/">
            <HomeOutlined className="fs-6" />
          </Breadcrumb.Item>
          <Breadcrumb.Item>
            <span
              className="breadcrumb-current"
            >
              {intl.formatMessage({ id: "accessibility.title" })}
            </span>
          </Breadcrumb.Item>

        </Breadcrumb>
      </p>
      <Title level={2} className="fs-30">
        {intl.formatMessage({ id: "accessibility.title" })}
      </Title>

      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "accessibility.intro1" })}
        <Link
          href="https://www.legifrance.gouv.fr/loda/article_lc/LEGIARTI000037388867/"
          target="_blank"
          className="fs-17"
        >{intl.formatMessage({ id: "accessibility.intro2" })}</Link>
        {"  "}
        {intl.formatMessage({ id: "accessibility.intro3" })}
      </Paragraph>

      <Paragraph className="fs-17">
        <Text className="fs-17">
          {intl.formatMessage({ id: "accessibility.scope.label1" })}
        </Text>{"  "}
        <Text strong className="fs-17" >
          {intl.formatMessage({ id: "accessibility.scope.label2" })}
        </Text>{"  "}
        <Link href={frontUrl} target="_blank" rel="noopener noreferrer" className="fs-17">
          {frontUrl}
        </Link>
      </Paragraph>

      <Divider />

      <Title level={3}>
        {intl.formatMessage({ id: "accessibility.compliance.title" })}
      </Title>

      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "accessibility.compliance.content" })}
      </Paragraph>

      <Divider />

      <Title level={3}>
        {intl.formatMessage({ id: "accessibility.improvement.title" })}
      </Title>

      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "accessibility.improvement.content" })}
      </Paragraph>

      <ul className="accessibility-list">
        <li>
          <Text className="fs-17">Email :</Text>{" "}
          <Link className="fs-17" href="mailto:Assistance.fc@inserm.fr">
            Assistance.fc@inserm.fr
          </Link>
        </li>
        <li>
          <Text className="fs-17" >
            {intl.formatMessage({ id: "accessibility.contact.form" })} :
          </Text>{" "}
          <Link href='/contact' target="_blank" className="fs-17">
            {contactUrl}
          </Link>
        </li>
        <li>
          <Text className="fs-17">
            {intl.formatMessage({ id: "accessibility.contact.address.label" })} :
          </Text>{" "}
          <Text className="fs-17">{intl.formatMessage({ id: "accessibility.contact.address.value" })}</Text>
        </li>
      </ul>

      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "accessibility.response.delay" })}
      </Paragraph>

      <Divider />

      <Title level={3}>
        {intl.formatMessage({ id: "accessibility.remedy.title" })}
      </Title>

      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "accessibility.remedy.intro" })}
      </Paragraph>

      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "accessibility.remedy.youcan" })}
      </Paragraph>

      <ul className="accessibility-list">
        <li>
          <Text className="fs-17">{intl.formatMessage({ id: "accessibility.remedy.link.form1" })}</Text>
          <Link
            href="https://formulaire.defenseurdesdroits.fr/"
            target="_blank"
            className="fs-17"
          >
            {intl.formatMessage({ id: "accessibility.remedy.link.form2" })}
          </Link>
        </li>
        <li>
          <Text className="fs-17" >{intl.formatMessage({ id: "accessibility.remedy.link.delegate1" })}</Text>
          <Link
            href="https://www.defenseurdesdroits.fr/saisir/delegues"
            target="_blank"
            className="fs-17"
          >
            {intl.formatMessage({ id: "accessibility.remedy.link.delegate2" })}
          </Link>
        </li>
        <li>
          <Paragraph className="fs-17">
            <Text className="fs-17">
              {intl.formatMessage({ id: "accessibility.remedy.postal" })}
            </Text>
            <br />
            Défenseur des droits
            <br />
            Libre réponse 71120
            <br />
            75342 Paris CEDEX 07
          </Paragraph>
        </li>
      </ul>
    </div>
  );
};

export default AccessibilityPage;
