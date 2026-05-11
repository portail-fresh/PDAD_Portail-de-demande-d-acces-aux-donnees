import { customizeRequiredMark, useIsTabletOrLess } from '@/Idev/helpers/commun';
import { handleAntTableChange } from '@/Idev/helpers/paginationHelper';
import { getAntdTableLocale } from '@/Idev/helpers/tableLocale';
import { validateResearcherAccount } from '@/services/admin';
import { getListResearcher } from '@/services/user';
import { CheckOutlined, CloseOutlined, DownOutlined, EyeOutlined, MoreOutlined, ReloadOutlined, SearchOutlined, UpOutlined } from '@ant-design/icons';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Button, Dropdown, Form, Grid, Input, message, Modal, Switch, Table, TablePaginationConfig, Tooltip, Typography } from 'antd';
import { FilterValue, SorterResult } from 'antd/es/table/interface';
import { useRouter, useSearchParams } from 'next/navigation';
import { useState } from 'react';
import { useIntl } from 'react-intl';
const { Title } = Typography;

const ResearchList = () => {
  const router = useRouter();
  const [isFilterOpen, setIsFilterOpen] = useState(true);
  const [showModalDetail, setShowModalDetail] = useState(false);
  const [showConfirmModal, setshowConfirmModal] = useState(false);
  const [infoUser, setInfoUser] = useState<any>();
  const [form] = Form.useForm();
  const searchParams = useSearchParams();
  const queryClient = useQueryClient();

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
    firstname?: string;
    lastname?: string;
    email?: string;
  }>({});

  const { data: listResearcherData } = useQuery({
    queryKey: ["listresearcher", currentPage, pageSize, filters],
    queryFn: () => getListResearcher({ nbPage: currentPage, itemsPerPage: pageSize, filters }),
  });

  const handleSearch = () => {
    const values = form.getFieldsValue();
    setFilters({
      firstname: values.firstname,
      lastname: values.lastname,
      email: values.email,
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

  const columns = [
    { title: "Nom", dataIndex: "firstname", key: "firstname", sorter: true },
    { title: "Prénom", dataIndex: "lastname", key: "lastname", sorter: true },
    {
      title: "Email",
      dataIndex: "email",
      key: "email",
      sorter: true,
      render: (email: string) => email?.toLowerCase() || "Non renseigné",
    },
    {
      title: "Statut",
      key: "statut",
      render: (_: any, record: UtilisateurProps) => (
        <Tooltip title={record.active ? "Désactiver" : "Activer"}>
          <Switch
            checked={record.active}
            checkedChildren={<CheckOutlined />}
            unCheckedChildren={<CloseOutlined />}
            style={{
              backgroundColor: record.active ? "#52c41a" : "#ff4d4f",
            }}
            onChange={() => {
              setshowConfirmModal(true)
              setInfoUser(record)
            }}
          />
        </Tooltip>
      ),
    },
    {
      title: "Actions",
      key: "actions",
      render: (_: any, record: any) => {
        if (isMobile) {
          const items = [
            {
              key: "delete",
              label: (
                <div
                  className="d-flex gap-2"
                  role="button"
                  tabIndex={0}
                  onClick={() => {
                    setInfoUser(record);
                    setShowModalDetail(true);
                  }}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      setInfoUser(record);
                      setShowModalDetail(true);
                    }
                  }}
                >
                  <EyeOutlined />
                  {intl.formatMessage({ id: "adminList.action.edit" })}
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
          <Tooltip title={"Voir détail"}>
            <Button
              type="text"
              icon={<EyeOutlined />}
              className="action-button blue"
              onClick={() => { setInfoUser(record); setShowModalDetail(true) }}
            />
          </Tooltip>
        );
      }
    }
  ];

  const intl = useIntl();
  const { mutate } = useMutation({
    mutationFn: (id: number) => validateResearcherAccount(id),
    onSuccess: (res) => {
      message.success(res?.message || "Compte chercheur mis à jour");
      queryClient.invalidateQueries({ queryKey: ["listresearcher"] });
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });;
      message.error(errorMessage);
    },
  });

  return (
    <>
      <details
        className="filter-section"
        open={isFilterOpen}
        onToggle={(e) => setIsFilterOpen((e.target as HTMLDetailsElement).open)}
      >
        <summary>
          <SearchOutlined className='fs-6' />
          Filtrer
          {isFilterOpen ? (
            <UpOutlined className='ms-auto' />
          ) : (
            <DownOutlined className='ms-auto' />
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
                <Form.Item name="firstname">
                  <Input placeholder="Nom"
                  />
                </Form.Item>
              </div>
              <div className="col-md-4">
                <Form.Item name="lastname">
                  <Input placeholder="Prénom"
                  />
                </Form.Item>
              </div>
              <div className="col-md-4">
                <Form.Item name="email">
                  <Input placeholder="Email"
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
                Filtrer
              </Button>
              <Button
                type="primary"
                icon={<ReloadOutlined />}
                onClick={handleResetFilters}
              >
                Réinitialiser
              </Button>
            </div>
          </Form>
        </div>
      </details>

      <div className={`table-standard ${isTabletOrLess ? "mobile-view" : ""}`}>
        <Table
          locale={getAntdTableLocale(intl)}
          columns={columns}
          dataSource={listResearcherData?.data || []}
          rowKey="id"
          scroll={{ x: true }}
          rowClassName={(_, index) =>
            index % 2 === 0 ? "table-row-white" : "table-row-gray"
          }
          onChange={handleTableChange}
          pagination={{
            current: currentPage,
            pageSize: pageSize,
            total: listResearcherData?.pagination?.totalItems ?? 0,
            showSizeChanger: true,
            pageSizeOptions: ["10", "20", "50", "100"],
          }}
        />
      </div>

      {/* Modal confirmation */}
      <Modal
        open={showConfirmModal}
        footer={null}
        maskClosable={true}
        closable={true}
        centered
      >
        <Title level={3}>Confirmer l'activation </Title>
        <p>Êtes-vous sûr de vouloir confirmer l’activation du compte ?</p>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button
            type="default"
            size="large"
            onClick={() => setshowConfirmModal(false)}
          >
            Annuler
          </Button>
          <Button
            type="primary"
            size="large"
            onClick={() => {
              mutate(infoUser?.id);
              setshowConfirmModal(false);
            }}
          >
            Confirmer
          </Button>
        </div>
      </Modal>

      {/* modal detail user */}
      <Modal
        maskClosable={true}
        closable={true}
        open={showModalDetail}
        footer={null}
        centered
      >
        <Title level={3}>Détail chercheur </Title>
        {infoUser && (
          <div>
            <p><b>Crée le :</b> {infoUser?.createdAtDate}</p>
            <p><b>Prénom :</b> {infoUser?.firstname}</p>
            <p><b>Nom :</b> {infoUser?.lastname}</p>
            <p><b>Email :</b> {infoUser?.email}</p>
            <p><b>Fonction :</b> {infoUser?.position}</p>
            <p><b>Téléphone :</b> {infoUser?.phoneNumber}</p>
            <p><b>Adresse :</b> {infoUser?.address}</p>
            <p><b>Téléphone :</b> {infoUser?.phoneNumber}</p>
            <p><b>Institution :</b> {infoUser?.institution}</p>
            <p><b>Laboratoire :</b> {infoUser?.laboratory}</p>
            <p><b>N orchid:</b> {infoUser?.orcidNumber}</p>
          </div>
        )}
        <div className="d-flex justify-content-end mt-3">
          <Button
            type="primary"
            size="large"
            onClick={() => {
              setShowModalDetail(false);
            }}
          >
            Fermer
          </Button>
        </div>
      </Modal>
    </>
  )
}

export default ResearchList;
