"use client";

import { MultiLineTruncateWithTooltip, TruncatedTitle } from "@/components/truncatedText";
import { useAuth } from "@/contexts/AuthContext";
import { getCohortList } from "@/services/cohorte";
import {
  EditOutlined,
  EyeOutlined, PlusOutlined,
  ReloadOutlined,
  SearchOutlined,
  UpOutlined,
  UserOutlined
} from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import {
  Button,
  Card,
  Divider,
  Empty,
  Form,
  Input,
  Pagination,
  Select,
  Tag,
  Tooltip
} from "antd";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { useIntl } from "react-intl";
import AssignModal from "./AssignModal";
import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { getAdminListcompact } from "@/services/admin";
import { getThemeList } from "@/services/themes";

const MyCohortesList = () => {
  const { role } = useAuth();
  const [assignModal, setAssignModal] = useState(false);
  const [selectedCohort, setSelectedCohort] = useState<any>(null);
  const [form] = Form.useForm();


  const router = useRouter();
  const searchParams = useSearchParams();

  const initialPage = parseInt(searchParams.get("nbPage") || "1", 9);
  const initialPageSize = parseInt(searchParams.get("itemsPerPage") || "10", 9);

  const intl = useIntl();

  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [filters, setFilters] = useState<{
    name?: string;
    isArchived?: boolean;
    userIds?: number[];
    themeIds?: number[];
  }>({
    isArchived: false,
  });


  const { data: listAdminData, isLoading: adminReady } = useQuery({
    queryKey: ["listadmin", { compact: true }],
    queryFn: () => getAdminListcompact({ compact: true }),
    enabled: !!localStorage.getItem('token'),
  });

  const { data: listThemeData } = useQuery({
    queryKey: ["listtheme"],
    queryFn: () => getThemeList(),
    enabled: !!localStorage.getItem('token'),
  });

  const { data: cohortesData, isLoading, isError, refetch } = useQuery({
    queryKey: ["cohortes", currentPage, pageSize, filters],
    queryFn: () => getCohortList(false, currentPage, pageSize, filters, true),
  });

  const handlePageChange = (page: number, size: number) => {
    setCurrentPage(page);
    setPageSize(size);
    const newParams = new URLSearchParams(searchParams.toString());
    newParams.set("nbPage", page.toString());
    newParams.set("itemsPerPage", size.toString());
    router.replace(`?${newParams.toString()}`);
  };

  const handlePageSizeChange = (current: number, size: number) => {
    setCurrentPage(1);
    setPageSize(size);
    const params = new URLSearchParams(searchParams.toString());
    params.set("nbPage", "1");
    params.set("itemsPerPage", size.toString());
    router.replace(`?${params.toString()}`);
  };


  const assignAdmin = (record: any) => {
    setSelectedCohort(record);
    setAssignModal(true);
  };

  const getHighestRole = (roles: string[] = []) => {
    if (roles.includes("ROLE_SUPERADMIN")) return "SUPERADMIN";
    if (roles.includes("ROLE_ADMIN")) return "ADMIN";
    if (roles.includes("ROLE_RESEARCHER") || roles.includes("ROLE_OPERATOR")) return "RESEARCHER_OR_OPERATOR";
    return "UNKNOWN";
  };

  const handleSearch = () => {
    const values = form.getFieldsValue();

    let archiveFilter;
    if (values.isArchived === "archived") archiveFilter = true;
    else if (values.isArchived === "active") archiveFilter = false;
    else archiveFilter = undefined;

    setFilters({
      name: values.nameCohort,
      userIds: values.admin,
      themeIds: values.theme,
      isArchived: archiveFilter,
    });
    setCurrentPage(1);
  };

  const handleResetFilters = () => {
    form.resetFields();
    setFilters({ isArchived: false });
    setCurrentPage(1);
  };


  return (
    <div className="">
      {/* Page header */}
      {localStorage.getItem('token') && (
        <>
          <div className="main-title d-flex justify-content-between">
            <p className="standard-title">
              {intl.formatMessage({ id: 'myCohortList.title' })}
              <span className="filet"></span>
            </p>
          </div>
          {/* Filter Section */}
          <details className="filter-section" open>
            <summary>
              <SearchOutlined className="me-2" />
              {intl.formatMessage({ id: 'filters.submit' })}
              <UpOutlined className="ms-auto" />
            </summary>
            <div className="filter-section__content">
              <Form
                requiredMark={customizeRequiredMark}
                form={form}
                layout="vertical"
              >
                <div className="row">
                  <div className="col-md-4">
                    <Form.Item name="isArchived" initialValue="active">
                      <Select onChange={handleSearch}>
                        <Select.Option value="all">{intl.formatMessage({ id: 'cohortList.filter.database3' })}</Select.Option>
                        <Select.Option value="active">{intl.formatMessage({ id: 'cohortList.filter.database1' })}</Select.Option>
                        <Select.Option value="archived">{intl.formatMessage({ id: 'cohortList.filter.database2' })}</Select.Option>
                      </Select>
                    </Form.Item>
                  </div>
                  <div className="col-md-4">
                    <Form.Item name="nameCohort">
                      <Input
                        placeholder={intl.formatMessage({ id: 'cohortList.filter.name' })}
                        onBlur={handleSearch}
                      />
                    </Form.Item>
                  </div>
                  <div className="col-md-4">
                    <Form.Item name="admin">
                      <Select
                        mode="multiple"
                        placeholder={intl.formatMessage({ id: 'cohortList.filter.admin' })}
                        className="w-100"
                        loading={!listAdminData}
                        onChange={handleSearch}
                        allowClear
                        optionFilterProp="children"
                      >
                        {listAdminData?.map((admin: any) => (
                          <Select.Option key={admin.id} value={admin.id}>
                            {admin.firstname} {admin.lastname}
                          </Select.Option>
                        ))}
                      </Select>
                    </Form.Item>
                  </div>
                  {!role?.includes("ROLE_SUPERADMIN") &&
                    <div className="col-md-6">
                      <Form.Item name="theme">
                        <Select
                          mode="multiple"
                          placeholder={intl.formatMessage({ id: 'cohorte.filter.themes' })}
                          className="w-100"
                          loading={!listThemeData}
                          allowClear
                          onChange={handleSearch}
                        >
                          {listThemeData?.map((theme: any) => (
                            <Select.Option key={theme.id} value={theme.id}>
                              {theme?.name}
                            </Select.Option>
                          ))}
                        </Select>
                      </Form.Item>
                    </div>
                  }
                </div>
                <div className="d-flex justify-content-end gap-2">
                  <Button
                    type="primary"
                    icon={<SearchOutlined />}
                    onClick={handleSearch}
                  >
                    {intl.formatMessage({ id: 'filters.submit' })}
                  </Button>
                  <Button
                    type="primary"
                    icon={<ReloadOutlined />}
                    onClick={handleResetFilters}
                  >
                    {intl.formatMessage({ id: 'filters.reset' })}
                  </Button>
                </div>
              </Form>
            </div>
          </details>
        </>
      )}

      {/* List cohorts */}
      <div className="row">
        {isLoading && <p>{intl.formatMessage({ id: "ApplicationList.complementModal.loading" })}</p>}
        {isError && <p>Erreur lors du chargement des cohortes.</p>}
        {!cohortesData?.data.length && <Empty description="Aucune cohorte disponible." />}

        {!isLoading &&
          !isError && cohortesData?.data.map((cohort: any) => {
            const roleLevel = getHighestRole(cohort?.currentUserRoles);
            return (
              <div key={cohort?.id}
                className={`col-md-4 col-sm-6 mb-3 ${roleLevel !== "ADMIN" ? "admincard" : ""}`}
              >
                <Card
                  className={`cohorte-card h-100 bg-color-light`}
                >
                  <div className="cohorte-card-body">
                    <div>
                      <div className="d-flex justify-content-between align-items-center mb-2">
                        <div>
                          <Tag className="fw-bold mb-1" color={cohort?.isArchived === true ? "orange" : "green"}>
                            {cohort?.isArchived === true ?
                              intl.formatMessage({ id: 'cohortList.card.status.archived' }) : "Active"
                            }
                          </Tag>
                        </div>
                        <div className="d-flex gap-1">

                          {roleLevel === "ADMIN" && cohort?.isArchived === false ?
                            <Tooltip title={intl.formatMessage({ id: 'cohortList.card.edit' })}>
                              <Button
                                shape="circle"
                                icon={<EditOutlined />}
                                size="middle"
                                className="btn-icon-cohorte"
                                onClick={() => { router.push(`/dashboard/projects/myCohorts/${cohort?.id}/cohortesDetails`) }}
                              />
                            </Tooltip>
                            : <Tooltip title={intl.formatMessage({ id: 'cohortList.card.view' })}>
                              <Button
                                shape="circle"
                                icon={<EyeOutlined />}
                                size="middle"
                                className="btn-icon-cohorte"
                                onClick={() => { router.push(`/dashboard/projects/myCohorts/${cohort?.id}/cohortesDetails`) }}
                              />
                            </Tooltip>
                          }

                        </div>
                      </div>
                      <TruncatedTitle text={cohort?.name} />

                      {/* Card Content */}
                      <MultiLineTruncateWithTooltip
                        text={cohort?.description}
                        className="mb-2 text-666"
                      />
                      {cohort?.themes?.length > 0 && (() => {
                        const maxVisible = 2;
                        const visibleThemes = cohort.themes.slice(0, maxVisible);
                        const hiddenThemes = cohort.themes.slice(maxVisible);
                        const hiddenCount = hiddenThemes.length;

                        return (
                          <div className="cohort-list-tags">
                            {visibleThemes.map((theme: any) => (
                              <Tag key={theme?.id} className="tags cohort-list-tags_tag">
                                {theme?.name}
                              </Tag>
                            ))}
                            {hiddenCount > 0 && (
                              <Tooltip
                                title={hiddenThemes.map((t: any) => t.name).join(', ')}
                              >
                                <Tag className="tags cohort-list-tags_plus" >
                                  +{hiddenCount} plus
                                </Tag>
                              </Tooltip>
                            )}
                          </div>
                        );
                      })()}
                    </div>

                    <div>
                      <Divider className="my-5px" />
                      <span className="title fs-14 fs-md-14 purple-custom">{intl.formatMessage({ id: 'cohortList.card.admins' })} :
                        {["SUPERADMIN", "ADMIN"].includes(roleLevel ?? "") && cohort?.isArchived === false && (
                          <Tooltip title={intl.formatMessage({ id: 'cohortList.card.addadmin' })} >
                            <Button
                              shape="circle"
                              type="link"
                              className="icon-cercle"
                              icon={<PlusOutlined className="p-2" />}
                              onClick={() => assignAdmin(cohort)}
                            />
                          </Tooltip>
                        )}

                      </span>
                      <MultiLineTruncateWithTooltip
                        text={
                          cohort?.administrators.length > 0 ? (
                            <>
                              {cohort?.administrators.map((user: any) => (

                                <span key={user.id} className="me-2">
                                  <UserOutlined className="me-0 fw-bold fs-6"  /> {user.firstname} {user.lastname};&nbsp;
                                </span>
                              ))}
                            </>
                          ) : (
                            <span className="text-muted text-bg-light">Aucun admin assigné</span>
                          )
                        }
                      />
                    </div>
                  </div>
                </Card>
              </div>
            )
          })}
      </div>

      <div className="d-flex justify-content-end mt-4">
        {cohortesData?.data?.length > 0 && (
          <Pagination
            current={cohortesData?.pagination?.currentPage ?? currentPage}
            total={cohortesData?.pagination?.totalItems ?? 0}
            pageSize={cohortesData?.pagination?.itemsPerPage ?? pageSize}
            onChange={handlePageChange}
            showSizeChanger
            pageSizeOptions={["9", "12", "15", "18", "21"]}
            onShowSizeChange={handlePageSizeChange}
          />
        )}
      </div>


      <AssignModal
        visible={assignModal}
        onCancel={() => setAssignModal(false)}
        cohortId={selectedCohort?.id}
        assignedAdmins={selectedCohort?.administrators ?? []}
      />
    </div>


  );
};

export default MyCohortesList;
