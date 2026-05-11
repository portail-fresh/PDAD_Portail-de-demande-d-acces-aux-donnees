"use client";

import GestionFooter from "@/components/GestionFooter";
import { useAuth } from "@/contexts/AuthContext";
import AddCohorteModal from "@/modules/dashboard/projects/cohortes/AddCohorteModal";
import AssignModal from "@/modules/dashboard/projects/cohortes/AssignModal";
import EspaceDocumentaire from "@/modules/dashboard/projects/espaceDocumentaire/espaceDocumentaire";
import { getAdminListcompact } from "@/services/admin";
import { getCohortById } from "@/services/cohorte";
import { viewDocument } from "@/services/download";
import { EditOutlined, HomeOutlined, PlusOutlined } from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import { Breadcrumb, Button, Tag, Tooltip, Image } from "antd";
import { useParams, usePathname, useRouter, useSearchParams } from "next/navigation";
import { useEffect, useState } from "react";
import { useIntl } from "react-intl";
import Link from "next/link";

const CohorteDetails = () => {
  const [isEditModalVisible, setIsEditModalVisible] = useState(false);
  const [selectedCohort, setSelectedCohort] = useState<any>(null);
  const [assignModal, setAssignModal] = useState(false);
  const [cohortimgurl, setcohortimgurl] = useState<string | null>(null);
  const router = useRouter();
  const params = useParams();
  const pathname = usePathname();

  const { role } = useAuth();
  const id = Number(params?.id);
  const { data: cohort } = useQuery({
    queryKey: ["cohortDetails", id],
    queryFn: () => getCohortById(id),
    enabled: !!id,
  });

  const searchParams = useSearchParams();
  const tabFromUrl = searchParams?.get("tab") ?? "presentation";
  const [activeSection, setActiveSection] = useState(tabFromUrl);
  useEffect(() => {
    setActiveSection(tabFromUrl);
  }, [tabFromUrl]);
  const intl = useIntl();
  const assignAdmin = (record: any) => {
    setSelectedCohort(record);
    setAssignModal(true);
  };
  const { data: listAdminData } = useQuery({
    queryKey: ["listadmin", { compact: true }],
    queryFn: () => getAdminListcompact({ compact: true }),
  });


  const getHighestRole = (roles: string[] = []) => {
    if (roles.includes("ROLE_SUPERADMIN")) return "SUPERADMIN";
    if (roles.includes("ROLE_ADMIN")) return "ADMIN";
    if (roles.includes("ROLE_RESEARCHER") || roles.includes("ROLE_OPERATOR")) return "RESEARCHER_OR_OPERATOR";
    return "UNKNOWN";
  };

  const roleLevel = getHighestRole(cohort?.cohortCurrentUserRoles);
  const visibleTabs = [
    "presentation",
    ...((roleLevel === "SUPERADMIN" || roleLevel === "ADMIN") && cohort?.isArchived === false ? ["documents"] : []),
    ...(roleLevel === "ADMIN" && cohort?.isArchived === false ? ["gestion"] : []),
  ];

  useEffect(() => {
    if (!tabFromUrl) return;

    const isAdmin = cohort?.cohortCurrentUserRoles?.includes("ROLE_ADMIN");
    const isSuperAdmin = cohort?.cohortCurrentUserRoles?.includes("ROLE_SUPERADMIN");

    if ((tabFromUrl === "administration" && !isAdmin) || (cohort?.isArchived === true)) {
      router.replace(`/dashboard/projects/cohortes/${id}/cohortesDetails?tab=presentation`);
    }
    if ((tabFromUrl === "documents" && !(isAdmin || isSuperAdmin)) || (cohort?.isArchived === true)) {
      router.replace(`/dashboard/projects/cohortes/${id}/cohortesDetails?tab=presentation`);
    }
  }, [tabFromUrl, cohort?.cohortCurrentUserRoles, id, router , cohort?.isArchived]);
  

  useEffect(() => {
    let objectUrl: string | null = null;
    const fetchcohorteimg = async () => {
      if (!cohort?.filenamePath) return;
      try {
        const { blobUrl } = await viewDocument(cohort.filenamePath);
        objectUrl = blobUrl;
        setcohortimgurl(blobUrl);
      }
      catch (error) {

      }
    };
    fetchcohorteimg();
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
    }
    
  }, [cohort?.filenamePath]); 

  return (
    <>
      <p>
        <Breadcrumb separator=">">
          <Breadcrumb.Item href="/dashboard/projects">
            <HomeOutlined className="fs-6"  />
          </Breadcrumb.Item>

          <Breadcrumb.Item>
            <Link
              href={pathname.includes("myCohorts")
                ? "/dashboard/projects/myCohorts"
                : "/dashboard/projects/cohortes"}
              className="breadcrumb-link"
            >
              {intl.formatMessage({ id: 'cohortDetails.breadcrumb' })}
            </Link>
          </Breadcrumb.Item>

          <Breadcrumb.Item>
            <span
              className="breadcrumb-current"
            >
              {cohort?.name}
            </span>
          </Breadcrumb.Item>

        </Breadcrumb>
      </p>
      {/* Header */}
      <div className="cohorte-details">
        <div className="cohorte-details__left">
          {/* Title + Status */}
          <div className="cohorte-details__top">
            <Tag
              color={cohort?.isArchived ? "orange" : "green"}
              className="fw-bold"
            >
              {cohort?.isArchived ? intl.formatMessage({ id: 'cohortDetails.status.archived' }) : "Active"}
            </Tag>
            <h2 className="cohorte-details__title">
              {cohort?.name}
            </h2>

          </div>

          {/* Themes */}
          <div className="cohorte-details__tags">
            {cohort?.themes?.map((theme: any) => (
              <Tooltip
                title={theme.description || ""}
                placement="bottom"
                key={theme.id}
              >
                <span className="tag">{theme.name}</span>
              </Tooltip>
            ))}
          </div>
        </div>

        <div className="cohorte-details__right">
          {cohort?.filenamePath && cohortimgurl ? (
            <Image
              src={cohortimgurl}
              alt="Cohorte logo"
              className="cohorte-details__logo"
              width={200}
              height={200}
            />
          ) : (
            <div className="fallback-text">{intl.formatMessage({ id: 'noImage' })}</div>
          )}
        </div>
      </div>

      {/* Tabs */}
      <div className="cohorte-tabs">
        {visibleTabs.map((key) => (
          <button
            key={key}
            onClick={() => {
              setActiveSection(key);
              const url = new URL(window.location.href);
              url.searchParams.set("tab", key);
              window.history.replaceState(null, "", url.toString());
            }}
            className={`tab-btn ${activeSection === key ? "active" : ""}`}
          >
            {key === "presentation"
              ? intl.formatMessage({ id: 'cohortDetails.tabs.presentation' })
              : key === "documents"
                ? intl.formatMessage({ id: 'cohortDetails.tabs.documents' })
                : intl.formatMessage({ id: 'cohortDetails.tabs.gestion' })}
          </button>
        ))}
      </div>

      {/* Objectifs */}
      <div className="cohorte-content">
        {activeSection === "presentation" && (
          <>
            {/* Description */}
            <div className="d-flex justify-content-between align-items-center mb-2">
              <h3 className="cohorte-content__description">
                {intl.formatMessage({ id: 'cohortDetails.section.description' })}
                {roleLevel === "ADMIN" && cohort?.isArchived === false &&
                  <Button
                    icon={<EditOutlined />}
                    onClick={() => setIsEditModalVisible(true)}
                    type="primary"
                    className="cohorte-content__edit"
                  >
                  </Button>
                }
              </h3>
              {roleLevel === "SUPERADMIN" && cohort?.isArchived === false &&
                <Button
                  icon={<EditOutlined />}
                  onClick={() => { setIsEditModalVisible(true) }}
                  type="primary"
                >
                  {intl.formatMessage({ id: 'cohortDetails.button.edit' })}
                </Button>
              }
            </div>
            <p dangerouslySetInnerHTML={{ __html: cohort?.description || "" }} />


            {cohort?.WebSite && (
              <div className="cohorte-content__block">
                <h4 className="cohorte-content__admin">
                  {intl.formatMessage({ id: 'cohortDetails.section.website' }) || "Lien vers la cohorte"}
                </h4>
                <a
                  href={cohort.WebSite}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="cohorte-content__link"
                >
                  {cohort.WebSite.replace(/^https?:\/\//, '')}
                </a>
              </div>
            )}


            {cohort?.responsable && (
              <div className="cohorte-content__block">
                <h4 className="cohorte-content__admin">
                  {intl.formatMessage({ id: 'cohortDetails.section.responsables' }) || "Responsables de traitement"}
                </h4>
                <ul className="cohorte-content__list">
                  {cohort.responsable.split(";").map((resp: string, idx: number) => (
                    <li key={idx}>{resp.trim()}</li>
                  ))}
                </ul>
              </div>
            )}



            {/* Admins */}
            <div className="cohorte-content__block">
              <div className="d-flex align-items-center mb-2">
                <h4 className="cohorte-content__admin">
                  {intl.formatMessage({ id: 'cohortDetails.section.admins' })}
                </h4>
                {(roleLevel === "SUPERADMIN" || roleLevel === "ADMIN") && cohort?.isArchived === false && (
                  <Tooltip title={intl.formatMessage({ id: 'cohortDetails.section.admins.addadmin' })}>
                    <Button
                      shape="circle"
                      size="middle"
                      type="link"
                      className="cohorte-content__adminIcon"
                      icon={<PlusOutlined />}
                      onClick={() => {
                        assignAdmin(cohort);
                      }}
                    ></Button>
                  </Tooltip>
                )}
              </div>
              <div className="cohorte-content__list">
                {cohort?.administrators?.length > 0 ? (
                  <ul>
                    {cohort.administrators.map((admin: any) => (
                      <li key={admin.id}>
                        {admin.firstname} {admin.lastname}
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p className="text-muted">Aucun administrateur</p>
                )}
              </div>
            </div>
          </>
        )}

        {activeSection === "documents" && (
          <EspaceDocumentaire cohorteId={String(id)} />
        )}

        {activeSection === "gestion" && role?.includes("ROLE_ADMIN") && (
          <GestionFooter cohorteId={String(id)} />
        )}
      </div>
      <AddCohorteModal
        visible={isEditModalVisible}
        onClose={() => setIsEditModalVisible(false)}
        admins={listAdminData || []}
        theme={cohort?.themes || []}
        cohorteToEdit={cohort}
        imgofcohorttoedit={cohortimgurl}
      />

      <AssignModal
        visible={assignModal}
        onCancel={() => setAssignModal(false)}
        cohortId={selectedCohort?.id}
        assignedAdmins={selectedCohort?.administrators ?? []}
      />
    </>
  );
};

export default CohorteDetails;
