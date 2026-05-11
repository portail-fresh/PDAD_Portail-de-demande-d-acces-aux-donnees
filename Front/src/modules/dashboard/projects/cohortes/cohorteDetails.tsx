"use client";

import GestionFooter from "@/components/GestionFooter";
import { useAuth } from "@/contexts/AuthContext";
import { getAdminListcompact } from "@/services/admin";
import { getCohortById } from "@/services/cohorte";
import { EditOutlined, HomeOutlined, PlusOutlined } from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import { Breadcrumb, Button, Tag, Tooltip, Image } from "antd";
import { useParams, useRouter, useSearchParams } from "next/navigation";
import { useEffect, useState } from "react";
import { useIntl } from "react-intl";
import EspaceDocumentaire from "../espaceDocumentaire/espaceDocumentaire";
import AddCohorteModal from "./AddCohorteModal";
import AssignModal from "./AssignModal";
import Link from "next/link";


const CohorteDetails = () => {
  const [isEditModalVisible, setIsEditModalVisible] = useState(false);
  const [selectedCohort, setSelectedCohort] = useState<any>(null);
  const [assignModal, setAssignModal] = useState(false);

  const router = useRouter();
  const params = useParams();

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
    ...(roleLevel === "SUPERADMIN" || roleLevel === "ADMIN" ? ["documents"] : []),
    ...(roleLevel === "ADMIN" ? ["administration"] : []),
  ];
  useEffect(() => {
    if (!tabFromUrl) return;

    const isAdmin = cohort?.cohortCurrentUserRoles?.includes("ROLE_ADMIN");
    const isSuperAdmin = cohort?.cohortCurrentUserRoles?.includes("ROLE_SUPERADMIN");

    if (tabFromUrl === "administration" && !isAdmin) {
      // Redirect unauthorized admin
      router.replace(`/dashboard/projects/cohortes/${id}/cohortesDetails/administrator`);
    }

    if (tabFromUrl === "documents" && !(isAdmin || isSuperAdmin)) {
      // Redirect unauthorized docs viewer
      router.replace(`/dashboard/projects/cohortes/${id}/cohortesDetails?tab=presentation`);
    }
  }, [tabFromUrl, cohort?.cohortCurrentUserRoles, id, router]);

  return (
    <>
      <p>
        <Breadcrumb separator=">">
          <Breadcrumb.Item href="/">
            <HomeOutlined className="fs-6" />
          </Breadcrumb.Item>

          <Breadcrumb.Item>
            <Link href="/dashboard/projects/cohortes" className="breadcrumb-link">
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
      <div className="cohorte-details-card">
        <div className="cohorte-left">
          {/* Title + Status */}
          <div className="cohorte-header-top">
            <h2 className="cohorte-title mb-0">{cohort?.name}</h2>
            <Tag
              color={cohort?.isArchived ? "orange" : "green"}
              className="fw-medium fw-bold"
            >
              {cohort?.isArchived ? intl.formatMessage({ id: 'cohortDetails.status.archived' }) : "Active"}
            </Tag>
          </div>

          {/* Themes */}
          <div className="cohorte-tags">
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

          {/* Tabs */}
          <div className="cohorte-custom-tabs">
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
                    : intl.formatMessage({ id: 'cohortDetails.tabs.administration' })}
              </button>
            ))}
          </div>
        </div>

        <div className="cohorte-right">
          <Image
            src={`${process.env.NEXT_APP_ASSETS}${cohort?.filenamePath}`}
            alt="Logo COBLANCE"
            className="cohorte-logo"
            width={200}
            height={200}
          />
        </div>
      </div>

      {/* Objectifs */}
      {activeSection === "presentation" && (
        <>
          {/* Description */}
          <div className="cohorte-section d-flex justify-content-between align-items-center mb-2">
            <h3 className="section-title fs-24 fs-md-28 mb-0">
              {intl.formatMessage({ id: 'cohortDetails.section.description' })}
            </h3>
            {(roleLevel === "SUPERADMIN" || roleLevel === "ADMIN") &&
              <Button
                icon={<EditOutlined />}
                onClick={() => setIsEditModalVisible(true)}
                type="primary"
              >
                {intl.formatMessage({ id: 'cohortDetails.button.edit' })}
              </Button>
            }
          </div>
          <p dangerouslySetInnerHTML={{ __html: cohort?.description || "" }} />
          {/* Admins */}
          <div className="cohorte-admin-block">
            <div className="d-flex align-items-center mb-2">
              <h4 className="cohorte-admin-title fs-28 fs-md-32 m-0">
                {intl.formatMessage({ id: 'cohortDetails.section.admins' })}
              </h4>
              {(roleLevel === "SUPERADMIN" || roleLevel === "ADMIN") && (
                <Tooltip title={intl.formatMessage({ id: 'cohortDetails.section.admins.addadmin' })}>
                  <Button
                    shape="circle"
                    size="middle"
                    type="link"
                    className="outlined-blue-offset"
                    icon={<PlusOutlined />}
                    onClick={() => {
                      assignAdmin(cohort);
                    }}
                  ></Button>
                </Tooltip>
              )}
            </div>
            <div className="cohorte-admin-list">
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

      {activeSection === "administration" && role?.includes("ROLE_ADMIN") && (
        <GestionFooter cohorteId={String(id)} />
      )}

      <AddCohorteModal
        visible={isEditModalVisible}
        onClose={() => setIsEditModalVisible(false)}
        admins={listAdminData || []}
        theme={cohort?.themes || []}
        cohorteToEdit={cohort}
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
