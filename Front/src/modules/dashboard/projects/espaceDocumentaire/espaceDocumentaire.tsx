"use client";
import { useAuth } from "@/contexts/AuthContext";
import DocumentViewer from "@/Idev/components/viewer/DocumentViewer";
import { ALLOWED_EXTENSIONS, MAX_FILE_SIZE_MB } from "@/Idev/constants/AppConst";
import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { getFormattedDate } from "@/Idev/helpers/DateHelper";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import { addDocument, deleteDocument, downloadAllDocument, getDocumentList } from "@/services/document";
import { downloadDocument, viewDocument } from "@/services/download";
import { getTypeDocumentList } from "@/services/typeDocument";
import {
  DeleteOutlined,
  DownloadOutlined,
  EyeOutlined,
  HomeOutlined,
  MoreOutlined,
  PlusOutlined,
  ReloadOutlined,
  SearchOutlined,
  UpOutlined,
} from "@ant-design/icons";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Breadcrumb, Button, Card, DatePicker, Dropdown, Form, Grid, Input, message, Modal, Select, Table, TablePaginationConfig, Tabs, Tag, Tooltip, Typography, Upload, UploadProps } from "antd";
import TextArea from "antd/es/input/TextArea";
import { FilterValue, SorterResult } from "antd/es/table/interface";
import type { UploadFile } from "antd/es/upload/interface";
import Link from "next/link";
import { useParams, usePathname, useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";
import { useIntl } from "react-intl";
const { TabPane } = Tabs;
const { Title } = Typography;

interface EspaceDocProps {
  cohorteId?: string;
}
const EspaceDocumentaire: React.FC<EspaceDocProps> = ({
  cohorteId,
}) => {
  const router = useRouter();
  const { user, role } = useAuth();
  const [form] = Form.useForm();
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const queryClient = useQueryClient();

  const [activeTab, setActiveTab] = useState("1");
  const [isDeleteModalOpen, setIsDeleteModalOpen] = useState(false);
  const [selectedDoc, setSelectedDoc] = useState<any | null>(null);
  const [tempFiles, setTempFiles] = useState<any[]>([]);
  const [pathFile, setPathFile] = useState<any>("");
  const [isUploadModalOpen, setIsUploadModalOpen] = useState(false);
  const [selectedTypes, setSelectedTypes] = useState<string[]>([]);


  const [fileList, setFileList] = useState<UploadFile[]>([]);
  const [selectedType, setSelectedType] = useState<string | undefined>();
  const [description, setDescription] = useState('');
  const intl = useIntl();

  const [isDownloadAllModalOpen, setIsDownloadAllModalOpen] = useState(false);
  const [filters, setFilters] = useState({
    filename: "",
    documentTypes: [],
    createdAt: "",
    description: "",
  });

  const initialPage = parseInt(searchParams.get("nbPage") || "1", 10);
  const initialPageSize = parseInt(searchParams.get("itemsPerPage") || "10", 10);
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [sorter, setSorter] = useState<{ field?: string; order?: "ASC" | "DESC" }>({});
  const [mimeType, setMimeType] = useState<string | null>(null);
  const [viewerLoading, setViewerLoading] = useState(false);



  const isAdmin = role?.includes("ROLE_ADMIN");
  const isSuperAdmin = role?.includes("ROLE_SUPERADMIN");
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

  const props: UploadProps = {
    name: "file",
    multiple: false,
    fileList,
    beforeUpload: (file) => {
      if (!selectedType) {
        message.warning(intl.formatMessage({ id: "documentType.select.warning" }));
        return Upload.LIST_IGNORE;
      }

      const extension = file.name.split(".").pop()?.toLowerCase();

      if (!extension || !ALLOWED_EXTENSIONS.includes(extension)) {
        message.error(
          intl.formatMessage({ id: "documentspace.uploadfile.drag.hint" })
        );
        return Upload.LIST_IGNORE;
      }
      // Vérifier la taille (10 Mo max)
      const isLt10M = file.size / 1024 / 1024 < MAX_FILE_SIZE_MB;
      if (!isLt10M) {
        message.error(
          intl.formatMessage({ id: "file.size.error" }) + ` ${MAX_FILE_SIZE_MB} Mo.`
        );
        return Upload.LIST_IGNORE;
      }
      return true;
    },

    onChange: ({ fileList: newFileList }) => {
      // Keep only the latest file
      setFileList(newFileList.slice(-1));
    },
    customRequest: ({ file, onSuccess }) => {
      setTimeout(() => {
        setTempFiles([file as File]);
        message.success(intl.formatMessage({ id: "file.readyToSave" }));
        onSuccess?.("ok");
      }, 500);
    },
  };

  const params = useParams();
  const { slug } = params;

  const showBreadcrumb = pathname?.includes("/cohortes/") &&
    pathname?.includes("/cohortesDetails/administrator/documentarySpace");

  const isCohortPath = pathname.includes("/cohortes/") || pathname.includes("/myCohorts/");
  const hasTabParam = searchParams.has('tab');
  const isDashboardProjectsPath = pathname.includes("/dashboard/projects/") && !hasTabParam;
  const cohortId = isCohortPath ? Number(params.id) : undefined;
  const applicationId = !isCohortPath ? Number(slug) : undefined;
  const [previewOpen, setPreviewOpen] = useState(false);

  const { data: listDocumentData } = useQuery({
    queryKey: ["listdocument", currentPage, pageSize, filters, sorter, slug, user?.id, activeTab],
    queryFn: () =>
      getDocumentList({
        nbPage: currentPage,
        itemsPerPage: pageSize,
        filters,
        orderBy: sorter.field,
        direction: sorter.order,
        cohortId: activeTab === "1" && isCohortPath ? cohortId : undefined,
        applicationId: activeTab === "2"
          ? Number(slug)
          : (!isCohortPath && activeTab === "1" ? applicationId : undefined),
        activeTab,
      }),
  });

  const { mutate: uploadDocument, isPending: isUploading } = useMutation({
    mutationFn: addDocument,
    onSuccess: (response) => {
      message.success(response?.message);
      queryClient.invalidateQueries({ queryKey: ["listdocument"] });
      setTempFiles([]);
      setFileList([]);
      setDescription('');
      setIsUploadModalOpen(false);
    },
    onError: (err: any) => {
      message.error(err?.response?.data.message);
    }
  });

  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const renderCards = (activeTab: string, userRole: any | null) => {
    const columns = [
      {
        title: intl.formatMessage({ id: 'documentSpace.table.header.name' }),
        dataIndex: "originFileName",
        key: "title",
        sorter: true,
      },
      {
        title: intl.formatMessage({ id: 'documentSpace.table.header.type' }),
        dataIndex: "documentTypes",
        key: "type",
        sorter: true,
        render: (documentTypes: { name: string }[]) => (
          <>
            {documentTypes?.map((doc, index) => (
              <Tag key={index} color="blue">
                {doc.name}
              </Tag>
            ))}
          </>
        ),
      },
      {
        title: intl.formatMessage({ id: 'documentSpace.table.header.date' }),
        dataIndex: "createdAt",
        key: "date",
        sorter: true,
        render: (date: string) => (
          <span>{getFormattedDate(date)}</span>
        )
      },
      {
        title: intl.formatMessage({ id: 'documentSpace.table.header.description' }),
        dataIndex: "description",
        key: "description",
        sorter: true,
      },
      {
        title: intl.formatMessage({ id: 'documentSpace.table.header.actions' }),
        key: "actions",
        render: (_: any, doc: any) => {
          const canDelete = !role?.includes("ROLE_SUPERADMIN") && ((activeTab === "1" && listDocumentData?.isAdmin === true) || (activeTab === "2" && listDocumentData?.isOwner === true && doc.isMine));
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
                      setPreviewOpen(true);
                      setViewerLoading(true);
                      setPathFile(null);
                      setMimeType(null);
                      viewDocs(doc.filePath);
                    }}
                    onKeyDown={(e) => {
                      if (e.key === "Enter" || e.key === " ") {
                        setPreviewOpen(true);
                        setViewerLoading(true);
                        setPathFile(null);
                        setMimeType(null);
                        viewDocs(doc.filePath);
                      }
                    }}
                  >
                    <EyeOutlined />
                    {intl.formatMessage({ id: "docList.btn.view" })}
                  </div>

                ),
              },
              {
                key: "DownloadOutlined",
                label: (
                  <div
                    className="d-flex gap-2"
                    role="button"
                    tabIndex={0}
                    onClick={() => downloadDocument(doc)}
                    onKeyDown={(e) => {
                      if (e.key === "Enter" || e.key === " ") {
                        downloadDocument(doc);
                      }
                    }}
                  >
                    <DownloadOutlined />
                    {intl.formatMessage({ id: 'cohortList.downloaddoc.button.upload' })}
                  </div>
                ),
              },
              ...(canDelete
                ? [
                  {
                    key: "delete",
                    label: (
                      <div
                        className="d-flex gap-2 align-items-center text-danger"
                        role="button"
                        tabIndex={0}
                        onClick={() => deleteDocumentAction(doc)}
                        onKeyDown={(e) => {
                          if (e.key === "Enter" || e.key === " ") {
                            deleteDocumentAction(doc);
                          }
                        }}
                      >
                        <DeleteOutlined />
                        {intl.formatMessage({ id: 'categorieList.action.delete' })}
                      </div>
                    ),
                  },
                ]
                : []),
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
            <div className="d-flex gap-2 align-items-center">
              <Tooltip title={intl.formatMessage({ id: 'cohortList.downloaddoc.button.upload' })}>
                <Button
                  type="primary"
                  icon={<DownloadOutlined />}
                  onClick={() => {
                    downloadDocument(doc)
                  }}
                >
                  {intl.formatMessage({ id: 'cohortList.downloaddoc.button.upload' })}
                </Button>


              </Tooltip>

              <Button
                icon={<EyeOutlined />}
                onClick={() => {
                  setPreviewOpen(true);
                  setViewerLoading(true);
                  setPathFile(null);
                  setMimeType(null);
                  viewDocs(doc.filePath);
                }}
              >
                {intl.formatMessage({ id: 'docList.btn.view' })}
              </Button>


              {/* CORRECTED: admin can delete in tab 1, not in tab 2 */}
              {canDelete && (
                <Tooltip title={intl.formatMessage({ id: 'categorieList.action.delete' })}>
                  <Button
                    type="primary"
                    danger
                    icon={<DeleteOutlined />}
                    onClick={() => deleteDocumentAction(doc)}
                  > {intl.formatMessage({ id: 'categorieList.action.delete' })}</Button>
                </Tooltip>
              )}
            </div>
          )
        }
      },
    ];

    const handleReset = () => {
      form.resetFields();
      setSelectedTypes([]);
      setFilters({
        filename: "",
        documentTypes: [],
        createdAt: "",
        description: "",
      });
      setCurrentPage(1);
    };

    const handleFinish = (values: any) => {
      const formattedValues = {
        ...values,
        documentTypes: selectedTypes,
        createdAt: values.createdAt?.format("YYYY-MM-DD") || "",
      };
      setFilters(formattedValues)
      setCurrentPage(1)
    };
    const documentsexist = listDocumentData?.data?.length>0;
    const showdownloadallbutton = documentsexist && (activeTab === "1" || activeTab === "2");
    return (
      <>
        <div
          className="d-flex justify-content-end mb-3"
        >
          <div className="d-flex flex-column flex-md-row gap-3" >
            {((activeTab === "1" && listDocumentData?.isAdmin) || (activeTab === "2" && listDocumentData?.isOwner)) && (
              <Button
                type="primary"
                className="fit-end-self"
                icon={<PlusOutlined />}
                onClick={() => {
                  setSelectedType(undefined);
                  setTempFiles([]);
                  setFileList([]);
                  setIsUploadModalOpen(true);
                }}
              >
                {intl.formatMessage({ id: 'documentSpace.button.add' })}
              </Button>
            )
            }
            {showdownloadallbutton && (
              <Button
                type="primary"
                icon={<DownloadOutlined />}
                onClick={() => setIsDownloadAllModalOpen(true)}
              >
                {intl.formatMessage({ id: 'documentSpace.button.downloadAll' })}
              </Button>
            )
            }
          </div>
        </div>


        {/* Filtrer */}
        <details className="filter-section" open={true}>
          <summary>
            <SearchOutlined className="me-2" />
            {intl.formatMessage({ id: 'documentSpace.filter.title' })}
            <UpOutlined className="ms-auto" />
          </summary>
          <div className="filter-content">
            <Form
              requiredMark={customizeRequiredMark}
              form={form}
              layout="inline"
              onFinish={handleFinish}
            >
              <div className="row row-gap-2 mb-4 w-100">
                <div className="col-12 col-md-6 col-xxl-3 mb-2">
                  <Form.Item className="m-0" name="filename">
                    <Input className="w-100" placeholder={intl.formatMessage({ id: 'documentSpace.filter.name' })} onBlur={() => form.submit()} />
                  </Form.Item>
                </div>
                <div className="col-12 col-md-6 col-xxl-3">
                  <Form.Item className="m-0" name="documentTypes">
                    <Select
                      mode="multiple"
                      placeholder={intl.formatMessage({ id: 'documentSpace.filter.type' })}
                      value={selectedTypes}
                      onChange={(values) => {
                        form.submit()
                        setSelectedTypes(values)
                      }}
                      optionFilterProp="children"
                    >
                      {listTypeDocumentDataall?.map((document: any) => (
                        <Select.Option key={document.id} value={document.id}>
                          {document.label}
                        </Select.Option>
                      ))}
                    </Select>
                  </Form.Item>
                </div>
                <div className="col-12 col-md-6 col-xxl-3">
                  <Form.Item className="m-0" name="createdAt">
                    <DatePicker className="w-100" placeholder={intl.formatMessage({ id: 'documentSpace.filter.date' })} format="DD/MM/YYYY" onChange={() => form.submit()} />
                  </Form.Item>
                </div>
                <div className="col-12 col-md-6 col-xxl-3">
                  <Form.Item className="m-0" name="description">
                    <Input className="w-100" placeholder={intl.formatMessage({ id: 'documentSpace.filter.description' })} onBlur={() => form.submit()} />
                  </Form.Item>
                </div>
              </div>

              <div className="d-flex justify-content-end gap-2 w-100">
                <Form.Item>
                  <Button type="primary" htmlType="submit" icon={<SearchOutlined />}>
                    {intl.formatMessage({ id: 'documentSpace.filter.title' })}
                  </Button>
                </Form.Item>

                <Form.Item>
                  <Button type="primary" onClick={handleReset} icon={<ReloadOutlined />}>
                    {intl.formatMessage({ id: 'filters.reset' })}
                  </Button>
                </Form.Item>
              </div>
            </Form>
          </div>
        </details>

        <div className={`table-standard ${isTabletOrLess ? "mobile-view" : ""}`}>
          <Table
            columns={columns}
            dataSource={listDocumentData?.data || []}
            rowKey="id"
            scroll={{ x: true }}
            onChange={handleTableChange}
            pagination={{
              current: currentPage,
              pageSize: pageSize,
              total: listDocumentData?.pagination?.totalItems || 0,
              showSizeChanger: true,
              pageSizeOptions: ["10", "20", "50", "100"],
            }}
            rowClassName={(_, index) =>
              index % 2 === 0 ? "table-row-white" : "table-row-gray"
            }
            locale={getAntdTableLocale(intl)}
          />
        </div>
      </>
    );
  };

  const { data: listTypeDocumentDataall } = useQuery({
    queryKey: ["listtypedocumentall", cohortId, listDocumentData],
    queryFn: () => {
      return getTypeDocumentList({
        cohortId: listDocumentData?.cohortId,
        compact: true,
        allDocumentTypes: true,
      });
    }
  });

    const { data: listTypeDocumentData } = useQuery({
    queryKey: ["listtypedocument", cohortId, listDocumentData],
    queryFn: () => {
      return getTypeDocumentList({
        cohortId: listDocumentData?.cohortId,
        compact: true
      });
    }
  });

  const deleteDocumentAction = (doc: any) => {
    setSelectedDoc(doc.id);
    setIsDeleteModalOpen(true);
  }

  const { mutate, isPending } = useMutation({
    mutationFn: deleteDocument,
    onSuccess: (res) => {
      message.success(res?.message || "Document supprimé");
      queryClient.invalidateQueries({ queryKey: ["listdocument"] });
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const { mutate: viewDocs } = useMutation({
    mutationFn: (filePath: string) => viewDocument(filePath),
    onSuccess: ({ blobUrl, mimeType }) => {
      setPathFile(blobUrl);
      setMimeType(mimeType);
      setViewerLoading(false);
    },
    onError: (error: any) => {
      setViewerLoading(false);
      message.error(
        error?.response?.data?.message ||
        intl.formatMessage({ id: 'error.generic' })
      );
    },
  });




  const handledDelete = () => {
    if (selectedDoc !== null) {
      mutate(selectedDoc);
    }

    setIsDeleteModalOpen(false);
  }
  const { mutate: downloadAllDocumentMutate } = useMutation({
    mutationFn: ({
      id,
      cohorteId,
      activeTab,
      filters
    }: {
      id?: any;
      cohorteId?: number;
      activeTab?: string;
      filters?: any
    }) => downloadAllDocument(id, cohorteId, activeTab, filters),

    onSuccess: () => {
      message.success(intl.formatMessage({ id: "download.success" }));
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const handledDownloadAllDocument = () => {
    const isCohortPath = pathname.includes("/cohortes/");
    const cohortIdParam = isCohortPath ? Number(params.id) : listDocumentData?.cohortId;
    const applicationIdParam = Number(slug);



    downloadAllDocumentMutate({
      id: user?.id,
      activeTab,
      filters,
      cohorteId: activeTab === "2" ? applicationIdParam : cohortIdParam,
    });

    setIsDownloadAllModalOpen(false);
  };


  // Determine if only Tab 1 should be shown
  const onlyShowTab2 =
    pathname.startsWith("/dashboard/projects/cohortes") ||
    (
      pathname === "/dashboard/projects/documentarySpace" &&
      (isAdmin || isSuperAdmin)
    )

  const onlyShowTab1 =
    (pathname.startsWith("/dashboard/projects/cohortes/") || pathname.startsWith("/dashboard/projects/myCohorts/")) &&
    (pathname.includes("/cohortesDetails") || pathname === "/dashboard/projects/documentarySpace");


  return (
    <div className="style-espacedoc-container">
      {isDashboardProjectsPath && !pathname.includes("/administrator") && (
        <p>
          <Breadcrumb separator=">">
            <Breadcrumb.Item href="/dashboard/projects">
              <HomeOutlined className="fs-16" />
            </Breadcrumb.Item>

            <Breadcrumb.Item>
              <span
                className="breadcrumb-current"
              >
                {listDocumentData?.cohortName}
              </span>
            </Breadcrumb.Item>

          </Breadcrumb>
        </p>
      )}
      <p className="standard-title">
        {intl.formatMessage({ id: 'documentSpace.title' })}
        <span className="filet"></span>
      </p>

      {showBreadcrumb && (
        <div className="mb-2">
          <Breadcrumb separator=">">
            <Breadcrumb.Item href="/">
              <HomeOutlined className="fs-6" />
            </Breadcrumb.Item>

            <Breadcrumb.Item>
              <Link href="/dashboard/projects/myCohorts" className="breadcrumb-link">
                Cohortes
              </Link>
            </Breadcrumb.Item>

            <Breadcrumb.Item>
              <Link
                href={`/dashboard/projects/myCohorts/${cohorteId}/cohortesDetails`}
                className="breadcrumb-link"
              >
                {listDocumentData?.cohortName}
              </Link>

            </Breadcrumb.Item>

            <Breadcrumb.Item>
              <span className="breadcrumb-current">{intl.formatMessage({ id: 'documentList.title' })}</span>
            </Breadcrumb.Item>
          </Breadcrumb>
        </div>
      )}

      <Card className="card-doc">
        <div>
          {listDocumentData?.applicationName &&
            <span className="d-block fs-20">
              <b>{intl.formatMessage({ id: "ApplicationList.tableColumns.ProjectName" })}:</b> {listDocumentData?.applicationName}
            </span>
          }
          {listDocumentData?.cohortName &&
            <span className="fs-20">
              <b>{intl.formatMessage({ id: "ApplicationList.filters.DB/Cohort" })}:</b> {listDocumentData?.cohortName}
            </span>
          }
        </div>
      </Card>

      <Tabs
        centered
        defaultActiveKey="1"
        onChange={setActiveTab}
        className={`style-espacedoc-tabs ${onlyShowTab1 ? 'one-tab' : ''}`}
      >
        <TabPane tab={!onlyShowTab2 ? intl.formatMessage({ id: 'documentarySpace.tab1' }) : ""} key="1">
          {renderCards(activeTab, role)}
        </TabPane>
        {!onlyShowTab1 && (
          <TabPane
            tab={
              listDocumentData?.isOwner
                ? intl.formatMessage({ id: 'documentarySpace.mydocuments' })
                : intl.formatMessage({ id: 'documentarySpace.tab2' })
            }
            key="2"
          >
            {renderCards(activeTab, role)}
          </TabPane>
        )}
      </Tabs>

      <Modal
        closable={true}
        maskClosable={true}
        open={isUploadModalOpen}
        onCancel={() => {
          setIsUploadModalOpen(false);
          setTempFiles([]);
          setFileList([]);
          setDescription('')
        }}
        onOk={async () => {
          if (!selectedType || tempFiles.length === 0) {
            message.warning("Sélectionnez un type et téléversez au moins un fichier.");
            return;
          }

          if (!user?.id) {
            message.error("Utilisateur non identifié.");
            return;
          }

          const payload: any = {
            type: selectedType,
            description,
            file: tempFiles[0],
            type_upload: activeTab === "1" ? "upload_to_cohort" : "upload_to_application",
            id:
              activeTab === "1"
                ? Number(listDocumentData?.cohortId || params.id)
                : Number(slug),
          };
          uploadDocument(payload);
        }}
        okText={intl.formatMessage({ id: 'documentspace.button.sauvgarder' })}
        cancelText={intl.formatMessage({ id: 'updateProfile.modal.button.cancel' })}
        centered
        okButtonProps={{
          disabled: !selectedType || tempFiles.length === 0,loading: isUploading
        }}
      >
        <Title level={2}>
          {intl.formatMessage({ id: 'documentspace.modaluploadfile.title' })}
        </Title>

        <span className="d-block mb-2">{intl.formatMessage({ id: 'documentspace.modaluploadfile.typedoc' })} <span className="text-danger">*</span></span>
        <Select
          showSearch
          placeholder={intl.formatMessage({ id: 'documentspace.modaluploadfile.typedoc.select' })}
          className="mb-2"
          value={selectedType}
          onChange={setSelectedType}
          optionFilterProp="children"
        >
          {listTypeDocumentData?.map((document: any) => (
            <Select.Option key={document.id} value={document.id}>
              {document.label}
            </Select.Option>
          ))}
        </Select>

        <span className="d-block mb-2">Description</span>
        <TextArea
          value={description}
          onChange={e => setDescription(e.target.value)}
          placeholder="Description"
          className="mb-2"
        />

        <span className="d-block mb-2">
          {intl.formatMessage({ id: "documentspace.uploadfile.label" })}{" "}
          <span className="text-danger">{intl.formatMessage({ id: "documentspace.uploadfile.required" })}</span>
        </span>
        <Upload.Dragger
          {...props}
          accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.xlsm,.pptx,.csv"
          disabled={!selectedType}
        >
          <p className="ant-upload-drag-icon">
            <DownloadOutlined className="text-blue-custom" />
          </p>
          <p className="ant-upload-text">
            {intl.formatMessage({ id: "documentspace.uploadfile.drag.title" })}
          </p>
          <p className="ant-upload-hint">
            {intl.formatMessage({ id: "documentspace.uploadfile.drag.hint" })}
          </p>
        </Upload.Dragger>
      </Modal>

      <Modal
        closable={true}
        maskClosable={true}
        footer={null}
        open={isDeleteModalOpen}
        confirmLoading={isPending}
        className="delete-doc-modal"
        onCancel={() => setIsDeleteModalOpen(false)}
      >
        <div className="delete-doc-modal-content">
          <div className="delete-icon-circle">
            <DeleteOutlined className="delete-icon" />
          </div>
          <h2>{intl.formatMessage({ id: "document.modaldelete.title" })}</h2>
          <p className="delete-confirm-text">
            {intl.formatMessage({ id: "document.modaldelete.question" })}
          </p>
          <p className="delete-warning">
            <strong>{intl.formatMessage({ id: "document.modaldelete.warning" })}</strong>
          </p>
        </div>

        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button onClick={() => { setIsDeleteModalOpen(false) }}>
            {intl.formatMessage({ id: "document.modaldelete.cancel" })}
          </Button>
          <Button
            type="primary"
            onClick={handledDelete}
          >
            {intl.formatMessage({ id: "document.modaldelete.confirm" })}
          </Button>
        </div>
      </Modal>


      <Modal
        closable={true}
        maskClosable={true}
        footer={null}
        open={isDownloadAllModalOpen}
        centered
        onCancel={() => setIsDownloadAllModalOpen(false)}
      >
        <div className="py-2">
          <h2 className="mb-2">
            {intl.formatMessage({ id: 'documentList.downloadAll.question' })}
          </h2>
          <p className="fallback-text">
            {intl.formatMessage({ id: 'documentList.downloadAll.Subquestion' })}
          </p>
        </div>

        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button onClick={() => { setIsDownloadAllModalOpen(false) }}>
            {intl.formatMessage({ id: 'updateProfile.modal.button.cancel' })}
          </Button>
          <Button
            type="primary"
            onClick={handledDownloadAllDocument}
          >
            {intl.formatMessage({ id: 'updateProfile.button.submit' })}
          </Button>
        </div>
      </Modal>

      <DocumentViewer
        open={previewOpen}
        onClose={() => {
          setPreviewOpen(false);
          setPathFile(null);
          setMimeType(null);
        }}
        pathFile={pathFile}
        mimeType={mimeType}
        loading={viewerLoading}
      />


    </div>
  );
};

export default EspaceDocumentaire;
