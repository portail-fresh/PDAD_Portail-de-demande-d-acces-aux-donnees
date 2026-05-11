"use client";

import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { getFormattedDate } from "@/Idev/helpers/DateHelper";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import { getCohortById } from "@/services/cohorte";
import { getThemeList } from "@/services/themes";
import { DeleteOutlined, DownOutlined, EditOutlined, HomeOutlined, MoreOutlined, PlusOutlined, ReloadOutlined, SearchOutlined, UpOutlined } from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import { Breadcrumb, Button, Dropdown, Form, Grid, Input, Table, TablePaginationConfig } from "antd";
import { SorterResult } from "antd/es/table/interface";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { useIntl } from "react-intl";
import AddThemeModal from "./addThemeModal";
import DeleteConfirmation from "./deleteConfirmation";
import Link from "next/link";
interface ThemeProps {
  cohorteId?: string;
}
const ThemesList: React.FC<ThemeProps> = ({
  cohorteId,
}) => {
  const [themeToDelete, setThemeToDelete] = useState<Theme | null>(null);
  const [isModalVisible, setIsModalVisible] = useState(false);
  const [themeToEdit, setThemeToEdit] = useState<any | null>(null);
  const [deleteModal, setIsDeleteModal] = useState(false);
  const intl = useIntl();
  const [sorter, setSorter] = useState<{ field?: string; order?: "ASC" | "DESC" }>({});
  const [isFilterOpen, setIsFilterOpen] = useState(true);

  const [form] = Form.useForm();
  const searchParams = useSearchParams();
  const router = useRouter();


  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const initialPage = parseInt(searchParams.get("nbPage") || "1", 10);
  const initialPageSize = parseInt(searchParams.get("itemsPerPage") || "10", 10);
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [filters, setFilters] = useState<{
    name?: string;
    description?: string;
  }>({});

  const { data: listThemeData } = useQuery({
    queryKey: ["listtheme", currentPage, pageSize, filters, sorter],
    queryFn: () => getThemeList({
      cohortId: Number(cohorteId),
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
      name: values.name,
      description: values.description,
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

  const showAddModal = () => {
    setThemeToEdit(null);
    setIsModalVisible(true);
  };

  const showEditModal = (record: any) => {
    setThemeToEdit(record);
    setIsModalVisible(true);
  };

  const deleteTheme = (record: any) => {
    setThemeToDelete(record);
    setIsDeleteModal(true);
  };

  const columns = [
    { title: intl.formatMessage({ id: 'categorieList.tableColumn.name' }), dataIndex: "name", key: "name", sorter: true },
    {
      title: intl.formatMessage({ id: 'categorieList.tableColumn.description' }), dataIndex: "description", key: "description", sorter: true,
      render: (desc: string | null) => desc || "—"
    },
    {
      title: intl.formatMessage({ id: 'themesList.filter.dateCreation' }), dataIndex: "createdAt", key: "createdAt", sorter: true,
      render: (createdAt: any) =>
        createdAt?.date ? getFormattedDate(createdAt.date, "DD/MM/YYYY") : "—",
    },
    {
      title: "Actions",
      key: "actions",
      render: (_: any, record: Theme) => {
        if (isMobile) {
          const items = [
            {
              key: "edit",
              label: (
                <div
                  className="d-flex gap-2"
                  role="button"
                  tabIndex={0}
                  onClick={() => showEditModal(record)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      showEditModal(record);
                    }
                  }}
                >
                  <EditOutlined />
                  {intl.formatMessage({ id: 'categorieList.action.edit' })}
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
                  onClick={() => deleteTheme(record?.id)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      deleteTheme(record?.id);
                    }
                  }}
                >
                  <DeleteOutlined />
                  {intl.formatMessage({ id: 'categorieList.action.delete' })}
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
              onClick={() => showEditModal(record)}
            >
              {intl.formatMessage({ id: 'categorieList.action.edit' })}
            </Button>
            <Button
              type="primary"
              danger
              icon={<DeleteOutlined />}
              className="delete-user-button"
              onClick={() => deleteTheme(record?.id)}
            >
              {intl.formatMessage({ id: 'categorieList.action.delete' })}
            </Button>
          </div>
        )
      }
    },
  ];
  const { data: cohort } = useQuery({
    queryKey: ["cohortDetails", cohorteId],
    queryFn: () => getCohortById(Number(cohorteId)),
    enabled: !!cohorteId,
  });
  return (
    <div className="">
      <div className="main-title d-flex justify-content-between mb-2">
        <div>
          <Breadcrumb separator=">">
            <Breadcrumb.Item href="/">
              <HomeOutlined className="fs-6" />
            </Breadcrumb.Item>

            <Breadcrumb.Item>
              <Link href="/dashboard/projects/myCohorts" className="breadcrumb-link">
                {intl.formatMessage({ id: "typesdocument.breadcrumb.cohortes" })}
              </Link>
            </Breadcrumb.Item>

            <Breadcrumb.Item>
              <Link
                href={`/dashboard/projects/myCohorts/${cohorteId}/cohortesDetails`}
                className="breadcrumb-link"
              >
                {cohort?.name}
              </Link>

            </Breadcrumb.Item>
            <Breadcrumb.Item>
              <span className="breadcrumb-current">{intl.formatMessage({ id: 'ThemesList.title' })}</span>
            </Breadcrumb.Item>
          </Breadcrumb>
        </div>
        <Button
          type="primary"
          icon={<PlusOutlined />}
          onClick={showAddModal}
        >
          {intl.formatMessage({ id: 'themesList.button.add' })}

        </Button>
      </div>

      <details
        className="filter-section"
        open={isFilterOpen}
        onToggle={(e) =>
          setIsFilterOpen((e.target as HTMLDetailsElement).open)
        }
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
          <Form
            requiredMark={customizeRequiredMark}
            form={form}
            layout="vertical"
          >
            <div className="row">
              <div className="col-md-6">
                <Form.Item name="name">
                  <Input
                    placeholder={intl.formatMessage({ id: 'AplicationList.filters.Themes' })}

                    onBlur={handleSearch}
                  />
                </Form.Item>
              </div>
              <div className="col-md-6">
                <Form.Item name="description">
                  <Input
                    placeholder="Description"
                    onBlur={handleSearch}
                  />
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
          dataSource={listThemeData?.data || []}
          rowKey="id"
          scroll={{ x: true }}
          className="annuaire-table"
          onChange={handleTableChange}
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listThemeData?.pagination?.totalItems || 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
          rowClassName={(_, index) => (index % 2 === 0 ? "table-row-white" : "table-row-gray")}
          locale={getAntdTableLocale(intl)}
        />
      </div>

      {/* Delete confirmation modal */}
      <DeleteConfirmation
        visible={deleteModal}
        onCancel={() => setIsDeleteModal(false)}
        themeToDelete={themeToDelete}
      />

      <AddThemeModal
        visible={isModalVisible}
        onClose={() => setIsModalVisible(false)}
        themeToEdit={themeToEdit}
        cohorteId={cohorteId}
      />
    </div>
  );
};

export default ThemesList;