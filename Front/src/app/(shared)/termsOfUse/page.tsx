'use client';

import { Breadcrumb, Divider, Typography } from 'antd';
import { useIntl } from 'react-intl';
import Link from 'next/link';
import HomeOutlined from '@ant-design/icons/lib/icons/HomeOutlined';
import { useEffect } from 'react';

const { Title, Paragraph, Text } = Typography;

export default function TermsOfUse() {
  const intl = useIntl();
  const frontUrl = (process.env.NEXT_FRONT_URL || "").replace(/^https?:\/\//, "");

  useEffect(() => {
  if (window.location.hash) {
    const el = document.querySelector(window.location.hash);
    if (el) {
      el.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  }
  }, []);
  return (
    <div className="mx-4" >
      <p>
        <Breadcrumb separator=">">
          <Breadcrumb.Item href="/">
            <HomeOutlined className="fs-6"  />
          </Breadcrumb.Item>
          <Breadcrumb.Item>
            <span
              className="breadcrumb-current"
            >
              {intl.formatMessage({ id: "footer.terms" })}
            </span>
          </Breadcrumb.Item>
        </Breadcrumb>
      </p>

      <Title level={2} className="fs-30">
        {intl.formatMessage({ id: 'footer.terms' })}
      </Title>
      
      <Title level={3}>{intl.formatMessage({ id: 'terms.editor.title' })}</Title>
      <Paragraph className="fs-17">
        <Text className="fs-17" >{intl.formatMessage({ id: 'terms.editor.name1' })}<Link href={frontUrl}  target="_blank" rel="noopener noreferrer" className="fs-17 fw-bold">
          {frontUrl}
        </Link>{" "}{intl.formatMessage({ id: 'terms.editor.name2' })}</Text>
      </Paragraph>
      <Divider />
      <Title level={3}>
        {intl.formatMessage({ id: 'terms.designer.title' })}
      </Title>

      <Paragraph className="fs-17">
        <Text className="fs-17" strong>
          {intl.formatMessage({ id: 'terms.designer.name' })}
        </Text>
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: 'conceptor.portail.firstadress' })}
      </Paragraph>
      <Paragraph className="fs-17">
        <Link
          href="https://impact-healthcare.fr/"
          target="_blank"
          className="fs-17"
        >www.impact-healthcare.fr</Link>
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: 'terms.designer.address' })}
      </Paragraph>

      <Divider />
      <Title level={3}>
        {intl.formatMessage({ id: 'terms.hosting.title' })}
      </Title>

      <ul>
        <li className="fs-17">{intl.formatMessage({ id: 'terms.hosting.ovh' })}</li>
        <li className="fs-17">{intl.formatMessage({ id: 'terms.hosting.rcs' })}</li>
        <li className="fs-17">{intl.formatMessage({ id: 'terms.hosting.ape' })}</li>
        <li className="fs-17">{intl.formatMessage({ id: 'terms.hosting.vat' })}</li>
        <li className="fs-17">{intl.formatMessage({ id: 'terms.hosting.headquarters' })}</li>
      </ul>
      <Divider />
      <Title level={3}>{intl.formatMessage({ id: 'terms.liability.title' })}</Title>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.liability.text1' })}</Paragraph>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.liability.text2' })}</Paragraph>
      <Divider />
      <Title level={3}>{intl.formatMessage({ id: 'terms.content.title' })}</Title>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.content.text' })}</Paragraph>
      <Divider />
      <Title level={3}>{intl.formatMessage({ id: 'terms.ip.title' })}</Title>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.ip.text1' })}</Paragraph>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.ip.text2' })}</Paragraph>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.ip.text3' })}</Paragraph>
      
      <Divider />
      <Title level={3}>{intl.formatMessage({ id: 'terms.data.title' })}</Title>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.data.text' })}</Paragraph>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.editor.privacypolicy1' })}<Link
          href="#terms-liability"
          className="fs-17 scroll-link"
        >{intl.formatMessage({ id: 'terms.editor.privacypolicy2' })}</Link>
      </Paragraph>
      <Divider />
      <Title level={3}>{intl.formatMessage({ id: 'terms.links.title' })}</Title>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.links.text' })}</Paragraph>
      <Divider />
      <Title level={3}>{intl.formatMessage({ id: 'terms.changes.title' })}</Title>
      <Paragraph className="fs-17">{intl.formatMessage({ id: 'terms.changes.text' })}</Paragraph>
      <Divider />
      <Title id="terms-liability" level={3}>{intl.formatMessage({ id: 'terms.privacy.policy' })}</Title>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.policy.text1" })}<Link href={frontUrl} target="_blank" rel="noopener noreferrer" className="fs-17 fw-bold">
          {frontUrl}
        </Link>{intl.formatMessage({ id: "privacy.policy.text11" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.policy.text2" })}<Link href={frontUrl} target="_blank" rel="noopener noreferrer" className="fs-17">
          {frontUrl}
        </Link>{" . "}
      </Paragraph>
      <Paragraph className="fs-17 " strong>
        {intl.formatMessage({ id: "privacy.policy.text3" })}
      </Paragraph>
      <ul>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.policy.li1" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.policy.li2" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.policy.li3" })}</li>
      </ul>
      <Paragraph className="fs-17" strong>
        {intl.formatMessage({ id: "privacy.controller.title" })}
      </Paragraph>
      <ul>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.controller.li1" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.controller.li2" })}<Link className="fs-17" href="mailto:Assistance.fc@inserm.fr">
            Assistance.fc@inserm.fr
          </Link>{" ."}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.controller.li3" })}<Link className="fs-17" href="mailto:dpo@inserm.fr">
            dpo@inserm.fr
          </Link>{" ."}</li>
      </ul>
      <Paragraph className="fs-17" strong>
        {intl.formatMessage({ id: "privacy.insermMissions.title" })}
      </Paragraph>
      <ol>
        <li className="fs-17">
          {intl.formatMessage({ id: "privacy.insermMissions.li1" })}
          <ul className='legal-list'>
            <li className="fs-17">{intl.formatMessage({ id: "privacy.insermMissions.li1_1" })}</li>
            <li className="fs-17">{intl.formatMessage({ id: "privacy.insermMissions.li1_2" })}</li>
          </ul>
        </li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.insermMissions.li2" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.insermMissions.li3" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.insermMissions.li4" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.insermMissions.li5" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.insermMissions.li6" })}</li>
      </ol>
      <Paragraph className="fs-17" strong>
        {intl.formatMessage({ id: "privacy.dataCollected.title" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.dataCollected.text1" })}<Link href={frontUrl} target="_blank" rel="noopener noreferrer" className="fs-17">
          {frontUrl}
        </Link>{intl.formatMessage({ id: "privacy.dataCollected.text11" })}
      </Paragraph>
      <Paragraph className="fs-17">{intl.formatMessage({ id: "privacy.dataCollected.notli1" })}</Paragraph>
      <Paragraph className="fs-17">{intl.formatMessage({ id: "privacy.dataCollected.notli2" })}</Paragraph>
      <Paragraph className="fs-17">{intl.formatMessage({ id: "privacy.dataCollected.notli3" })}</Paragraph>
      <Paragraph className="fs-17">{intl.formatMessage({ id: "privacy.dataCollected.notli4" })}</Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.dataCollected.text2" })}
      </Paragraph>
      <Paragraph className="fs-17" strong>
        {intl.formatMessage({ id: "privacy.furtherProcessing.title" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.furtherProcessing.text1" })}
      </Paragraph>
      <Paragraph className="fs-17" strong>
        {intl.formatMessage({ id: "privacy.accessToData.title" })}
      </Paragraph>
      <ul>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.accessToData.li1" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.accessToData.li2" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "privacy.accessToData.li3" })}{" "}<Link href={frontUrl} target="_blank" rel="noopener noreferrer" className="fs-17">
          {frontUrl}
        </Link>{" "}{intl.formatMessage({ id: "privacy.accessToData.li33" })}</li>
      </ul>
      <Paragraph className="fs-17" strong>
        {intl.formatMessage({ id: "privacy.retention.title" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.retention.text1" })}<br />
        {intl.formatMessage({ id: "privacy.retention.text2" })}
      </Paragraph>
      <Paragraph className="fs-17" strong>
        {intl.formatMessage({ id: "privacy.security.title" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.security.text1" })}
      </Paragraph>
      <Paragraph className="fs-17" >
        {intl.formatMessage({ id: "privacy.transfer.text1" })} <br />
        {intl.formatMessage({ id: "privacy.transfer.text2" })}
      </Paragraph>
      <Paragraph className="fs-17" strong>
        {intl.formatMessage({ id: "privacy.rights.title" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.rights.text1" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.rights.text2" })}<Link className="fs-17" href="mailto:dpo@inserm.fr">
            dpo@inserm.fr
          </Link>{" "}{intl.formatMessage({ id: "privacy.rights.text22" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.rights.text3" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "privacy.rights.text4" })}
      </Paragraph>
      <Divider />
      <Title level={3} id="cookies-policy">
        {intl.formatMessage({ id: "cookies.policy.title" })}
      </Title>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "cookies.policy.text1" })}<br />
        {intl.formatMessage({ id: "cookies.policy.text2" })}<br />
        {intl.formatMessage({ id: "cookies.policy.text3" })}<br />
        {intl.formatMessage({ id: "cookies.policy.text4" })}<br />
      </Paragraph>
      <Title level={4} className="fs-17 fw-bold">
        {intl.formatMessage({ id: "cookies.policy.question" })}
      </Title>
      <Title level={3} className="fs-17 fw-bold">
        {intl.formatMessage({ id: "cookies.required.title" })}
      </Title>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "cookies.required.text" })}
      </Paragraph>

      <Title level={3} className="fs-17 fw-bold">
        {intl.formatMessage({ id: "cookies.audience.title" })}
      </Title>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "cookies.audience.text" })}
      </Paragraph>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "cookies.purpose.title" })}
      </Paragraph>
      <ul>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.purpose.li1" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.purpose.li2" })}</li>
      </ul>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "cookies.matomo.text1" })}{" "}
        <Link
          href="https://matomo.org/"
          target="_blank"
          rel="noopener noreferrer"
          className="fs-17"
        >
          Matomo
        </Link>
        {intl.formatMessage({ id: "cookies.matomo.text2" })}
      </Paragraph>

      <Paragraph className="fs-17 fw-bold">
        {intl.formatMessage({ id: "cookies.matomo.section1.title" })}
      </Paragraph>

      <ul>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li1" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li2" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li3" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li4" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li5" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li6" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li7" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li8" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li9" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li10" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li11" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li12" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li13" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.li14" })}</li>
      </ul>
      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "cookies.matomo.ua.text" })}
      </Paragraph>

      <ul>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.ua.li1" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.ua.li2" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.ua.li3" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.ua.li4" })}</li>
      </ul>

      <Paragraph className="fs-17 fw-bold">
        {intl.formatMessage({ id: "cookies.matomo.section2.title" })}
      </Paragraph>

      <Paragraph className="fs-17">
        {intl.formatMessage({ id: "cookies.matomo.section2.text" })}
      </Paragraph>

      <ul>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.section2.li1" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.section2.li2" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.section2.li3" })}</li>
        <li className="fs-17">{intl.formatMessage({ id: "cookies.matomo.section2.li4" })}</li>
      </ul>

      <Paragraph className="fs-17">
        <Text className="fs-17" strong>
          {intl.formatMessage({ id: "cookies.matomo.note" })}
        </Text>
      </Paragraph>
    </div>
  );
}
