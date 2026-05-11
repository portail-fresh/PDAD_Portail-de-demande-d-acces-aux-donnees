import { getComiteList } from "@/services/commitee";
import { getOperatorList } from "@/services/user";
import { DeleteOutlined, DownOutlined, EditOutlined, HomeOutlined, MoreOutlined, PlusOutlined, ReloadOutlined, SearchOutlined, UpOutlined } from "@ant-design/icons";
import { useQuery } from "@tanstack/react-query";
import { Breadcrumb, Button, Dropdown, Form, Grid, Input, Select, Table, TablePaginationConfig } from "antd";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import AddGroupModal from "./addCommitteeModal";
import AssignOperator from "./assignOperator";
import DeleteConfirmation from "./DeleteConfirmation";
import { FilterValue, SorterResult } from "antd/es/table/interface";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { getCohortById } from "@/services/cohorte";
import { useIntl } from "react-intl";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import Link from "next/link";
const { Option } = Select;
interface ComiteModalProps {

  cohortId?: string;
}
const CommitteeList: React.FC<ComiteModalProps> = ({
  cohortId,
}) => {
  const router = useRouter();
  const [form] = Form.useForm();
  const searchParams = useSearchParams();

  const [comiteToEdit, setComiteToEdit] = useState<any | null>(null);
  const [comiteToDelete, setComiteToDelete] = useState<any | null>(null);
  const [comiteToAssign, setComiteToAssign] = useState<any | null>(null);
  const [deleteModal, setIsDeleteModal] = useState(false);
  const [assignModal, setIsAssignModal] = useState(false);
  const [modalAdd, setIsModalAdd] = useState(false);
  const [isFilterOpen, setIsFilterOpen] = useState(true);
  const intl = useIntl();

  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const initialPage = parseInt(searchParams.get("nbPage") || "1", 10);
  const initialPageSize = parseInt(searchParams.get("itemsPerPage") || "10", 10);
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [sorter, setSorter] = useState<{
    field?: string;
    order?: "ASC" | "DESC";
  }>({});
  const [filters, setFilters] = useState<{
    name?: string;
    description?: string;
    userIds?: number[]
  }>({});

  const { data: listcomitelist } = useQuery({
    queryKey: ["listcomitelist", currentPage, pageSize, filters],
    queryFn: () => getComiteList({
      cohortId: cohortId ? Number(cohortId) : undefined,
      nbPage: currentPage,
      itemsPerPage: pageSize,
      filters,
      orderBy: sorter.field,
      direction: sorter.order,
    }),
  });

  const { data: listoperator } = useQuery({
    queryKey: ["listoperator", cohortId],
    queryFn: () => getOperatorList({ cohortId: cohortId ? Number(cohortId) : undefined, compact: true }),
  });

  const handleSearch = () => {
    const values = form.getFieldsValue();
    setFilters({
      name: values.name,
      description: values.description,
      userIds: values.userIds
    });
    setCurrentPage(1);
  };

  const handleResetFilters = () => {
    form.resetFields();
    setFilters({});
    setCurrentPage(1);
  };

  const showAddModal = () => {
    setComiteToEdit(null);
    setIsModalAdd(true);
  };

  const showEditModal = (record: any) => {
    setComiteToEdit(record);
    setIsModalAdd(true);
  };

  const showAssignModal = (record: any) => {
    setComiteToAssign(record);
    setIsAssignModal(true);
  };

  const deleteComite = (record: any) => {
    setComiteToDelete(record);
    setIsDeleteModal(true);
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

  // Define the table columns
  const columns = [
    { title: intl.formatMessage({ id: 'committeeList.tableColumn.name' }), dataIndex: "name", key: "name", sorter: true },
    {
      title: intl.formatMessage({ id: 'committeeList.tableColumn.description' }),
      dataIndex: "description",
      key: "description",
      sorter: true,
    },
    {
      title: intl.formatMessage({ id: 'committeeList.tableColumn.intervenants' }),
      dataIndex: "users",
      key: "users",
      render: (users: any[], record: Comite) => (
        <div className="d-inline-flex align-items-center gap-2">
          {users.length > 0
            ? users
              .map((m) => {
                const first = m.firstname ? m.firstname.trim() : "";
                const last = m.lastname ? m.lastname.trim() : "";
                return `${first} ${last}`.trim();
              })
              .join(", ")
            : "Aucun"}
          <Button
            icon={<PlusOutlined />}
            className="plus-outlined"
            onClick={() => showAssignModal(record)}
          />

        </div>
      ),
    },
    {
      title: "Actions",
      key: "actions",
      render: (_: any, record: Comite) => {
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
                  {intl.formatMessage({ id: 'tableColumn.action.edit' })}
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
                  onClick={() => deleteComite(record?.id)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      deleteComite(record?.id);
                    }
                  }}
                >
                  <DeleteOutlined />
                  {intl.formatMessage({ id: 'tableColumn.action.delete' })}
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
          <div className="d-flex justify-content-center gap-3">
            {/* Edit Button */}
            <Button
              icon={<EditOutlined />}
              className="edit-group-button"
              onClick={() => showEditModal(record)}
            >
              {intl.formatMessage({ id: 'tableColumn.action.edit' })}
            </Button>

            {/* Delete Button */}
            <Button
              type="primary"
              danger
              icon={<DeleteOutlined />}
              className="delete-group-button"
              onClick={() => deleteComite(record?.id)}
            >
              {intl.formatMessage({ id: 'tableColumn.action.delete' })}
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
    <div className="">
      <div className="main-title d-flex justify-content-between mb-2">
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
                href={`/dashboard/projects/myCohorts/${cohortId}/cohortesDetails`}
                className="breadcrumb-link"
              >
                {cohort?.name}
              </Link>

            </Breadcrumb.Item>

            <Breadcrumb.Item>
              <span className="breadcrumb-current">{intl.formatMessage({ id: 'committeeList.title' })}</span>
            </Breadcrumb.Item>
          </Breadcrumb>
        </div>

        <Button
          type="primary"
          icon={<PlusOutlined />}
          className="standard-button"
          onClick={showAddModal}
        >
          {intl.formatMessage({ id: 'committeeList.button.add' })}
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
            requiredMark={customizeRequiredMark}
            form={form}
            layout="vertical"
          >
            <div className="row">
              <div className="col-md-4">
                <Form.Item name="name">
                  <Input
                    placeholder={intl.formatMessage({ id: 'committeeList.filter.name' })}
                    onBlur={handleSearch}
                  />
                </Form.Item>
              </div>
              <div className="col-md-4">
                <Form.Item name="description">
                  <Input
                    placeholder={intl.formatMessage({ id: 'committeeList.filter.description' })}
                    onBlur={handleSearch}
                  />
                </Form.Item>
              </div>
              <div className="col-md-4">
                <Form.Item name="userIds">
                  <Select
                    mode="multiple"
                    placeholder={intl.formatMessage({ id: 'committeeList.filter.intervenants' })}
                    className="w-100"
                    loading={!listoperator}
                    onChange={handleSearch}
                    allowClear
                    optionFilterProp="children"
                  >
                    {listoperator?.map((admin: any) => (
                      <Option key={admin.id} value={admin.id}>
                        {admin.firstname} {admin.lastname}
                      </Option>
                    ))}
                  </Select>
                </Form.Item>
              </div>
            </div>
            <div className="d-flex justify-content-end gap-2">
              <Button
                type="primary"
                className="standard-button"
                icon={<SearchOutlined />}
                onClick={handleSearch}
              >
                {intl.formatMessage({ id: 'filters.submit' })}
              </Button>
              <Button
                type="primary"
                icon={<ReloadOutlined />}
                className="standard-button"
                onClick={handleResetFilters}
              >
                {intl.formatMessage({ id: 'filters.reset' })}
              </Button>
            </div>
          </Form>
        </div>
      </details>

      {/* Table displaying the list of groups */}
      <div className={`table-standard ${isTabletOrLess ? "mobile-view" : ""}`}>
        <Table
          columns={columns}
          dataSource={listcomitelist?.data || []}
          onChange={handleTableChange}
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listcomitelist?.pagination?.totalItems || 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
          rowKey="id"
          scroll={{ x: true }}
          className="annuaire-table"
          rowClassName={(_, index) =>
            index % 2 === 0 ? "table-row-white" : "table-row-gray"
          }
          locale={getAntdTableLocale(intl)}
        />
      </div>

      {/* Modal for adding or editing a group */}
      <AddGroupModal
        visible={modalAdd}
        onClose={() => setIsModalAdd(false)}
        groupToEdit={comiteToEdit}
        cohortId={cohortId}
      />

      <DeleteConfirmation
        visible={deleteModal}
        onCancel={() => setIsDeleteModal(false)}
        comiteToDelete={comiteToDelete}
      />

      <AssignOperator
        visible={assignModal}
        onCancel={() => setIsAssignModal(false)}
        comiteToAssign={comiteToAssign}
        listoperator={listoperator}
      />

    </div>
  );
};
export default CommitteeList;
