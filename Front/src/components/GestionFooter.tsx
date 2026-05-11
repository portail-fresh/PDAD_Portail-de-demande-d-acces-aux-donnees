import { useAuth } from '@/contexts/AuthContext';
import { ArrowRightOutlined } from '@ant-design/icons';
import { Card } from 'antd';
import { usePathname, useRouter } from 'next/navigation';
import { useIntl } from 'react-intl';
interface GestionFooterProps {
  cohorteId?: string;
}

const GestionFooter: React.FC<GestionFooterProps> = ({
  cohorteId
}) => {
  const pathname = usePathname();
  const router = useRouter();
  const { role } = useAuth();
  const intl = useIntl();

  const adminCards = [
    {
      role: "ROLE_SUPERADMIN",
      items: [
        {
          title: intl.formatMessage({ id: 'ApplicationList.cards.superAdmin.Card1.title' }),
          description: intl.formatMessage({ id: 'ApplicationList.cards.superAdmin.Card1.description' }),
          link: "/dashboard/projects/cohortes",
        },
        {
          title: intl.formatMessage({ id: 'header.menu.superadmin.users' }),
          description: intl.formatMessage({ id: 'ApplicationList.cards.superAdmin.Card2.description' }),
          link: "/dashboard/superAdmin/users",
        },
        {
          title: intl.formatMessage({ id: 'ApplicationList.cards.superAdmin.Card3.title' }),
          description: intl.formatMessage({ id: 'ApplicationList.cards.superAdmin.Card3.description' }),
          link: "/dashboard/superAdmin/attachmentStructure",
        },
      ],
    },
    {
      role: "ROLE_ADMIN",
      items: [
        {
          title: intl.formatMessage({ id: 'cohortAdministration.manageParticipants.title' }),
          description: intl.formatMessage({ id: 'cohortAdministration.manageParticipants.description' }),
          link: `/dashboard/projects/cohortes/${cohorteId}/cohortesDetails/administrator/users`,
        },
        {
          title: intl.formatMessage({ id: 'cohortAdministration.manageCategories.title' }),
          description: intl.formatMessage({ id: 'cohortAdministration.manageCategories.description' }),
          link: `/dashboard/projects/cohortes/${cohorteId}/cohortesDetails/administrator/interestData`,
        },
        {
          title: intl.formatMessage({ id: 'cohortAdministration.manageCommittees.title' }),
          description: intl.formatMessage({ id: 'cohortAdministration.manageCommittees.description' }),
          link: `/dashboard/projects/cohortes/${cohorteId}/cohortesDetails/administrator/committee`,
        },
        {
          title: intl.formatMessage({ id: 'cohortAdministration.manageThemes.title' }),
          description: intl.formatMessage({ id: 'cohortAdministration.manageThemes.description' }),
          link: `/dashboard/projects/cohortes/${cohorteId}/cohortesDetails/administrator/themes`,
        },
        {
          title: intl.formatMessage({ id: 'cohortAdministration.manageDocTypes.title' }),
          description: intl.formatMessage({ id: 'cohortAdministration.manageDocTypes.description' }),
          link: `/dashboard/projects/cohortes/${cohorteId}/cohortesDetails/administrator/typeDocument`,
        },
      ],
    }

  ];

  return (
    <>
      <div className="d-flex justify-content-center">
        <p className="standard-title standard-title--center">
          {intl.formatMessage({ id: 'administration.footer.title' })}
          <span className="filet"></span>
        </p>
      </div>
      <div className="row h-100">
        {adminCards
          .filter(({ role: cardRole }) => {
            // Hide admin cards if the pathname is '/dashboard/projects'
            if (pathname === '/dashboard/projects' && cardRole === 'ROLE_ADMIN') {
              return false;
            }
            return true;
          })
          .map(({ role: cardRole, items }) =>
            role?.includes(cardRole) &&
            items.map(({ title, description, link }, index) => {
              let marginClass = "";
              if (index === 5) {
                marginClass = "mb-0";
              } else if (index >= 4) {
                marginClass = "mb-4 mb-sm-0";
              } else if (index >= 3) {
                marginClass = "mb-4 mb-lg-0";
              } else {
                marginClass = "mb-4";
              }

              return (
                <div
                  key={link}
                  className={`col-12 col-sm-6 col-lg-4 d-flex ${marginClass}`}
                >
                  <Card
                    className={`gestionCard  h-100 w-100 d-flex flex-column ${cardRole === "ROLE_ADMIN" ? "unclickable" : ""}`}
                    onClick={() => {
                      if (!(pathname === '/dashboard/projects' && cardRole === 'ROLE_ADMIN')) {
                        router.push(link);
                      }
                    }}
                  >
                    <div className="gestionCard__inner d-flex flex-column h-100">
                      <span className='title fs-20 fs-md-24'>{title}</span>
                      <p className="gestionCard__desc flex-grow-1 fs-14 fs-md-16">{description}</p>
                      {!(pathname === '/dashboard/projects' && cardRole === 'ROLE_ADMIN') && (
                        <span className="gestionCard__arrow align-self-end">
                          <ArrowRightOutlined />
                        </span>
                      )}
                    </div>
                  </Card>
                </div>
              );
            })
          )}
      </div>
    </>
  );

}
export default GestionFooter;


