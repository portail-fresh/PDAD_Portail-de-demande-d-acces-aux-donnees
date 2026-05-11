"use client";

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
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  Button,
  Dropdown,
  Form,
  Grid,
  Input,
  message,
  Table,
  TablePaginationConfig,
} from "antd";
import { FilterValue, SorterResult } from "antd/es/table/interface";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import DeleteConfirmation from "./deleteConfirmation";
import AddStructureModal from "./addStructure";
import {
  archiveStructure,
  getStructureList,
} from "@/services/affiliatedStructure";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { useIntl } from "react-intl";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";

const ListStructureRattachement = () => {
  const router = useRouter();
  const [form] = Form.useForm();
  const searchParams = useSearchParams();
  const queryClient = useQueryClient();

  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const [isModalVisible, setIsModalVisible] = useState(false);
  const [selectedStructure, setSelectedStructure] = useState<any | null>(null);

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
  const intl = useIntl();
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [filters, setFilters] = useState<{
    designation?: string;
    description?: string;
  }>({});

  const { data: listStructure, isLoading } = useQuery({
    queryKey: ["listStructure", currentPage, pageSize, filters, sorter],
    queryFn: () =>
      getStructureList({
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
      designation: values.designation,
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

  const showAddModal = () => {
    setSelectedStructure(null);
    setIsModalVisible(true);
  };

  const showEditModal = (record: any) => {
    setSelectedStructure(record);
    setIsModalVisible(true);
  };

  const [structureToDelete, setStructureToDelete] = useState<any | null>(null);

  const archiveMutation = useMutation({
    mutationFn: (id: number) => archiveStructure(id),
    onSuccess: (suc) => {
      message.success(suc.message);
      queryClient.invalidateQueries({ queryKey: ["listStructure"] });
    },
    onError: (error: any) => {
      message.error(error.response.data.message);
    },
  });

  const handleConfirmDelete = () => {
    if (structureToDelete?.id) {
      archiveMutation.mutate(structureToDelete.id);
      setStructureToDelete(null);
    }
  };

  const columns = [
    {
      title: intl.formatMessage({ id: 'structureList.tableColumn.name' }),
      dataIndex: "designation",
      key: "designation",
      sorter: true,
    },
    {
      title: intl.formatMessage({ id: 'structureList.tableColumn.description' }),
      dataIndex: "description",
      key: "description",
      sorter: true,
      render: (desc: string | null) => desc || "—",
    },
    {
      title: intl.formatMessage({ id: 'structureList.tableColumn.actions' }),
      key: "actions",
      render: (_: any, record: any) => {
        const designation = record.designation?.toLowerCase?.().trim();
        if (designation === "autre" || designation === "autres" || designation === "other" || designation === "others") {
          return null;
        }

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
                  {intl.formatMessage({ id: 'structureList.action.edit' })}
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
                  onClick={() => setStructureToDelete(record)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      setStructureToDelete(record);
                    }
                  }}
                >
                  <DeleteOutlined />
                  {intl.formatMessage({ id: 'structureList.action.delete' })}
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
              {intl.formatMessage({ id: 'structureList.action.edit' })}
            </Button>
            <Button
              type="primary"
              danger
              icon={<DeleteOutlined />}
              className="delete-user-button"
              onClick={() => setStructureToDelete(record)}
            >
              {intl.formatMessage({ id: 'structureList.action.delete' })}
            </Button>
          </div>
        );
      },
    },

  ];

  return (
    <>
      <div className="main-title title-long d-flex justify-content-between">
        <p className="standard-title">
          {intl.formatMessage({ id: 'structureList.title' })}
          <span className="filet"></span>
        </p>
        <Button type="primary" icon={<PlusOutlined />} onClick={showAddModal}>
          {intl.formatMessage({ id: 'structureList.button.add' })}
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
              <div className="col-md-6">
                <Form.Item name="designation">
                  <Input placeholder={intl.formatMessage({ id: 'structureList.filter.name' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-md-6">
                <Form.Item name="description">
                  <Input placeholder={intl.formatMessage({ id: 'structureList.filter.description' })} onBlur={handleSearch} />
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
          dataSource={listStructure?.data || []}
          rowKey="id"
          scroll={{ x: true }}
          loading={isLoading}
          onChange={handleTableChange}
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listStructure?.total ?? 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
          rowClassName={(_, index) =>
            index % 2 === 0 ? "table-row-white" : "table-row-gray"
          }
          locale={getAntdTableLocale(intl)}
        />
      </div>

      <AddStructureModal
        visible={isModalVisible}
        onClose={() => setIsModalVisible(false)}
        structureToEdit={selectedStructure}
      />

      <DeleteConfirmation
        visible={!!structureToDelete}
        onCancel={() => setStructureToDelete(null)}
        onConfirm={handleConfirmDelete}
      />
    </>
  );
};

export default ListStructureRattachement;
