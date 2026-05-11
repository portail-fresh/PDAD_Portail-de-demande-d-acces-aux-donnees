import jwtAxios from "@/Idev/services/axiosInstance";
import dayjs from "dayjs";
interface EligibilityPayload {
  is_eligible: boolean;
  note: string;
}

export const postEligibilityDecision = async (
  id: string,
  data: EligibilityPayload
) => {
  const response = await jwtAxios.post(`/application/${id}/eligibility`, data);
  return response.data;
};

export const sendToEvaluation = async (id: string) => {
  const response = await jwtAxios.post(`/application/${id}/send-to-evaluation`);
  return response.data;
};

export const postDecision = async (id: string, data: FormData) => {
  return await jwtAxios.post(`/application/${id}/decision`, data, {
    headers: { "Content-Type": "multipart/form-data" },
  });
};

export const assignApplication = async (
  id: string,
  payload: { userIds: number[]; committeeIds: number[] }
) => {
  const response = await jwtAxios.post(
    `/application/${id}/assignment`,
    payload,
    {
      headers: {
        "Content-Type": "application/json",
      },
    }
  );

  return response.data;
};

export const getProjectList = async (params?: {
  nbPage?: number;
  itemsPerPage?: number;
  filters?: {
    title?: string;
    cohortes?: string;
    databaseIds?: number[];
    acronym?: string;
    status?: number[];
    dateStart?: string;
    dateEnd?: string;
    theme?: number[];
    initiator?: string;
    lastModified?: string;
    updatedAtStart?: string;
    updatedAtEnd?: string;
  };
  orderBy?: string;
  direction?: "ASC" | "DESC";
}) => {
  const queryParams: any = {
    nbPage: params?.nbPage ?? 1,
    itemsPerPage: params?.itemsPerPage ?? 10,
    orderBy: params?.orderBy ?? "createdAt",
    direction: params?.direction ?? "DESC",
    compact: false,
  };

  const filters = params?.filters || {};

  const searchMappings: Record<string, any> = {
    "search[projectName]": filters.title,
    "search[cohortName]": filters.cohortes,
    "search[databaseIds]": filters.databaseIds?.length ? JSON.stringify(filters.databaseIds) : undefined,
    "search[acronym]": filters.acronym,
    "search[status]": filters.status?.length ? JSON.stringify(filters.status) : undefined,
    "search[dateStart]": filters.dateStart,
    "search[dateEnd]": filters.dateEnd,
    "search[themeIds]": filters.theme?.length ? JSON.stringify(filters.theme) : undefined,
    "search[fullName]": filters.initiator,
    "search[updatedAt]": filters.lastModified ? dayjs(filters.lastModified).format("YYYY-MM-DD") : undefined,
    "search[updatedAtStart]": filters.updatedAtStart ? dayjs(filters.updatedAtStart).format("YYYY-MM-DD") : undefined,
    "search[updatedAtEnd]": filters.updatedAtEnd ? dayjs(filters.updatedAtEnd).format("YYYY-MM-DD") : undefined,

  };

  for (const [key, value] of Object.entries(searchMappings)) {
    if (value !== undefined) {
      queryParams[key] = value;
    }
  }

  const response = await jwtAxios.get("/application/list", {
    params: queryParams,
  });

  return {
    pagination: response.data.pagination,
    data: response.data.data,
  };
};
export const deleteApplication = async (id: string) => {
  const response = await jwtAxios.delete(`/application/${id}/delete`);
  return response.data;
};


export const getListApplicationByMe = async () => {
  const response = await jwtAxios.get(`/application/my-list`);
  return response.data;
};


export const getStepList = async (applicationId: any) => {
  const response = await jwtAxios.get(`/application/steps`, {
    params: applicationId ? { id: applicationId } : undefined,
  });
  return response.data;
};

export const getAllSteps = async () => {
  const response = await jwtAxios.get(`/application/steps`);
  return response.data;
};

export const evaluateApplication = async (id: string, formData: FormData) => {
  const response = await jwtAxios.post(
    `/application/${id}/evaluation`,
    formData,
    {
      headers: {
        "Content-Type": "multipart/form-data",
      },
    }
  );
  return response.data;
};

export const getApplicationDecisionDetails = async (id: string) => {
  const response = await jwtAxios.get(`/application/${id}/decision/details`);
  return response.data;
};

export const getLastComplement = async (applicationId: string) => {
  const res = await jwtAxios.get(`/application/${applicationId}/last-complement`);
  return res.data.data;
};

export const getApplicationEvaluationDetails = async (applicationId: string | number) => {
  const response = await jwtAxios.get(`/application/${applicationId}/evaluation/details`);
  return response.data;
};

export const exportProjectListCSV = async (params?: {
  filters?: {
    title?: string;
    cohortes?: string;
    databaseIds?: number[];
    acronym?: string;
    status?: number[];
    dateStart?: string;
    dateEnd?: string;
    theme?: number[];
    initiator?: string;
  };
  orderBy?: string;
  direction?: "ASC" | "DESC";
}) => {
  const queryParams: any = {
    orderBy: params?.orderBy ?? "createdAt",
    direction: params?.direction ?? "DESC",
    compact: false,
  };

  const filters = params?.filters || {};

  const filterMap: Record<string, any> = {
    "search[projectName]": filters.title,
    "search[cohortName]": filters.cohortes,
    "search[acronym]": filters.acronym,
    "search[dateStart]": filters.dateStart,
    "search[dateEnd]": filters.dateEnd,
    "search[fullName]": filters.initiator,
  };

  for (const [key, value] of Object.entries(filterMap)) {
    if (value) queryParams[key] = value;
  }

  if (filters.status?.length) {
    queryParams["search[status]"] = JSON.stringify(filters.status);
  }
  if (filters.databaseIds?.length) {
    queryParams["search[databaseIds]"] = JSON.stringify(filters.databaseIds);
  }
  if (filters.theme?.length) {
    queryParams["search[themeIds]"] = JSON.stringify(filters.theme);
  }

  const response = await jwtAxios.get("/application/export-csv", {
    params: queryParams,
    responseType: "blob",
  });

  return response.data;
};

export const getCommitteeEvaluations = async (applicationId: string) => {
  const response = await jwtAxios.get("/application/evaluation-list", {
    params: {
      id: applicationId,
      orderBy: "createdAt",
      direction: "ASC",
    },
  });
  return response.data;
};

export const getComplementsByApplicationId = async (applicationId: string) => {
  const response = await jwtAxios.get("/application/complement-list", {
    params: {
      id: applicationId,
      orderBy: "createdAt",
      direction: "ASC",
    },
  });
  return response.data;
};


export const exportApplicationPDF = async (id: number) => {
  const response = await jwtAxios.get(`/application/${id}/export-pdf`);
  return response;
};

export const getApplicationDetail = async (id: number) => {
  const res = await jwtAxios.get(`/application/${id}/detail`);
  return res.data;
};


export const confirmDataTransmission = (id: string, transmitDate: string) => {
  return jwtAxios.post(`/applications/${id}/confirm-data-transmission`, {
    transmitteDataAt: transmitDate,
  });
};

export const getApplicationStatus = async () => {
  const response = await jwtAxios.get('/applicationStatus/list');
  return response.data;
};
