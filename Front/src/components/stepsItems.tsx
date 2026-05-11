import { useLocale } from '@/contexts/LocaleContext';
import { getAllSteps } from '@/services/demande';
import { CheckCircleOutlined, DatabaseOutlined, FileAddOutlined, SearchOutlined, UserSwitchOutlined } from '@ant-design/icons';
import { useQuery } from '@tanstack/react-query';
import { Card } from 'antd';
import { usePathname } from 'next/navigation';
import { useIntl } from "react-intl";

const iconMap: Record<number, React.ReactElement> = {
  1: <FileAddOutlined className="steps-antd-icons"  />,
  2: <CheckCircleOutlined className="steps-antd-icons" />,
  3: <UserSwitchOutlined className="steps-antd-icons" />,
  4: <SearchOutlined className="steps-antd-icons"  />,
  5: <DatabaseOutlined className="steps-antd-icons" />,
  6: <CheckCircleOutlined className="steps-antd-icons" />,
};

export default function StepsItems() {
  const intl = useIntl();
  const { locale } = useLocale();
  const pathname = usePathname();

  const { data: stepsData, isLoading } = useQuery({
    queryKey: ["stepsList", locale],
    queryFn: () => getAllSteps()
  });

  const stepsArray = Array.isArray(stepsData?.steps)
    ? stepsData.steps
    : stepsData?.steps
      ? [stepsData.steps]
      : [];

  if (isLoading) return <div>{intl.formatMessage({ id: "ApplicationList.complementModal.loading" })}</div>;

  const content = (
    <>
      <div className='d-flex justify-content-center w-100 mt-5 flex-column '>
        <div className="text-center mb-5">
          <p className="standard-title standard-title--center fs-5">
            {intl.formatMessage({ id: "ApplicationList.steps.title" })}
            <span className="filet"></span>
          </p>
        </div>
        <div className="row">
          {stepsArray?.map((step: any, index: number) => (
            <div key={step.id} className="col-lg-4 col-md-6 col-sm-6 col-xs-12 position-relative mb-5 d-flex justify-content-center">
              <Card className="stepCard w-100">
                {(index > 0) && (
                  <div className="stepCard__next">
                    <svg width="60" height="40" viewBox="0 0 60 40" >
                      <defs>
                        <marker
                          id="arrowhead"
                          markerWidth="10"
                          markerHeight="7"
                          refX="10"
                          refY="3.5"
                          orient="auto"
                          markerUnits="strokeWidth"
                        >
                          <polygon points="0 0, 10 3.5, 0 7" fill="#351f65" />
                        </marker>
                      </defs>
                      <path
                        d="M0,40 C30,0 30,0 60,40"
                        stroke="#351f65"
                        strokeWidth="2"
                        fill="none"
                        markerEnd="url(#arrowhead)"
                        strokeDasharray="6,4"
                      />
                    </svg>
                  </div>
                )}
                <span className="stepCard__number">{index + 1}</span>
                <div className="">{iconMap[step.id]}</div>
                <p className='stepCard__title'>{step.name}</p>
                <p className="stepCard__description py-0">{step.description}</p>
              </Card>
            </div>
          ))}
        </div>
      </div></>
  )

  return pathname === "/dashboard/projects" ? (
    <div className="container">{content}</div>
  ) : (
    content
  );
}
