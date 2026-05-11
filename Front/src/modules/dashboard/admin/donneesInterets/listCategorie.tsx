"use client";

import { archiveCategorie, getCatList } from "@/services/categorie";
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
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Breadcrumb, Button, Dropdown, Form, Grid, Input, message, Table, TablePaginationConfig } from "antd";
import { FilterValue, SorterResult } from "antd/es/table/interface";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import DeleteConfirmation from "./deleteConfirmation";
import AddCategorieModal from "./addCategorie";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { getCohortById } from "@/services/cohorte";
import { useIntl } from "react-intl";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import { useIsTabletOrLess } from "@/Idev/helpers/commun";
import Link from "next/link";
interface CategorieProps {
  cohorteId?: string;
}
const ListCategorie: React.FC<CategorieProps> = ({
  cohorteId,
}) => {
  const router = useRouter();
  const [form] = Form.useForm();
  const searchParams = useSearchParams();
  const queryClient = useQueryClient();
  const intl = useIntl();

  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const [isModalVisible, setIsModalVisible] = useState(false);
  const [selectedCategorie, setSelectedCategorie] = useState<any | null>(null);

  const [sorter, setSorter] = useState<{ field?: string; order?: "ASC" | "DESC" }>({});
  const [isFilterOpen, setIsFilterOpen] = useState(true);

  const initialPage = parseInt(searchParams.get("nbPage") ?? "1", 10);
  const initialPageSize = parseInt(searchParams.get("itemsPerPage") ?? "10", 10);
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [filters, setFilters] = useState<{
    name?: string;
    description?: string;
  }>({});

  const { data: listCategory, isLoading } = useQuery({
    queryKey: ["listcategory", currentPage, pageSize, filters, sorter],
    queryFn: () => getCatList({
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
    sorterParam: SorterResult<Theme> | SorterResult<Theme>[]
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
    setSelectedCategorie(null);
    setIsModalVisible(true);
  };

  const showEditModal = (record: any) => {
    setSelectedCategorie(record);
    setIsModalVisible(true);
  };

  const [categorieToDelete, setCategorieToDelete] = useState<Categorie | null>(
    null
  );

  const archiveMutation = useMutation({
    mutationFn: (id: number) => archiveCategorie(id),
    onSuccess: (data) => {
      message.success(data?.message || intl.formatMessage({ id: 'categorieList.message.archiveSuccess' }));
      queryClient.invalidateQueries({ queryKey: ["listcategory"] });
    },
    onError: (error:any) => {
      message.error(error?.response?.data?.message || intl.formatMessage({ id: "error.generic" }));
    }
  });

  const handleConfirmDelete = () => {
    if (categorieToDelete?.id) {
      archiveMutation.mutate(categorieToDelete.id);
      setCategorieToDelete(null);
    }
  };

  const columns = [
    { title: intl.formatMessage({ id: 'categorieList.tableColumn.name' }), dataIndex: "name", key: "name", sorter: true },
    {
      title: intl.formatMessage({ id: 'categorieList.tableColumn.description' }),
      dataIndex: "description",
      key: "description",
      sorter: true,
      render: (desc: string | null) => desc || "—"
    },
    {
      title: intl.formatMessage({ id: 'categorieList.tableColumn.actions' }),
      key: "actions",
      render: (_: any, record: Categorie) => {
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
                  onClick={() => setCategorieToDelete(record)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      setCategorieToDelete(record);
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
              onClick={() => setCategorieToDelete(record)}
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
    <>
      <div className="main-title title-long d-flex justify-content-between mb-2">
        <div>          
          <Breadcrumb separator=">">
          <Breadcrumb.Item href="/">
            <HomeOutlined className="fs-6" />
          </Breadcrumb.Item>

          <Breadcrumb.Item>
            <Link href="/dashboard/projects/myCohorts" className="breadcrumb-link">
              {intl.formatMessage({ id: 'categorieList.breadcrumb1' })}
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
            <span className="breadcrumb-current">{intl.formatMessage({ id: 'categorieList.title' })}</span>
          </Breadcrumb.Item>
        </Breadcrumb></div>
        <Button
          type="primary"
          icon={<PlusOutlined />}
          onClick={showAddModal}
        >
          {intl.formatMessage({ id: 'categorieList.button.add' })}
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
          <Form
            form={form}
            layout="vertical"
          >
            <div className="row">
              <div className="col-md-6">
                <Form.Item name="name">
                  <Input
                    placeholder={intl.formatMessage({ id: 'categorieList.filter.name' })}
                    onBlur={handleSearch}
                  />
                </Form.Item>
              </div>
              <div className="col-md-6">
                <Form.Item name="description">
                  <Input
                    placeholder={intl.formatMessage({ id: 'categorieList.filter.description' })}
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
          dataSource={listCategory?.data || []}
          rowKey="id"
          scroll={{ x: true }}
          loading={isLoading}
          onChange={handleTableChange}
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listCategory?.pagination?.totalItems ?? 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
          rowClassName={(_, index) =>
            index % 2 === 0 ? "table-row-white" : "table-row-gray"
          }
          locale={getAntdTableLocale(intl)}
        />
      </div>

      <AddCategorieModal
        visible={isModalVisible}
        onClose={() => { setIsModalVisible(false); }}
        categorieToEdit={selectedCategorie}
        cohorteId={cohorteId}
      />

      <DeleteConfirmation
        visible={!!categorieToDelete}
        onCancel={() => setCategorieToDelete(null)}
        onConfirm={handleConfirmDelete}
      />
    </>
  );
};

export default ListCategorie;
