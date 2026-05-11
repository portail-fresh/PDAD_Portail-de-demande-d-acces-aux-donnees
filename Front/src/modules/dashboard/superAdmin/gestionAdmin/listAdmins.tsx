"use client";

import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import { getAdminList } from "@/services/admin";
import { getDataBase } from "@/services/cohorte";
import {
  DeleteOutlined,
  DownOutlined,
  EditOutlined,
  MoreOutlined,
  PlusOutlined,
  ReloadOutlined,
  SearchOutlined,
  UpOutlined,
} from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import {
  Button,
  Dropdown,
  Form,
  Grid,
  Input,
  Select,
  Table,
  TablePaginationConfig
} from "antd";
import { SorterResult } from "antd/es/table/interface";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { useIntl } from "react-intl";
import AddAdminModal from "./addAdminModal";
import AssignCohorteModal from "./assignCohorteModal";
import DeleteConfirmation from "./deleteConfirmation";
const { useBreakpoint } = Grid;

const Listadmins = () => {
  const router = useRouter();
  const [form] = Form.useForm();
  const isTabletOrLess = useIsTabletOrLess(991);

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
    cohortIds?: [];
  }>({});

  const { data: listAdminData, isLoading } = useQuery({
    queryKey: ["listadmin", currentPage, pageSize, filters, sorter],
    queryFn: () =>
      getAdminList({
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
      cohortIds: values.cohortes,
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

  const [isAdminModalVisible, setIsAdminModalVisible] = useState(false);
  const [adminToEdit, setAdminToEdit] = useState<Admin | null>(null);

  const [isAssignModalVisible, setIsAssignModalVisible] = useState(false);
  const [adminForAssign, setAdminForAssign] = useState<Admin | null>(null);

  const [isDeleteModalVisible, setIsDeleteModalVisible] = useState(false);
  const [adminToDelete, setAdminToDelete] = useState<Admin | null>(null);

  const intl = useIntl();

  const openAddModal = () => {
    setAdminToEdit(null);
    setIsAdminModalVisible(true);
  };

  const openEditModal = (admin: Admin) => {
    setAdminToEdit(admin);
    setIsAdminModalVisible(true);
  };

  //  Handle delete confirmation
  const handleDelete = (record: any) => {
    setAdminToDelete(record);
    setIsDeleteModalVisible(true);
  };

  const openAssignModal = (record: any) => {
    setAdminForAssign(record);
    setIsAssignModalVisible(true);
  };
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const columns: any = [
    {
      title: intl.formatMessage({ id: 'adminList.tableColumn.name' }),
      dataIndex: "lastname",
      key: "lastname",
      sorter: true,
      responsive: ["lg", "xl", "xxl"],
      render: (lastname: string | null) => lastname || "—",
    },
    {
      title: intl.formatMessage({ id: 'adminList.tableColumn.firstName' }),
      dataIndex: "firstname",
      key: "firstname",
      sorter: true,
      responsive: ["lg", "xl", "xxl"],
      render: (firstname: string | null) => firstname || "—",
    },
    { title: intl.formatMessage({ id: 'adminList.tableColumn.email' }), dataIndex: "email", key: "email", sorter: true },
    {
      title: intl.formatMessage({ id: 'adminList.tableColumn.cohorts' }),
      key: "cohorts",
      render: (_: any, record: Admin) => (
        <div className="utilisateur-grp-columns">
          <div className="d-flex flex-wrap gap-2 align-items-center">
            {record.cohorts?.length ? (
              record.cohorts.map((c) => (
                <Link
                  key={c.id}
                  href={`/dashboard/projects/cohortes/${c.id}/cohortesDetails`}
                  target="_blank"
                >
                  <span className="cohorte-chip">{c.name}</span>
                </Link>
              ))
            ) : (
              <span className="cohorte-none">Aucune</span>
            )}
            <Button
              icon={<PlusOutlined />}
              className="plus-outlined"
              onClick={() => openAssignModal(record)}
            />
          </div>
        </div>
      ),
    },
    {
      title: intl.formatMessage({ id: 'adminList.tableColumn.actions' }),
      key: "actions",
      render: (_: any, record: Admin) => {
        if (isMobile) {
          const items = [
            {
              key: "edit",
              label: (
                <div
                  className="d-flex gap-2"
                  role="button"
                  tabIndex={0}
                  onClick={() => openEditModal(record)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      openEditModal(record);
                    }
                  }}
                >
                  <EditOutlined />
                  {intl.formatMessage({ id: "adminList.action.edit" })}
                </div>
              ),
            },
            {
              key: "delete",
              label: (
                <div
                  className="d-flex gap-2"
                  role="button"
                  tabIndex={0}
                  onClick={() => handleDelete(record.id)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      handleDelete(record.id);
                    }
                  }}
                >
                  <DeleteOutlined />
                  {intl.formatMessage({ id: "adminList.action.delete" })}
                </div>
              ),
            },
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
          <div className="actions-container">
            <Button
              icon={<EditOutlined />}
              type="primary"
              className="edit-user-button"
              onClick={() => openEditModal(record)}
            >
              {intl.formatMessage({ id: 'adminList.action.edit' })}
            </Button>

            <Button
              type="primary"
              danger
              icon={<DeleteOutlined />}
              className="delete-user-button"
              onClick={() => handleDelete(record?.id)}
            >
              {intl.formatMessage({ id: 'adminList.action.delete' })}
            </Button>
          </div>
        );
      },
    }
  ];

  const { data: database } = useQuery({
    queryKey: ["database", { compact: true }],
    queryFn: () => getDataBase({ compact: true }),
  });

  return (
    <div>
      <div className="main-title d-flex justify-content-between">
        <p className="standard-title standard-title--center">
          {intl.formatMessage({ id: 'adminList.title' })} <span className="filet"></span>
        </p>
        <Button type="primary" icon={<PlusOutlined />} onClick={openAddModal}>
          {intl.formatMessage({ id: 'adminList.button.add' })}
        </Button>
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
                  <Input placeholder={intl.formatMessage({ id: 'adminList.filter.name' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-3">
                <Form.Item name="firstname">
                  <Input placeholder={intl.formatMessage({ id: 'adminList.filter.firstName' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-3">
                <Form.Item name="email">
                  <Input placeholder={intl.formatMessage({ id: 'adminList.filter.email' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-3">
                <Form.Item name="cohortes">
                  <Select
                    mode="multiple"
                    placeholder={intl.formatMessage({ id: 'adminList.filter.cohort' })}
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
          dataSource={listAdminData?.items || []}
          rowKey="id"
          scroll={{ x: true }}
          loading={isLoading}
          onChange={handleTableChange}
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listAdminData?.pagination?.totalItems || 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
          rowClassName={(_, index) =>
            index % 2 === 0 ? "table-row-white" : "table-row-gray"
          }
          locale={getAntdTableLocale(intl)}
        />
      </div>

      <AddAdminModal
        visible={isAdminModalVisible}
        onClose={() => setIsAdminModalVisible(false)}
        adminToEdit={adminToEdit}
      />

      {/*  Delete Confirmation Modal */}
      <DeleteConfirmation
        visible={isDeleteModalVisible}
        onCancel={() => setIsDeleteModalVisible(false)}
        adminToDelete={adminToDelete}
      />

      <AssignCohorteModal
        visible={isAssignModalVisible}
        onClose={() => setIsAssignModalVisible(false)}
        adminToAssign={adminForAssign}
      />
    </div>
  );
};

export default Listadmins;
