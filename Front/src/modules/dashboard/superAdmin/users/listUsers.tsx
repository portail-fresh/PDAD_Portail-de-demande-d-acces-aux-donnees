"use client";

import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import { getUsersList } from "@/services/admin";
import { getDataBase } from "@/services/cohorte";
import {
  DownOutlined,
  EyeOutlined,
  MoreOutlined,
  ReloadOutlined,
  SearchOutlined,
  UpOutlined
} from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import {
  Button,
  Dropdown,
  Form,
  Grid,
  Input,
  Modal,
  Select,
  Table,
  TablePaginationConfig,
  Tag,
  Tooltip,
  Typography
} from "antd";
import { SorterResult } from "antd/es/table/interface";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { useIntl } from "react-intl";

const ListUsers = () => {
  const router = useRouter();
  const [form] = Form.useForm();
  const intl = useIntl();

  const [showDetail, setShowDetail] = useState(false);
  const [detailUser, setDetailUser] = useState<any>();
  const { Title } = Typography;

  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const searchParams = useSearchParams();
  const [sorter, setSorter] = useState<{
    field?: string;
    order?: "ASC" | "DESC";
  }>({});
  const [isFilterOpen, setIsFilterOpen] = useState(true);

  const initialPage = parseInt(searchParams.get("nbPage") || "1", 10);
  const initialPageSize = parseInt(
    searchParams.get("itemsPerPage") || "10",
    10
  );
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [filters, setFilters] = useState<{
    firstname?: "";
    lastname?: "";
    email?: "";
    cohortId?: [];
  }>({});

  const { data: listUsersData, isLoading } = useQuery({
    queryKey: ["listusers", currentPage, pageSize, filters, sorter],
    queryFn: () =>
      getUsersList({
        nbPage: currentPage,
        itemsPerPage: pageSize,
        filters,
        orderBy: sorter.field,
        direction: sorter.order,
      }),
  });

  const handleSearch = () => {
    const values = form.getFieldsValue();
    setFilters({
      firstname: values.firstname,
      lastname: values.lastname,
      email: values.email,
      cohortId: values.cohortes,
    });
    setCurrentPage(1);
  };

  const handleResetFilters = () => {
    form.resetFields();
    setFilters({});
    setCurrentPage(1);
  };

  const handleTableChange = (
    pagination: TablePaginationConfig,
    sorterParam: SorterResult<any> | SorterResult<any>[]
  ) => {
    handleAntTableChange(
      pagination,
      sorterParam,
      searchParams,
      setCurrentPage,
      setPageSize,
      setSorter,
      (url) => router.replace(url)
    );
  };

  const { data: database } = useQuery({
    queryKey: ["database", { compact: true }],
    queryFn: () => getDataBase({ compact: true }),
  });

  const columns: any = [
    {
      title: intl.formatMessage({ id: 'usersList.tableColumn.name' }),
      dataIndex: "lastname",
      key: "lastname",
      sorter: true,
      responsive: ["lg", "xl", "xxl"],
      render: (lastname: string | null) => lastname || "—",
    },
    {
      title: intl.formatMessage({ id: 'usersList.tableColumn.firstName' }),
      dataIndex: "firstname",
      key: "firstname",
      sorter: true,
      responsive: ["lg", "xl", "xxl"],
      render: (firstname: string | null) => firstname || "—",
    },
    { title: intl.formatMessage({ id: 'usersList.tableColumn.email' }), dataIndex: "email", key: "email", sorter: true },
    {
      title: intl.formatMessage({ id: 'usersList.tableColumn.cohorts' }),
      key: "cohorts",
      render: (_: any, record: any) => (
        <div className="utilisateur-grp-columns">
          <div className="d-flex flex-wrap gap-2 align-items-center">
            {record.cohorts.map((c: any) => (
              <Link
                key={c.id}
                href={`/dashboard/projects/cohortes/${c.id}/cohortesDetails`}
                target="_blank"
              >
                <span className="cohorte-chip">{c.name}</span>
              </Link>
            ))
            }
          </div>
        </div>
      ),
    },
    {
      title: intl.formatMessage({ id: 'usersList.tableColumn.actions' }),
      key: "actions",
      render: (_: any, record: any) => {
        if (isMobile) {
          const items = [
            {
              key: "view",
              label: (
                <div
                  className="d-flex gap-2"
                  role="button"
                  tabIndex={0}
                  onClick={() => {
                    setDetailUser(record);
                    setShowDetail(true);
                  }}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      setDetailUser(record);
                      setShowDetail(true);
                    }
                  }}
                >
                  <EyeOutlined />
                  {intl.formatMessage({ id: "usersList.action.view" })}
                </div>
              ),
            }
          ];

          return (
            <div className="mobile-actions-container">
              <Dropdown
                menu={{ items }}
                trigger={["click"]}
                placement="bottomRight"
              >
                <Button icon={<MoreOutlined />} />
              </Dropdown>
            </div>
          );
        }

        return (
          <Tooltip title={intl.formatMessage({ id: 'usersList.action.view' })} placement="top">
            <Button
              icon={<EyeOutlined />}
              type="primary"
              onClick={() => { setDetailUser(record); setShowDetail(true) }}
            />
          </Tooltip>
        );
      },
    }
  ];

  return (
    <div>
      <div className="main-title d-flex justify-content-between">
        <p className="standard-title standard-title--center">
          {intl.formatMessage({ id: 'usersList.title' })} <span className="filet"></span>
        </p>
      </div>

      <details
        className="filter-section"
        open={isFilterOpen}
        onToggle={(e) => setIsFilterOpen((e.target as HTMLDetailsElement).open)}
      >
        <summary>
          <SearchOutlined className="me-2" />
          {intl.formatMessage({ id: 'filters.submit' })}
          {isFilterOpen ? (
            <UpOutlined className="ms-auto" />
          ) : (
            <DownOutlined className="ms-auto" />
          )}
        </summary>
        <div className="filter-section__content">
          <Form requiredMark={customizeRequiredMark} form={form} layout="vertical">
            <div className="row">
              <div className="col-12 col-md-3">
                <Form.Item name="lastname">
                  <Input placeholder={intl.formatMessage({ id: 'usersList.filter.name' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-3">
                <Form.Item name="firstname">
                  <Input placeholder={intl.formatMessage({ id: 'usersList.filter.firstName' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-3">
                <Form.Item name="email">
                  <Input placeholder={intl.formatMessage({ id: 'usersList.filter.email' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-3">
                <Form.Item name="cohortes">
                  <Select
                    mode="multiple"
                    placeholder={intl.formatMessage({ id: 'usersList.filter.cohort' })}
                    optionLabelProp="label"
                    loading={isLoading}
                    onChange={handleSearch}
                    disabled={isLoading}
                    allowClear
                    optionFilterProp="children"
                  >
                    {database?.map((c: any) => (
                      <Select.Option key={c.id} value={c.id} label={c.name}>
                        {c.name}
                      </Select.Option>
                    ))}
                  </Select>
                </Form.Item>
              </div>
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

      <div className={`table-standard ${isTabletOrLess ? "mobile-view" : ""}`}>
        <Table
          columns={columns}
          dataSource={listUsersData?.items || []}
          rowKey="id"
          scroll={{ x: true }}
          loading={isLoading}
          onChange={handleTableChange}
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listUsersData?.pagination?.totalItems || 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
          rowClassName={(_, index) =>
            index % 2 === 0 ? "table-row-white" : "table-row-gray"
          }
          locale={getAntdTableLocale(intl)}
        />
      </div>

      <Modal
        open={showDetail}
        closable={false}
        centered
        maskClosable={true}
        footer={null}
        width={800}
      >
        <Title level={2}>{intl.formatMessage({ id: 'usersList.view.detail.title' })}</Title>
        <div className="row">
          <div className="d-flex flex-column col-md-6 col-xs-12">
            <span className="detail-user__title">
              {intl.formatMessage({ id: 'usersList.tableColumn.createdAt' })}
            </span>
            <span className="detail-user__value">{detailUser?.createdAt || "—"}</span>
          </div>

          <div className="d-flex flex-column col-md-6 col-xs-12">
            <span className="detail-user__title">
              {intl.formatMessage({ id: 'usersList.tableColumn.updatedAt' })}
            </span>
            <span className="detail-user__value">{detailUser?.updatedAt || "—"}</span>
          </div>

          <div className="d-flex flex-column col-md-6 col-xs-12">
            <span className="detail-user__title">
              {intl.formatMessage({ id: 'usersList.tableColumn.firstName' })}
            </span>
            <span className="detail-user__value">{detailUser?.firstname || "—"}</span>
          </div>
          <div className="d-flex flex-column col-md-6 col-xs-12">
            <span className="detail-user__title">
              {intl.formatMessage({ id: 'usersList.tableColumn.name' })}
            </span>
            <span className="detail-user__value">{detailUser?.lastname || "—"}</span>
          </div>

          <div className="d-flex flex-column col-md-6 col-xs-12">
            <span className="detail-user__title">
              {intl.formatMessage({ id: 'usersList.tableColumn.email' })}
            </span>
            <span className="detail-user__value">{detailUser?.email || "—"}</span>
          </div>

          {detailUser?.cohorts?.length == 0 &&
            <div className="d-flex flex-column col-md-6 col-xs-12">
              <span className="detail-user__title">
                {intl.formatMessage({ id: 'usersList.tableColumn.roles' })}
              </span>
              <span className="detail-user__value">
                {detailUser?.roles?.length
                  ? detailUser.roles
                    .map((role: any) => intl.formatMessage({ id: `role.${role}` }))
                    .join(', ')
                  : '—'}
              </span>
            </div>
          }

          {detailUser?.cohorts?.length > 0 &&
            <div className="mt-2 table-standard">
              <Table
                dataSource={detailUser?.cohorts || []}
                rowKey="id"
                pagination={false}
                columns={[
                  {
                    title: intl.formatMessage({ id: 'usersList.tableColumn.cohorts' }),
                    dataIndex: 'name',
                    key: 'name',
                    render: (text: string, record: any) => (
                      <Link
                        href={`/dashboard/projects/cohortes/${record.id}/cohortesDetails`}
                        target="_blank"
                      >
                        {text}
                      </Link>
                    ),
                  },
                  {
                    title: intl.formatMessage({ id: 'usersList.tableColumn.role' }),
                    dataIndex: 'roles',
                    key: 'roles',
                    render: (roles: any[]) =>
                      roles && roles.length > 0
                        ? roles
                          .map((r) =>
                            intl.formatMessage({ id: `role.${r.code}` }, { defaultMessage: r.label })
                          )
                          .join(', ')
                        : '—',
                  },
                ]}
              />
            </div>
          }

          <div className="d-flex justify-content-center gap-2 mt-4">
            <Button type="primary" className="standard-button" onClick={() => { setShowDetail(false) }}>
              {intl.formatMessage({ id: 'usersList.view.detail.btn' })}
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  );
};

export default ListUsers;
