"use client";
import {
  DeleteOutlined,
  DownOutlined,
  EditOutlined,
  HomeOutlined,
  MoreOutlined,
  PlusOutlined,
  ReloadOutlined,
  SearchOutlined,
  UpOutlined,
} from "@ant-design/icons";
import { Breadcrumb, Button, Dropdown, Form, Grid, Input, Table, TablePaginationConfig } from "antd";
import { useState } from "react";
import AddTypeModal from "./addType";
import DeleteConfirmation from "./deleteConfirmation";
import { getTypeDocumentList } from "@/services/typeDocument";
import { useQuery } from "@tanstack/react-query";
import { useRouter, useSearchParams } from "next/navigation";
import { FilterValue, SorterResult } from "antd/es/table/interface";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { getCohortById } from "@/services/cohorte";
import { useIntl } from "react-intl";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import Link from "next/link";

// Interface for document type
interface TypeDocument {
  cohortId?: string;
  id?: string;
  label?: string;
  description?: string;
}

const ListTypeDocument: React.FC<TypeDocument> = ({
  cohortId,
}) => {
  const router = useRouter();
  const [form] = Form.useForm();
  const searchParams = useSearchParams();
  const intl = useIntl();
  const [isFilterOpen, setIsFilterOpen] = useState(true);
  const [isModalVisible, setIsModalVisible] = useState(false);
  const [typeToDelete, setTypeToDelete] = useState(null);
  const [deleteModal, setDeleteModal] = useState(false);

  const [selectedType, setSelectedType] = useState<TypeDocument | null>(null);

  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const initialPage = parseInt(searchParams.get("nbPage") || "1", 10);
  const initialPageSize = parseInt(searchParams.get("itemsPerPage") || "10", 10);
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [sorter, setSorter] = useState<{ field?: string; order?: "ASC" | "DESC" }>({});
  const [filters, setFilters] = useState<{
    label?: string;
    description?: string;
  }>({});

  const { data: listTypeDocumentData } = useQuery({
    queryKey: ["listtypedocument", currentPage, pageSize, filters, sorter],
    queryFn: () => getTypeDocumentList({
      cohortId: Number(cohortId),
      nbPage: currentPage,
      itemsPerPage: pageSize,
      filters,
      orderBy: sorter.field,
      direction: sorter.order,
    }),
  });

  // Gestion du changement de page
  const handlePageChange = (page: number, size: number) => {
    setCurrentPage(page);
    setPageSize(size);
    const newParams = new URLSearchParams(searchParams.toString());
    newParams.set("nbPage", page.toString());
    newParams.set("itemsPerPage", size.toString());
    router.replace(`?${newParams.toString()}`);
  };

  const handleSearch = () => {
    const values = form.getFieldsValue();
    setFilters({
      label: values.label,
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
    filters: Record<string, FilterValue | null>,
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

  const deleteTypeDocument = (record: any) => {
    setTypeToDelete(record.id);
    setDeleteModal(true);
  };

  const columns = [
    { title: intl.formatMessage({ id: 'categorieList.tableColumn.name' }), dataIndex: "label", key: "label", sorter: true },
    {
      title: intl.formatMessage({ id: 'categorieList.tableColumn.description' }),
      dataIndex: "description",
      key: "description",
      sorter: true,
    },
    {
      title: "Actions",
      key: "actions",
      render: (_: any, record: TypeDocument) => {
        if (isMobile) {
          const items = [
            {
              key: "edit",
              label: (
                <div
                  className="d-flex gap-2"
                  role="button"
                  tabIndex={0}
                  onClick={() => {
                    setSelectedType(record);
                    setIsModalVisible(true);
                  }}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      setSelectedType(record);
                      setIsModalVisible(true);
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
                  onClick={() => deleteTypeDocument(record)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      deleteTypeDocument(record);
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
              onClick={() => {
                setSelectedType(record);
                setIsModalVisible(true);
              }}
            >
              {intl.formatMessage({ id: 'categorieList.action.edit' })}
            </Button>
            <Button
              type="primary"
              danger
              icon={<DeleteOutlined />}
              className="delete-user-button"
              onClick={() => deleteTypeDocument(record)}
            >
              {intl.formatMessage({ id: 'categorieList.action.delete' })}
            </Button>
          </div>
        )
      }
    },
  ];
  const { data: cohort } = useQuery({
    queryKey: ["cohortDetails", cohortId],
    queryFn: () => getCohortById(Number(cohortId)),
    enabled: !!cohortId,
  });
  return (
    <div>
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
                href={`/dashboard/projects/myCohorts/${cohortId}/cohortesDetails`}
                className="breadcrumb-link"
              >
                {cohort?.name}
              </Link>
            </Breadcrumb.Item>
            <Breadcrumb.Item>
              <span className="breadcrumb-current">
                {intl.formatMessage({ id: "typesdocument.breadcrumb.list" })}
              </span>
            </Breadcrumb.Item>
          </Breadcrumb>
        </div>
        <Button
          type="primary"
          icon={<PlusOutlined />}
          onClick={() => {
            setSelectedType(null);
            setIsModalVisible(true);
          }}
        >
          {intl.formatMessage({ id: 'typeDocumentList.addButton.title' })}
        </Button>
      </div>

      <details
        className="filter-section"
        open={isFilterOpen}
        onToggle={(e) => setIsFilterOpen((e.target as HTMLDetailsElement).open)}
      >
        <summary>
          <SearchOutlined className="me-2" />
          {intl.formatMessage({ id: "typesdocument.filters.title" })}
          {isFilterOpen ? (
            <UpOutlined className="ms-auto" />
          ) : (
            <DownOutlined className="ms-auto" />
          )}
        </summary>

        <div className="filter-content">
          <Form requiredMark={customizeRequiredMark} form={form} layout="vertical">
            <div className="row">
              <div className="col-12 col-md-6">
                <Form.Item name="label">
                  <Input
                    className="w-100"
                    placeholder={intl.formatMessage({ id: "typesdocument.filters.name" })}
                    onBlur={handleSearch}
                  />
                </Form.Item>
              </div>
              <div className="col-12 col-md-6">
                <Form.Item name="description">
                  <Input
                    className="w-100"
                    placeholder={intl.formatMessage({ id: "typesdocument.filters.description" })}
                    onBlur={handleSearch}
                  />
                </Form.Item>
              </div>
            </div>

            <div className="d-flex justify-content-end gap-2">
              <Button type="primary" icon={<SearchOutlined />} onClick={handleSearch}>
                {intl.formatMessage({ id: "typesdocument.filters.button.search" })}
              </Button>
              <Button type="primary" icon={<ReloadOutlined />} onClick={handleResetFilters}>
                {intl.formatMessage({ id: "typesdocument.filters.button.reset" })}
              </Button>
            </div>
          </Form>
        </div>
      </details>
      <div className={`table-standard ${isTabletOrLess ? "mobile-view" : ""}`}>
        <Table
          locale={getAntdTableLocale(intl)}
          columns={columns}
          dataSource={listTypeDocumentData?.data || []}
          rowKey="id"
          scroll={{ x: true }}
          onChange={handleTableChange}
          className="annuaire-table"
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listTypeDocumentData?.pagination?.totalItems || 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
          rowClassName={(_, index) =>
            index % 2 === 0 ? "table-row-white" : "table-row-gray"
          }
        />
      </div>

      <DeleteConfirmation
        visible={deleteModal}
        onCancel={() => setDeleteModal(false)}
        documentToDelete={typeToDelete}
      />

      <AddTypeModal
        visible={isModalVisible}
        onClose={() => {
          setIsModalVisible(false);
          setSelectedType(null);
        }}
        typeToEdit={selectedType}
        cohortId={cohortId}
      />
    </div>
  );
};

export default ListTypeDocument;
