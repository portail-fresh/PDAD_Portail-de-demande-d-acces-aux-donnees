import GestionFooter from "@/components/GestionFooter";
import { useAuth } from "@/contexts/AuthContext";
import { useLocale } from "@/contexts/LocaleContext";
import { customizeRequiredMark, useIsTabletOrLess } from "@/Idev/helpers/commun";
import { getFormattedDate } from "@/Idev/helpers/DateHelper";
import { handleAntTableChange } from "@/Idev/helpers/paginationHelper";
import { getAntdTableLocale } from "@/Idev/helpers/tableLocale";
import { getDataBase } from "@/services/cohorte";
import {
  confirmDataTransmission,
  deleteApplication,
  exportProjectListCSV,
  getApplicationDetail,
  getApplicationEvaluationDetails,
  getApplicationStatus,
  getListApplicationByMe,
  getProjectList,
} from "@/services/demande";
import { getThemeList } from "@/services/themes";
import {
  ArrowRightOutlined,
  CheckOutlined,
  DeleteOutlined,
  EditOutlined,
  EyeOutlined,
  FileTextOutlined,
  FolderOpenOutlined,
  FormOutlined,
  FundViewOutlined,
  MoreOutlined,
  PlusOutlined,
  ReloadOutlined,
  SearchOutlined,
  UserAddOutlined,
} from "@ant-design/icons";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  Button,
  Collapse,
  DatePicker,
  Dropdown,
  Empty,
  Form,
  Grid,
  Input,
  message,
  Modal,
  Select,
  Spin,
  Switch,
  Table,
  Tag,
  Tooltip,
  Typography,
} from "antd";
import type { ColumnsType, TablePaginationConfig } from "antd/es/table";
import { FilterValue, SorterResult } from "antd/es/table/interface";
import dayjs from "dayjs";
import isSameOrAfter from "dayjs/plugin/isSameOrAfter";
import isSameOrBefore from "dayjs/plugin/isSameOrBefore";
import { useRouter, useSearchParams } from "next/navigation";
import { useEffect, useState } from "react";
import { useIntl } from "react-intl";
import AssignDemandeModal from "./modalActions/assignDemandeModal";
import { downloaddecisionDocument } from "@/services/download";
import Link from "next/link";

dayjs.extend(isSameOrAfter);
dayjs.extend(isSameOrBefore);

const { Title, Text } = Typography;

type ProjectListParams = {
  currentPage?: number;
  pageSize?: number;
  filters?: Record<string, any>;
  sorter?: { field?: string; order?: "ASC" | "DESC" };
};

type FilterType = {
  initiator?: string;
  acronym?: string;
  title?: string;
  theme?: number[];
  databaseIds?: number[];
  status?: number[];
  cohortes?: string;
  startDate: dayjs.Dayjs | null;
  endDate: dayjs.Dayjs | null;
  lastModified: dayjs.Dayjs | null;
  updatedAtStart: dayjs.Dayjs | null;
  updatedAtEnd: dayjs.Dayjs | null;
};

const ProjectList = () => {
  const [activatedSwitchIds, setActivatedSwitchIds] = useState<string[]>([]);
  const [selectedSwitchRecord, setSelectedSwitchRecord] = useState<any | null>(
    null
  );
  const [isTransmissionModalVisible, setIsTransmissionModalVisible] =
    useState(false);
  const [transmissionDate, setTransmissionDate] = useState<dayjs.Dayjs | null>(
    null
  );

  const isTabletOrLess = useIsTabletOrLess(991);
  const { useBreakpoint } = Grid;
  const screens = useBreakpoint();
  const isMobile = !screens.lg;

  const router = useRouter();
  const [form] = Form.useForm();
  const { user, role } = useAuth();
  const { Paragraph } = Typography;
  const { RangePicker } = DatePicker;
  const searchParams = useSearchParams();
  const [openNewProjectModal, setOpenNewProjectModal] = useState(false);
  const [selectedDemande, setSelectedDemande] = useState<any | null>(null);
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [showVoirEvaluationModal, setShowVoirEvaluationModal] = useState(false);
  const [selectedEvaluatedProject, setSelectedEvaluatedProject] = useState<
    any | null
  >(null);
  const initialPage = parseInt(searchParams.get("nbPage") || "1", 10);
  const initialPageSize = parseInt(
    searchParams.get("itemsPerPage") || "10",
    10
  );
  const [currentPage, setCurrentPage] = useState(initialPage);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [filteredSortedData, setFilteredSortedData] = useState<
    ProjectDataProps[]
  >([]);
  const [duplicate, setDuplicate] = useState(false);
  const { Option } = Select;
  const [sorter, setSorter] = useState<{
    field?: string;
    order?: "ASC" | "DESC";
  }>({});
  const [showDeleteModal, setShowDeleteModal] = useState(false);
  const [selectedDeleteRecord, setSelectedDeleteRecord] = useState<any>(null);
  const { locale } = useLocale();

  const queryClient = useQueryClient();
  const { mutate: confirmTransmission, isPending } = useMutation({
    mutationFn: ({ id, date }: { id: string; date: string }) =>
      confirmDataTransmission(id, date),
    onSuccess: () => {
      message.success(
        intl.formatMessage({ id: "transmission.success" })
      );
      setIsTransmissionModalVisible(false);
      setTransmissionDate(null);
      queryClient.invalidateQueries({ queryKey: ["projectList"] });
    },
    onError: () => {
      message.error(intl.formatMessage({ id: "api.error.generic" }));
    },
  });
  const defaultFilters = {
    initiator: undefined,
    acronym: undefined,
    title: undefined,
    theme: [],
    databaseIds: [],
    status: [],
    cohortes: undefined,
    startDate: null,
    endDate: null,
    lastModified: null,
    updatedAtStart: null,
    updatedAtEnd: null,
  };
  const [manualFilters, setManualFilters] = useState<FilterType>(defaultFilters);
  const [appliedFilters, setAppliedFilters] = useState<FilterType>(defaultFilters);
  const [isFilterOpen, setIsFilterOpen] = useState(true);
  const intl = useIntl();

  const updateFilter = (key: keyof typeof manualFilters, value: any, apply = false) => {
    setManualFilters((prev) => {
      const updated = { ...prev, [key]: value };
      if (apply) setAppliedFilters(updated);
      return updated;
    });
    setCurrentPage(1)
  };

  const databaseQuery = useQuery({
    queryKey: ["database", { compact: true }],
    queryFn: () => getDataBase({ compact: true }),
  });

  const listThemeQuery = useQuery({
    queryKey: ["listtheme", { compact: true }],
    queryFn: () => getThemeList({ compact: true }),
  });

  const applicationStatusData = useQuery({
    queryKey: ["applicationStatus", locale],
    queryFn: () => getApplicationStatus(),
  });

  const useProjectList = (
    { currentPage, pageSize, filters = {}, sorter = {} }: ProjectListParams = {},
    queryOptions = {}
  ) => {
    const isPaginated = currentPage !== undefined && pageSize !== undefined;

    return useQuery({
      queryKey: isPaginated
        ? ["projectList", locale, currentPage, pageSize, filters, sorter]
        : ["projectList", locale],

      queryFn: () => {
        if (!isPaginated) {
          return getProjectList(); // full list
        }

        return getProjectList({
          nbPage: currentPage,
          itemsPerPage: pageSize,
          filters: {
            ...filters,
            dateStart: filters?.startDate?.format?.("YYYY-MM-DD"),
            dateEnd: filters?.endDate?.format?.("YYYY-MM-DD"),
          },
          orderBy: sorter.field,
          direction: sorter.order,
        });
      },
      ...queryOptions,
    });
  };

  // For full list
  const { data: projectListAllData, isFetching } = useProjectList(undefined, {
    enabled: !currentPage && !pageSize,
  });

  // For paginated/filtered list
  const { data: projectList, isLoading } = useProjectList({
    currentPage,
    pageSize,
    filters: appliedFilters,
    sorter,
  },
    {
      enabled: currentPage !== undefined && pageSize !== undefined,
    });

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

  const openAssignModal = (record: any) => {
    setSelectedDemande(record);
    setIsModalOpen(true);
  };

  const [isExportModalOpen, setIsExportModalOpen] = useState(false);

  useEffect(() => {
    if (!projectList || !Array.isArray(projectList.data)) return;

    const mappedData = projectList.data.map((item: any) => {
      return {
        key: item.id.toString(),
        reference: item.reference,
        createdAt: item.createdAt,
        updatedAt: item.updatedAt,
        isDraft: item.isDraft,
        fullName: item.fullName,
        title: item.projectName,
        acronym: item.acronym,
        theme: item.themes?.map((t: any) => t.name) ?? [],
        bdd: item.database ?? "N/A",
        status: item.status ?? "Refusée",
        colorStatus: item.colorCode ?? "#00a6e2",
        statusKey: item.statusKey,
        currentStep: item.step,
        cohortes: item.cohortName ?? "N/A",
        is_eligible: item.eligible,
        isEvaluated: item.isEvaluated,
        actions: item.actions,
        cohortId: item.cohortId
      };
    });

    setFilteredSortedData(mappedData);
  }, [projectList]);

  useEffect(() => {
    const tableContent = document.querySelector(
      ".ant-table-content"
    ) as HTMLElement | null;

    if (!tableContent) return;

    const onWheel = (e: WheelEvent) => {
      // si la souris scroll verticalement
      if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
        tableContent.scrollLeft += e.deltaY;
        e.preventDefault();
      }
    };

    tableContent.addEventListener("wheel", onWheel, { passive: false });

    return () => {
      tableContent.removeEventListener("wheel", onWheel);
    };
  }, []);

  const {
    data: evaluationDetails,
    isLoading: isEvalLoading,
    isError: isEvalError,
  } = useQuery({
    queryKey: ["evaluationDetails", selectedEvaluatedProject?.key],
    queryFn: () =>
      getApplicationEvaluationDetails(selectedEvaluatedProject.key),
    enabled: !!selectedEvaluatedProject?.key, //when the key is here fetch sinon noooo
  });


  const {
    mutate: deleteApplicationmutation,
    isPending: pendingsuppressiondemande,
  } = useMutation({
    mutationFn: (id: string) => deleteApplication(id),
    onSuccess: () => {
      message.success(intl.formatMessage({ id: 'ApplicationList.success.deleteRequest' }));
      setShowDeleteModal(false);
      queryClient.invalidateQueries({ queryKey: ["projectList"] });
      queryClient.invalidateQueries({ queryKey: ["listApplicationByme"] });
    },
    onError: () => {
      message.error(intl.formatMessage({ id: "error.generic" }));
    },
  });


  // Define table columns
  const columns: ColumnsType<ProjectDataProps> = [
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.RequestNumber' }),
      dataIndex: "reference",
      key: "numero",
      sorter: true,
    },
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.Date' }),
      dataIndex: "createdAt",
      key: "createdAt",
      render: (date: string) => getFormattedDate(date, "DD/MM/YYYY"),
      sorter: true,
    },
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.InitiatedBy' }),
      dataIndex: "fullName",
      key: "initiator",
      sorter: true,
    },
    {
      title: intl.formatMessage({ id: "ApplicationList.filters.LastModified" }),
      dataIndex: "updatedAt",
      key: "updatedAt",
      render: (date: string) => getFormattedDate(date, "DD/MM/YYYY"),
      sorter: true,
    },
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.ProjectName' }),
      dataIndex: "title",
      key: "title",
      sorter: true,
      ellipsis: {
        showTitle: false,
      },
      render: (title: string) => (
        <Paragraph
          className="text-truncate d-block mw-110px mb-0"
          ellipsis={{ tooltip: title }}
        >
          {title}
        </Paragraph>
      ),
    },
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.Acronym' }),
      dataIndex: "acronym",
      key: "acronym",
      sorter: true,
      ellipsis: {
        showTitle: false,
      },
      render: (acronym: string) => (
        <Paragraph
          className="text-truncate d-block mw-110px mb-0"
          ellipsis={{ tooltip: acronym }}
        >
          {acronym}
        </Paragraph>
      ),
    },
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.DB/Cohort' }),
      dataIndex: "bdd",
      key: "bdd",
      ellipsis: {
        showTitle: false,
      },
      render: (bdd: string) => (
        <Paragraph
          className="text-truncate d-block mw-110px mb-0"
          ellipsis={{ tooltip: bdd }}
        >
          {bdd}
        </Paragraph>
      ),
      sorter: true,
    },
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.Themes' }),
      dataIndex: "theme",
      key: "theme",
      render: (themes: string[]) => {

        if (!themes || themes.length === 0) {
          return "-";
        }

        const maxVisible = 1;
        const visibleThemes = themes.slice(0, maxVisible);
        const hiddenThemes = themes.slice(maxVisible);
        const hiddenCount = hiddenThemes.length;
        return (
          <div className="cohort-list-tags">
            {visibleThemes.map((theme) => (
              <Tooltip key={theme} title={theme}>
                <Tag className="cohort-list-tags_tag">
                  {theme}
                </Tag>
              </Tooltip>
            ))}

            {hiddenCount > 0 && (
              <Tooltip title={hiddenThemes.join(", ")}>
                <Tag className=" cohort-list-tags_plus">
                  +{hiddenCount} plus
                </Tag>
              </Tooltip>
            )}
          </div>
        );
      },
    },
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.Status' }),
      dataIndex: "status",
      key: "status",
      render: (_: any, record: any) => {
        const displayedStatus = record.status;

        return <Tag color={record.colorStatus}>{displayedStatus}</Tag>;
      },
      sorter: true,
    },
    {
      title: intl.formatMessage({ id: 'ApplicationList.tableColumns.Action' }),
      key: "action",
      render: (_: any, record: any) => {
        const projectId = record.key;
        const projectStep = record.currentStep;
        const tooltipTitle =
          record.statusKey === "instruction"
            ? intl.formatMessage({ id: "ApplicationList.tooltips.instruction" })
            : record.isEvaluated === true
              ? intl.formatMessage({ id: "ApplicationList.tooltips.seeEvaluation" })
              : intl.formatMessage({ id: "ApplicationList.tooltips.evaluate" });

        const redirectLink = () => {
          router.push(`/dashboard/projects/${projectId}/${projectStep}`);
        };

        if (isMobile) {
          const items: any[] = [];

          // espace doc
          if (record.actions?.document_space) {
            items.push({
              key: "document",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => window.open(`/dashboard/projects/${projectId}/documentarySpace`, "_blank")}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      window.open(`/dashboard/projects/${projectId}/documentarySpace`, "_blank");
                    }
                  }}
                >
                  <FolderOpenOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.documentSpace" })}
                </div>
              ),
            });
          }

          // "voir détail"
          if (record.actions?.view_details &&
            ["rejected", "approved", "data_accessible"].includes(record.statusKey)) {
            items.push({
              key: "view",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => redirectLink()}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      redirectLink();
                    }
                  }}
                >
                  <EyeOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}
                </div>
              ),
            });
          }

          if (record.actions?.can_transmit_data && !record.actions?.view_details &&
            ["data_accessible", "approved", "rejected"].includes(record.statusKey)) {
            items.push({
              key: "view1",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => redirectLink()}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      redirectLink();
                    }
                  }}
                >
                  <EyeOutlined />{" "}
                  {record.statusKey === "data_accessible"
                    ? intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })
                    : intl.formatMessage({ id: "ApplicationList.tooltips.seeOpinion" })}
                </div>
              ),
            });
          }

          /* a tester le rendu */
          if (record.actions?.can_transmit_data && record.statusKey === "data_accessible") {
            items.push({
              key: "transmit",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => {
                    setSelectedSwitchRecord(record);
                    setIsTransmissionModalVisible(true);
                  }}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      setSelectedSwitchRecord(record);
                      setIsTransmissionModalVisible(true);
                    }
                  }}
                >
                  <CheckOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.activateAccess" })}
                </div>

              ),
            });
          }

          if (record.actions?.view_details && !record.actions?.is_owner &&
            ["new"].includes(record.statusKey)) {
            items.push({
              key: "viewrequest",
              label: (
                <Link
                  href={`/dashboard/projects/${projectId}/${projectStep}`}
                  className="d-block"
                >
                  <EyeOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.seeRequestDetail" })}
                </Link>

              ),
            });
          }

          if (["data_transmitted"].includes(record.statusKey)) {
            items.push({
              key: "transmitedData",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => redirectLink()}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      redirectLink();
                    }
                  }}
                >
                  <EyeOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}
                </div>

              ),
            });
          }

          if (!["data_accessible", "data_transmitted"].includes(record.statusKey)) {
            let icon = null;
            let onClick = undefined;

            if (record.actions?.can_evaluate && !record.isEvaluated) {
              icon = <EditOutlined />;
              onClick = () => redirectLink();
            } else if (!record.actions?.can_evaluate && record.isEvaluated) {
              icon = <EyeOutlined />;
              onClick = () => {
                setSelectedEvaluatedProject(record);
                setShowVoirEvaluationModal(true);
              };
            }

            if (icon && onClick) {
              items.push({
                key: "canEvaluate",
                label: (
                  <div
                    role="button"
                    tabIndex={0}
                    onClick={onClick}
                    onKeyDown={(e) => {
                      if (e.key === "Enter" || e.key === " ") {
                        onClick();
                      }
                    }}
                    className="cursor-pointer"
                  >
                    {icon} {tooltipTitle}
                  </div>
                ),
              });
            }
          }

          if (record.actions?.view_details && ["submitted", "under_review", "inquiry_requested"].includes(record.statusKey) &&
            !(record.actions?.is_owner && record.statusKey === "inquiry_requested")) {
            items.push({
              key: "see",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => redirectLink()}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      redirectLink();
                    }
                  }}
                >
                  <EyeOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}
                </div>
              ),
            });
          }

          if (record.actions?.is_owner && ["inquiry_requested"].includes(record.statusKey)) {
            items.push({
              key: "editcomplement",
              label: (
                <Link
                  href={`/dashboard/projects/${projectId}/${projectStep}?modec=complement`}
                  className="d-block"
                >
                  <EditOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.editRequest" })}
                </Link>

              ),
            });
          }

          if (record.actions?.can_make_decision && ["under_review"].includes(record.statusKey)) {
            items.push({
              key: "editunder_review",
              label: (
                <Link
                  href={`/dashboard/projects/${projectId}/${projectStep}/decision`}
                  className="d-block"
                >
                  <FormOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.makeDecision" })}
                </Link>

              ),
            });
          }

          if (record.actions?.is_owner && ["new"].includes(record.statusKey)) {
            items.push({
              key: "editdraft",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => redirectLink()}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      redirectLink();
                    }
                  }}
                >
                  {record.isDraft ? <EditOutlined /> : <EyeOutlined />}{" "}
                  {record.isDraft
                    ? intl.formatMessage({ id: "ApplicationList.tooltips.editDraft" })
                    : intl.formatMessage({ id: "ApplicationList.tooltips.viewDraft" })}
                </div>

              ),
            });
          }

          if (record.actions?.is_owner && ["instruction"].includes(record.statusKey) && record.actions?.can_edit) {
            items.push({
              key: "editrequest",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => redirectLink()}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      redirectLink();
                    }
                  }}
                >
                  <EditOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.editRequest" })}
                </div>

              ),
            });
          }

          if (record.actions?.view_details && ["instruction"].includes(record.statusKey)) {
            items.push({
              key: "seeWhenInst",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => redirectLink()}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      redirectLink();
                    }
                  }}
                >
                  <EyeOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}
                </div>

              ),
            });
          }

          if (record.actions?.can_assign && !["rejected", "data_transmitted"].includes(record.statusKey) &&
            !(record.statusKey === "new" && record.is_eligible === false)) {
            items.push({
              key: "assign",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => openAssignModal(record)}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      openAssignModal(record);
                    }
                  }}
                >
                  <UserAddOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.assign" })}
                </div>
              ),
            });
          }

          if (record.isDraft && record.actions?.is_owner && record.statusKey === "new") {
            items.push({
              key: "delete",
              label: (
                <div
                  role="button"
                  tabIndex={0}
                  onClick={() => {
                    setSelectedDeleteRecord(record);
                    setShowDeleteModal(true);
                  }}
                  onKeyDown={(e) => {
                    if (e.key === "Enter" || e.key === " ") {
                      setSelectedDeleteRecord(record);
                      setShowDeleteModal(true);
                    }
                  }}
                >
                  <DeleteOutlined />{" "}
                  {intl.formatMessage({ id: "ApplicationList.tooltips.deleteRequest" })}
                </div>
              ),
            });
          }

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
          <div className="d-flex align-items-center gap-0">
            {record.actions?.document_space && (
              <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.documentSpace" })}>
                <Button
                  type="text"
                  icon={<FolderOpenOutlined />}
                  onClick={() =>
                    window.open(`/dashboard/projects/${projectId}/documentarySpace`, "_blank")
                  }
                  className="action-button w-auto me-1 green"
                />
              </Tooltip>
            )}
            {
              record.actions?.view_details && (record.statusKey === "rejected" || record.statusKey === "approved") && (
                <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}>
                  <Button
                    type="text"
                    icon={<EyeOutlined />}
                    onClick={() => redirectLink()}
                    className="action-button w-auto me-1 blue"
                  />
                </Tooltip>
              )
            }
            {record.actions?.can_transmit_data && !record.actions?.view_details &&
              (record.statusKey === "data_accessible" ||
                record.statusKey === "approved" ||
                record.statusKey === "rejected") && (
                <Tooltip
                  placement="topRight"
                  title={
                    record.statusKey === "data_accessible"
                      ? intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })
                      : intl.formatMessage({ id: "ApplicationList.tooltips.seeOpinion" })
                  }
                >
                  <Button
                    type="text"
                    icon={<EyeOutlined />}
                    className="action-button w-auto me-1 blue"
                    onClick={() => redirectLink()}
                  />
                </Tooltip>
              )}

            {record.actions?.view_details &&
              record.statusKey === "data_accessible" && (

                <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}>
                  <Button
                    type="text"
                    icon={<EyeOutlined />}
                    onClick={() => redirectLink()}
                    className="action-button w-auto me-1 blue"
                  />
                </Tooltip>

              )}
            {record.actions?.can_transmit_data &&
              record.statusKey === "data_accessible" && (
                <Tooltip title={intl.formatMessage({ id: "ApplicationList.tooltips.activateAccess" })}>
                  <Switch
                    checked={activatedSwitchIds.includes(record.key)}
                    disabled={activatedSwitchIds.includes(record.key)}
                    onChange={() => {
                      setSelectedSwitchRecord(record);
                      setIsTransmissionModalVisible(true);
                    }}
                    checkedChildren={<CheckOutlined />}
                    unCheckedChildren={<CheckOutlined />}
                    style={{
                      backgroundColor: activatedSwitchIds.includes(record.key)
                        ? "#1677ff"
                        : undefined,
                    }}
                  />
                </Tooltip>
              )}
            {/* Actions for data Manager Vue */}
            {record.statusKey === "new" &&
              record.actions?.view_details && !record.actions?.is_owner && (
                <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.seeRequestDetail" })}>
                  <Button
                    type="text"
                    icon={<EyeOutlined />}
                    onClick={() =>
                      router.push(
                        `/dashboard/projects/${projectId}/${projectStep}`
                      )
                    }
                    className="action-button w-auto me-1 blue"
                  />
                </Tooltip>
              )
            }

            {record.statusKey === "data_transmitted" && (
              <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}>
                <Button
                  type="text"
                  icon={<EyeOutlined />}
                  onClick={() => redirectLink()}
                  className="action-button w-auto me-1 blue"
                />
              </Tooltip>
            )}
            {/* Actions for expert & comité to evaluate/instruire demande */}
            {record.statusKey !== "data_accessible" &&
              record.statusKey !== "data_transmitted" && (record.isEvaluated || record.actions?.can_evaluate) && (
                <Tooltip title={tooltipTitle} placement="topRight">
                  <Button
                    type="text"
                    icon={
                      record.actions?.can_evaluate
                        ? <EditOutlined />
                        : record.isEvaluated
                          ? <FundViewOutlined />
                          : null
                    }
                    className="action-button w-auto me-1 blue"
                    onClick={() => {
                      if (record.isEvaluated) {
                        setSelectedEvaluatedProject(record);
                        setShowVoirEvaluationModal(true);
                      } else if (record.actions?.can_evaluate) {
                        redirectLink();
                      }
                    }}
                  />
                </Tooltip>
              )}


            {/* actions : voir detail demande // avis */}
            {record.actions?.view_details &&
              (record.statusKey === "submitted" ||
                record.statusKey === "under_review" ||
                record.statusKey === "inquiry_requested") &&
              !(
                record.actions?.is_owner &&
                record.statusKey === "inquiry_requested"
              ) && (
                <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}>
                  <Button
                    type="text"
                    icon={<EyeOutlined />}
                    onClick={() => redirectLink()}
                    className="action-button w-auto me-1 blue"
                  />
                </Tooltip>
              )}

            {record.actions?.is_owner &&
              record.statusKey === "inquiry_requested" && (
                <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.editRequest" })}>
                  <Button
                    type="text"
                    icon={<EditOutlined />}
                    onClick={() =>
                      router.push(
                        `/dashboard/projects/${projectId}/${projectStep}?modec=complement`
                      )
                    }
                    className="action-button w-auto me-1 orange"
                  />
                </Tooltip>
              )
            }

            {record.actions?.can_make_decision &&
              record.statusKey === "under_review" && (
                <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.makeDecision" })}>
                  <Button
                    type="text"
                    icon={<FormOutlined />}
                    onClick={() =>
                      router.push(
                        `/dashboard/projects/${projectId}/${projectStep}/decision`
                      )
                    }
                    className="action-button w-auto me-1 green"
                  />
                </Tooltip>
              )
            }

            {record.statusKey === "new" &&
              record.actions?.is_owner && (
                <>
                  <Tooltip
                    placement="topRight"
                    title={
                      record.isDraft ? intl.formatMessage({ id: "ApplicationList.tooltips.editDraft" }) : intl.formatMessage({ id: "ApplicationList.tooltips.viewDraft" })
                    }
                  >
                    <Button
                      type="text"
                      icon={record.isDraft ? <EditOutlined /> : <EyeOutlined />}
                      onClick={() => redirectLink()}
                      className={`action-button w-auto me-1 ${record.isDraft ? "green" : "blue"
                        }`}
                    />
                  </Tooltip>
                </>
              )}

            {record.statusKey === "instruction" && record.actions?.is_owner && record.actions?.can_edit && (
              <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.editRequest" })}>
                <Button
                  type="text"
                  icon={<EditOutlined className="vert-color" />}
                  onClick={() => redirectLink()}
                  className="action-button w-auto me-1 green"
                />
              </Tooltip>
            )}

            {record.statusKey === "instruction" && record.actions?.view_details && (
              <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.seeDetail" })}>
                <Button
                  type="text"
                  icon={<EyeOutlined />}
                  onClick={() => redirectLink()}
                  className="action-button w-auto me-1 blue"
                />
              </Tooltip>
            )}

            {record.actions?.can_assign &&
              record.statusKey !== "rejected" &&
              record.statusKey !== "data_transmitted" &&
              !(
                record.statusKey === "new" &&
                record.is_eligible === false
              ) && (
                <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.assign" })}>
                  <Button
                    type="text"
                    icon={<UserAddOutlined />}
                    onClick={() => openAssignModal(record)}
                    className="action-button w-auto blue"
                  />
                </Tooltip>
              )}
            {record.isDraft && record.actions?.is_owner && record.statusKey === "new" && (
              <Tooltip placement="topRight" title={intl.formatMessage({ id: "ApplicationList.tooltips.deleteRequest" })}>
                <Button
                  type="text"
                  icon={<DeleteOutlined />}
                  onClick={() => {
                    setSelectedDeleteRecord(record);
                    setShowDeleteModal(true);
                  }}
                  className="action-button w-auto red"
                />
              </Tooltip>
            )}


          </div>
        );
      },
    },
  ];


  let FilterAndArray;

  if (isFetching) {
    FilterAndArray = (
      <div className="d-flex justify-content-center p-5">
        <Spin />
      </div>
    );
  } else if (projectList?.data && projectList?.data.length >= 0) {
    FilterAndArray = (
      <>
        {/* Filter Section */}
        <Collapse
          className="filtredList"
          size="large"
          expandIconPosition="end"
          ghost
          activeKey={isFilterOpen ? ["1"] : []}
          onChange={(keys) => setIsFilterOpen(keys.length > 0)}
          items={[
            {
              key: "1",
              label: (
                <div className="d-flex align-items-center">
                  <SearchOutlined className="me-2" />
                  {intl.formatMessage({ id: "filters.submit" })}
                </div>
              ),
              children: (
                <div className="filter-content">
                  <Form requiredMark={customizeRequiredMark} form={form} layout="vertical">
                    <div className="row">
                      <div className="col-md-6 mb-2">
                        <Form.Item colon={false}>
                          <RangePicker
                            value={
                              manualFilters.startDate && manualFilters.endDate
                                ? [manualFilters.startDate, manualFilters.endDate]
                                : [null, null]
                            }
                            placeholder={[
                              intl.formatMessage({ id: "ApplicationList.filters.startDate" }),
                              intl.formatMessage({ id: "ApplicationList.filters.endDate" }),
                            ]}
                            className={
                              !(manualFilters.startDate && manualFilters.endDate)
                                ? "one-input"
                                : ""
                            }
                            separator={<ArrowRightOutlined />}
                            format="DD/MM/YYYY"
                            onChange={(dates) => {
                              const [start, end] = dates || [];
                              updateFilter("startDate", start ?? null);
                              updateFilter("endDate", end ?? null, true);
                            }}
                          />
                        </Form.Item>
                      </div>
                      <div className="col-md-6 mb-2">
                        <Form.Item colon={false}>
                          <RangePicker
                            value={
                              manualFilters.updatedAtStart && manualFilters.updatedAtEnd
                                ? [manualFilters.updatedAtStart, manualFilters.updatedAtEnd]
                                : [null, null]
                            }
                            placeholder={[
                              intl.formatMessage({ id: "ApplicationList.filters.startLastModified" }),
                              intl.formatMessage({ id: "ApplicationList.filters.endLastModified" }),
                            ]}
                            separator={<ArrowRightOutlined />}
                            format="DD/MM/YYYY"
                            onChange={(dates) => {
                              const [start, end] = dates || [];
                              updateFilter("updatedAtStart", start ?? null);
                              updateFilter("updatedAtEnd", end ?? null, true);
                            }}
                            className="w-100"
                          />
                        </Form.Item>
                      </div>

                      <div className="col-sm-6 col-md-4 mb-2">
                        <Form.Item colon={false}>
                          <Input
                            placeholder={intl.formatMessage({ id: 'ApplicationList.filters.InitiatedBy' })}
                            value={manualFilters.initiator}
                            onChange={(e) => updateFilter("initiator", e.target.value)}
                            onBlur={() => setAppliedFilters({ ...manualFilters })}
                          />
                        </Form.Item>
                      </div>
                      <div className="col-sm-6 col-md-4 mb-2">
                        <Form.Item colon={false}>
                          <Input
                            placeholder={intl.formatMessage({ id: 'ApplicationList.filters.ProjectName' })}
                            value={manualFilters.title}
                            onChange={(e) => updateFilter("title", e.target.value)}
                            onBlur={() => setAppliedFilters({ ...manualFilters })}
                          />
                        </Form.Item>
                      </div>
                      <div className="col-sm-6 col-md-4 mb-2">
                        <Form.Item colon={false}>
                          <Input
                            placeholder={intl.formatMessage({ id: 'ApplicationList.filters.Acronym' })}
                            value={manualFilters.acronym}
                            onChange={(e) => updateFilter("acronym", e.target.value)}
                            onBlur={() => setAppliedFilters({ ...manualFilters })}
                          />
                        </Form.Item>
                      </div>

                      <div className="col-sm-6 col-md-4  mb-2 mb-xl-0">
                        <Form.Item colon={false}>
                          <Select
                            mode="multiple"
                            value={manualFilters.theme}
                            onChange={(value) => updateFilter("theme", value, true)}
                            placeholder={intl.formatMessage({ id: 'AplicationList.filters.Themes' })}
                            allowClear
                            showSearch
                            loading={!listThemeQuery.data}
                            optionFilterProp="children"
                          >
                            {listThemeQuery?.data?.map((theme: any) => (
                              <Select.Option key={theme.id} value={theme.id}>
                                {theme?.name} ({theme?.acronym})
                              </Select.Option>
                            ))}
                          </Select>
                        </Form.Item>
                      </div>
                      <div className="col-sm-6 col-md-4  mb-2 mb-xl-0">
                        <Form.Item colon={false}>
                          <Select
                            mode="multiple"
                            value={manualFilters.status}
                            onChange={(value) => updateFilter("status", value, true)}
                            placeholder={intl.formatMessage({ id: 'ApplicationList.filters.Status' })}
                            allowClear
                            showSearch
                            loading={!applicationStatusData}
                            optionFilterProp="children"
                          >
                            {applicationStatusData?.data?.map((applicationStatu: any) => (
                              <Select.Option key={applicationStatu.id} value={applicationStatu.id}>
                                {applicationStatu.name}
                              </Select.Option>
                            ))}
                          </Select>
                        </Form.Item>
                      </div>
                      <div className="col-sm-6 col-md-4 mb-2 mb-xl-0">
                        <Form.Item colon={false}>
                          <Select
                            mode="multiple"
                            value={manualFilters.databaseIds}
                            onChange={(value) => updateFilter("databaseIds", value, true)}
                            placeholder={intl.formatMessage({ id: 'ApplicationList.filters.DB/Cohort' })}
                            allowClear
                            showSearch
                            loading={!databaseQuery}
                            optionFilterProp="children"
                          >
                            {databaseQuery?.data?.map((database: any) => (
                              <Select.Option key={database.id} value={database.id}>
                                {database.name}
                              </Select.Option>
                            ))}
                          </Select>
                        </Form.Item>
                      </div>
                    </div>
                  </Form>

                  <div className="filter-actions d-flex gap-2">
                    <Button
                      type="primary"
                      icon={<SearchOutlined />}
                      onClick={() => setAppliedFilters({ ...manualFilters })}
                    >
                      {intl.formatMessage({ id: "filters.submit" })}
                    </Button>

                    <Button
                      type="primary"
                      icon={<ReloadOutlined />}
                      onClick={() => {
                        setManualFilters(defaultFilters);
                        setAppliedFilters(defaultFilters);
                      }}
                    >
                      {intl.formatMessage({ id: "filters.reset" })}
                    </Button>
                  </div>
                </div>
              ),
            },
          ]}
        />

        {/* Table with alternating row colors */}
        <div className={`listProject table-standard ${isTabletOrLess ? "mobile-view" : ""}`}>
          <Table
            columns={columns}
            dataSource={filteredSortedData ?? []}
            onChange={handleTableChange}
            locale={{
              ...getAntdTableLocale(intl),
              emptyText: <div><Empty description={intl.formatMessage({ id: "table.emptyText" })} /></div>,
            }}
            className={filteredSortedData.length ? "mb-4" : "mb-5"}
            scroll={{ x: "max-content" }}
            bordered
            loading={isLoading}
            pagination={{
              current: currentPage,
              pageSize: pageSize,
              total: projectList?.pagination?.totalItems || 0,
              showSizeChanger: true,
              pageSizeOptions: ["10", "20", "50", "100"],
              showTotal: (total) => (
                <div className="d-flex align-items-center">
                  {intl.formatMessage({ id: 'ApplicationList.nbitems' })}
                  <strong className="ms-1">{total}</strong>
                </div>
              ),
            }}
            rowClassName={(record, index) =>
              index % 2 === 0 ? "row-white" : "row-gray"
            }
          />
        </div>
      </>
    );
  } else {
    FilterAndArray = (
      <div className="Empty-project-list">
        <Empty description={"Aucune demande"} />
      </div>
    );
  }
  const [selectedApplicationId, setSelectedApplicationId] = useState<
    any | null
  >(null);

  const { data: listApplicationByme } = useQuery({
    queryKey: ["listApplicationByme"],
    queryFn: () => getListApplicationByMe(),
  });

  const handleDuplicate = async (id: number) => {
    const detail = await getApplicationDetail(id);
    if (detail) {
      sessionStorage.setItem("duplicatedFields", JSON.stringify(detail));
      router.push(`/dashboard/projects/addNew?duplicatedFrom=${id}`);
    } else {
      message.error("Impossible de dupliquer les données.");
    }
  };

  return (
    <>
      {/* Title */}
      <p className="standard-title">
        {intl.formatMessage({ id: 'salutation' })}, {user?.firstname} {user?.lastname}
        <span className="filet"></span>
      </p>

      {/* Project Section */}
      <div className="main-list main-title title-long align-items-center d-flex justify-content-between mb-4">
        <span className="d-block title fs-18 fs-md-20 mb-0 mb-md-2 mb-lg-0 w-100">
          {intl.formatMessage({ id: 'ApplicationList.title2' })}
        </span>

        <div className="d-flex w-100 justify-content-end justify-content-sm-end">
          <div className="d-flex flex-column flex-md-row align-items-end gap-2">
            {(role?.includes("ROLE_ADMIN")&& user?.isActiveAdmin) && (
              <Button
                type="primary"
                className="text-end w-fit-content"
                icon={<FileTextOutlined />}
                onClick={() => setIsExportModalOpen(true)}
              >
                {intl.formatMessage({ id: 'ApplicationList.button.export' })}
              </Button>
            )}
            <Button
              type="primary"
              icon={<PlusOutlined className="home-plusoutlined-icon" />}
              onClick={() => {
                if (!listApplicationByme || listApplicationByme.length === 0) {
                  router.push("/dashboard/projects/addNew");
                } else {
                  setOpenNewProjectModal(true);
                }
              }}

            >
              {intl.formatMessage({ id: 'ApplicationList.button.New' })}
            </Button>
          </div>
        </div>
      </div>

      {FilterAndArray}
      {role?.some((r) => ["ROLE_SUPERADMIN"].includes(r)) && (
        <GestionFooter />
      )}

      <AssignDemandeModal
        open={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        demande={selectedDemande}
      />

      {/* Voir Evaluation Modal for expert/comité */}
      <Modal
        maskClosable={true}
        closable={true}
        open={showVoirEvaluationModal}
        onCancel={() => setShowVoirEvaluationModal(false)}
        footer={null}
        centered
      >
        {isEvalLoading ? (
          <p>{intl.formatMessage({ id: "ApplicationList.complementModal.loading" })}</p>
        ) : isEvalError ? (
          <p>{intl.formatMessage({ id: "modalEvalOperator.error" })}</p>
        ) : !evaluationDetails ? (
          <p>{intl.formatMessage({ id: "modalEvalOperator.dataNotFound" })}</p>
        ) : (
          <div>
            <Title level={3}>
              {intl.formatMessage({ id: "modalEvalOperator.title" })}
            </Title>
            <Typography.Paragraph>
              <b>
                {intl.formatMessage({ id: "modalEvalOperator.date" })}
              </b> <br />
              {getFormattedDate(
                evaluationDetails.evaluationDate?.date,
                "DD/MM/YYYY"
              )}
            </Typography.Paragraph>
            <Typography.Paragraph>
              <b>{intl.formatMessage({ id: "modalEvalOperator.opinion" })}</b>
              <br /> {evaluationDetails.givingOpinion}
            </Typography.Paragraph>
            <Typography.Paragraph>
              <b>{intl.formatMessage({ id: "modalEvalOperator.decision" })}</b>
              <br />
              <div
                className="note-html mt-2"
                dangerouslySetInnerHTML={{ __html: evaluationDetails.note }}
              />
            </Typography.Paragraph>
            {evaluationDetails.documentPath && (
              <Typography.Paragraph>
                <Typography.Text
                  underline
                  strong
                  type="success"
                  role="button"
                  tabIndex={0}
                  className="cursor-pointer"
                  onClick={() =>
                    downloaddecisionDocument({
                      documentPath: evaluationDetails.documentPath,
                      documentFilename: evaluationDetails.documentFilename,
                    })
                  }
                >
                  {intl.formatMessage({ id: "modalEvalOperator.fileDecision" })}{" "}
                  {evaluationDetails.originFileName}
                </Typography.Text>
              </Typography.Paragraph>
            )}

          </div>
        )}
      </Modal>

      {/* Modal export */}
      <Modal open={isExportModalOpen} centered footer={null} maskClosable={true}
        closable={true}>
        <Title level={2}>
          {intl.formatMessage({ id: 'modalexport.title' })}
        </Title>
        <Text type="secondary">
          {intl.formatMessage({ id: 'modalexport.description' })}
        </Text>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button
            type="default"
            size="large"
            onClick={() => setIsExportModalOpen(false)}
          >
            {intl.formatMessage({ id: 'modalexport.button.reset' })}
          </Button>
          <Button
            type="primary"
            size="large"
            onClick={async () => {
              try {
                const csvBlob = await exportProjectListCSV({
                  filters: {
                    ...appliedFilters,
                    dateStart: appliedFilters.startDate
                      ? appliedFilters.startDate.format("YYYY-MM-DD")
                      : undefined,
                    dateEnd: appliedFilters.endDate
                      ? appliedFilters.endDate.format("YYYY-MM-DD")
                      : undefined,
                  },
                  orderBy: sorter.field,
                  direction: sorter.order,
                });
                setTimeout(() => {
                  const url = window.URL.createObjectURL(new Blob([csvBlob]));
                  const link = document.createElement("a");
                  link.href = url;
                  link.setAttribute("download", "export_demandes.csv");
                  document.body.appendChild(link);
                  link.click();
                  link.remove();

                  setIsExportModalOpen(false);
                }, 2000);
              } catch (error) {
                Modal.error({
                  title: intl.formatMessage({ id: 'modalexport.modalError.title' }),
                  content:
                    intl.formatMessage({ id: 'modalexport.modalError.content' }),
                });
              }
            }}
          >
            {intl.formatMessage({ id: 'modalexport.button.ok' })}
          </Button>
        </div>
      </Modal>

      {/* Modal add new project */}
      <Modal
        maskClosable={true}
        closable={true}
        open={openNewProjectModal}
        onCancel={() => {
          setOpenNewProjectModal(false);
          setDuplicate(false);
        }}
        footer={null}
        centered
      >
        <Title level={2}> {intl.formatMessage({ id: "newRequest.title" })}</Title>
        <p>{intl.formatMessage({ id: "newRequest.question" })}</p>
        {!duplicate && (
          <div className="d-flex justify-content-center gap-2">
            <Button
              type="primary"
              onClick={() => {
                setDuplicate(true);
              }}
            >
              {intl.formatMessage({ id: "newRequest.yes" })}
            </Button>
            <Button
              type="primary"
              onClick={() => {
                router.push(`/dashboard/projects/addNew`);
              }}
            >
              {intl.formatMessage({ id: "newRequest.no" })}
            </Button>
          </div>
        )}
        {duplicate && (
          <div className="mt-4">
            <Form.Item
              label={intl.formatMessage({ id: "newRequest.list" })}
              name="projectList"
              className="w-100"
            >
              <Select
                placeholder={intl.formatMessage({ id: "newRequest.request" })}
                allowClear
                showSearch
                loading={!listApplicationByme}
                optionFilterProp="children"
                onChange={(value) => setSelectedApplicationId(value)}
              >
                {listApplicationByme?.map((app: any) => (
                  <Select.Option key={app.id} value={app.id}>
                    {app.title}
                  </Select.Option>
                ))}
                1
              </Select>
            </Form.Item>
            <div className="d-flex justify-content-center mt-4">
              <Button
                type="primary"
                onClick={() => {
                  handleDuplicate(selectedApplicationId);
                }}
              >
                {intl.formatMessage({ id: "newRequest.boutton.duplicate" })}
              </Button>
            </div>
          </div>
        )}
      </Modal>

      <Modal
        maskClosable={true}
        closable={true}
        open={isTransmissionModalVisible}
        onCancel={() => {
          setIsTransmissionModalVisible(false);
          setTransmissionDate(null);
        }}
        confirmLoading={isPending}
        onOk={() => {
          if (selectedSwitchRecord && transmissionDate) {
            const formattedDate = transmissionDate.toISOString();

            confirmTransmission({
              id: selectedSwitchRecord.key,
              date: formattedDate,
            });

            setActivatedSwitchIds((prev) =>
              prev.includes(selectedSwitchRecord.key)
                ? prev
                : [...prev, selectedSwitchRecord.key]
            );
          } else {
            Modal.warning({
              title: intl.formatMessage({ id: 'transmissionModal.warning.title' }),
              content: intl.formatMessage({ id: 'transmissionModal.warning.content' }),
            });
          }
        }}
        okText={intl.formatMessage({ id: 'transmissionModal.ok' })}
        cancelText={intl.formatMessage({ id: 'transmissionModal.cancel' })}
      >
        <Typography.Title level={4}>
          {intl.formatMessage({ id: 'transmissionModal.title' })}
        </Typography.Title>
        <Typography.Paragraph>
          {intl.formatMessage({ id: 'transmissionModal.description' })}
          <br />
          <b>{intl.formatMessage({ id: 'transmissionModal.label.date' })}</b>
        </Typography.Paragraph>

        <DatePicker
          className="w-100 mt-2"
          value={transmissionDate}
          onChange={(date) => {
            if (date) {
              const updatedDate = date.hour(17).minute(0).second(0);
              setTransmissionDate(updatedDate);
            } else {
              setTransmissionDate(null);
            }
          }}
          format="DD/MM/YYYY"
          placeholder={intl.formatMessage({ id: 'transmissionModal.placeholder' })}
        />
      </Modal>

      <Modal
        maskClosable={true}
        closable={true}
        open={showDeleteModal}
        onCancel={() => setShowDeleteModal(false)}
        confirmLoading={pendingsuppressiondemande}
        onOk={() => {
          if (selectedDeleteRecord?.key) {
            deleteApplicationmutation(selectedDeleteRecord.key);
          }
        }}
        title={intl.formatMessage({ id: 'deleteModal.title' })}
        okText={intl.formatMessage({ id: 'deleteModal.confirm' })}
        okButtonProps={{ danger: true }}
        cancelText={intl.formatMessage({ id: 'deleteModal.cancel' })}
      >
        <p>{intl.formatMessage({ id: 'deleteModal.description' })}</p>
      </Modal>

    </>
  );
};

export default ProjectList;
