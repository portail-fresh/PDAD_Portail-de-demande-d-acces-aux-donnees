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
import {
  Breadcrumb,
  Button,
  Dropdown,
  Form,
  Grid,
  Input,
  Select,
  Table,
  TablePaginationConfig,
} from "antd";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";

import { getComiteList } from "@/services/commitee";
import { getAffiliatedStructures, getOperatorList } from "@/services/user";
import { useQuery } from "@tanstack/react-query";
import AddOperatorModal from "./addOperatorModal";
import DeleteConfirmation from "./deleteConfirmation";
import AssignToComite from "./assignToComite";
import {  SorterResult } from "antd/es/table/interface";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { getCohortById } from "@/services/cohorte";
import { useIntl } from "react-intl";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import Link from "next/link";

const { Option } = Select;
interface OperatorProps {
  cohortId?: string;
}
const OperatorList: React.FC<OperatorProps> = ({
  cohortId,
}) => {
  const router = useRouter();
  const [form] = Form.useForm();
  const [modalAdd, setModalAdd] = useState(false);
  const [operatorToEdit, setOperatorToEdit] = useState<any | null>(null);
  const [operatorToDelete, setOperatorToDelete] = useState<any | null>(null);
  const [deleteModal, setDeleteModal] = useState(false);
  const [assignModal, setAssignModal] = useState(false);
  const [operatorToAssign, setOperatorToAssign] = useState<any | null>(null);
  const [sorter, setSorter] = useState<{
    field?: string;
    order?: "ASC" | "DESC";
  }>({});

  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const [isFilterOpen, setIsFilterOpen] = useState(true);
  const searchParams = useSearchParams();
  const initialPage = parseInt(searchParams.get("nbPage") || "1", 10);
  const initialPageSize = parseInt(
    searchParams.get("itemsPerPage") || "10",
    10
  );
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [filters, setFilters] = useState<{
    firstname?: string;
    lastname?: string;
    email?: string;
    committeesIds?: number[];
    affiliatedStructuresIds?: number[];
  }>({});
  const { data: listoperator, isLoading } = useQuery({
    queryKey: ["listoperator", currentPage, cohortId, pageSize, filters, sorter],
    queryFn: () =>
      getOperatorList({
        cohortId: cohortId ? Number(cohortId) : undefined,
        nbPage: currentPage,
        itemsPerPage: pageSize,
        filters,
        orderBy: sorter.field,
        direction: sorter.order,
      }),
  });

  const intl = useIntl();

  const { data: listaffiliated } = useQuery({
    queryKey: ["listaffiliated"],
    queryFn: () => getAffiliatedStructures(),
  });

  const { data: listcomitelist } = useQuery({
    queryKey: ["listcomitelist", cohortId],
    queryFn: () => getComiteList({
      cohortId: cohortId ? Number(cohortId) : undefined,
      compact: true
    }),
  });

  const handleSearch = () => {
    const values = form.getFieldsValue();
    setFilters({
      firstname: values.firstname,
      lastname: values.lastname,
      email: values.email,
      committeesIds: values.committeesIds,
      affiliatedStructuresIds: values.affiliatedStructuresIds,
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
    setOperatorToEdit(null);
    setModalAdd(true);
  };

  const showEditModal = (record: any) => {
    setOperatorToEdit(record);
    setModalAdd(true);
  };

  const deleteOperator = (record: any) => {
    setOperatorToDelete(record);
    setDeleteModal(true);
  };

  const showAssignModal = (record: any) => {
    setOperatorToAssign(record);
    setAssignModal(true);
  };

  // Define table columns
  const columns = [
    { title: intl.formatMessage({ id: 'adminList.filter.name' }), dataIndex: "lastname", key: "lastname", sorter: true },
    { title: intl.formatMessage({ id: 'adminList.filter.firstName' }), dataIndex: "firstname", key: "firstname", sorter: true },
    {
      title: intl.formatMessage({ id: 'adminList.filter.email' }),
      dataIndex: "email",
      key: "email",
      sorter: true,
      render: (email: string | undefined) => email?.toLowerCase() || "-",
    },
    {
      title: intl.formatMessage({ id: 'updateProfile.label.structure' }),
      dataIndex: "affiliatedStructures",
      key: "affiliatedStructures",
      render: (affiliatedStructures: any) => (
        <>
          {affiliatedStructures && affiliatedStructures.length > 0
            ? Array.from(
              new Set(
                affiliatedStructures.map((stru: any) =>
                  typeof stru === "string" ? stru : stru.name
                )
              )
            ).join(", ")
            : "-"}
        </>
      ),
    },
    {
      title: intl.formatMessage({ id: 'OperatorList.comité' }),
      dataIndex: "committees",
      key: "committees",
      render: (committees: any, record: UtilisateurProps) => (
        <div className="d-inline-flex align-items-center gap-2">
          <span>
            {committees && committees.length > 0
              ? Array.from(
                new Set(
                  committees.map((comite: any) =>
                    typeof comite === "string" ? comite : comite.name
                  )
                )
              ).join(", ")
              : "-"}
          </span>
          <Button
            icon={<PlusOutlined />}
            className="plus-outlined"
            onClick={() => showAssignModal(record)}
          />
        </div>
      ),
    },
    {
      title: intl.formatMessage({ id: 'adminList.tableColumn.actions' }),
      key: "actions",
      render: (_: any, record: UtilisateurProps) => {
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
                  onClick={() => deleteOperator(record?.userProfileId)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      deleteOperator(record?.userProfileId);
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
            {/* Edit button */}
            <Button
              icon={<EditOutlined />}
              className="edit-user-button"
              onClick={() => showEditModal(record)}
            >
              {intl.formatMessage({ id: 'adminList.action.edit' })}

            </Button>
            {/* Delete button */}
            <Button
              type="primary"
              danger
              icon={<DeleteOutlined />}
              className="delete-user-button"
              onClick={() => deleteOperator(record?.userProfileId)}
            >
              {intl.formatMessage({ id: 'adminList.action.delete' })}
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
    <>
      <div className="main-title d-flex justify-content-between mb-2">
        <div>          <Breadcrumb separator=">">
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
            <span className="breadcrumb-current">{intl.formatMessage({ id: 'OperatorList.title' })}</span>
          </Breadcrumb.Item>
        </Breadcrumb></div>
        <Button type="primary" icon={<PlusOutlined />} onClick={showAddModal}>
          {intl.formatMessage({ id: 'OperatorList.button.add' })}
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
              <div className="col-12 col-md-4">
                <Form.Item name="lastname">
                  <Input placeholder={intl.formatMessage({ id: 'adminList.filter.name' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-4">
                <Form.Item name="firstname">
                  <Input placeholder={intl.formatMessage({ id: 'adminList.filter.firstName' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-4">
                <Form.Item name="email">
                  <Input placeholder={intl.formatMessage({ id: 'adminList.filter.email' })} onBlur={handleSearch} />
                </Form.Item>
              </div>
              <div className="col-12 col-md-6">
                <Form.Item name="affiliatedStructuresIds">
                  <Select
                    mode="multiple"
                    placeholder={intl.formatMessage({ id: 'updateProfile.label.structure' })}
                    loading={!listaffiliated}
                    onChange={handleSearch}
                    allowClear
                    optionFilterProp="children"
                  >
                    {listaffiliated?.data?.map((affiliated: any) => (
                      <Option key={affiliated.id} value={affiliated.id}>
                        {affiliated.designation}
                      </Option>
                    ))}
                  </Select>
                </Form.Item>
              </div>
              <div className="col-12 col-md-6">
                <Form.Item name="committeesIds">
                  <Select
                    mode="multiple"
                    placeholder={intl.formatMessage({ id: 'OperatorList.comité' })}
                    loading={!listcomitelist}
                    onChange={handleSearch}
                    allowClear
                    optionFilterProp="children"
                  >
                    {listcomitelist?.map((comite: any) => (
                      <Option key={comite.id} value={comite.id}>
                        {comite.name}
                      </Option>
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
          locale={getAntdTableLocale(intl)}
          columns={columns}
          dataSource={listoperator?.data || []}
          rowKey="id"
          scroll={{ x: true }}
          loading={isLoading}
          onChange={handleTableChange}
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listoperator?.pagination?.totalItems || 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
          rowClassName={(_, index) =>
            index % 2 === 0 ? "table-row-white" : "table-row-gray"
          }
        />
      </div>

      {/* Modal for adding or editing a user */}
      <AddOperatorModal
        visible={modalAdd}
        onClose={() => setModalAdd(false)}
        operatorToEdit={operatorToEdit}
        cohortId={cohortId}
      />

      {/* Delete confirmation modal */}
      <DeleteConfirmation
        visible={deleteModal}
        onCancel={() => setDeleteModal(false)}
        operatorToDelete={operatorToDelete}
      />

      <AssignToComite
        visible={assignModal}
        onCancel={() => setAssignModal(false)}
        operatorToAssign={operatorToAssign}
        listcomite={listcomitelist}
      />
    </>
  );
};
export default OperatorList;
