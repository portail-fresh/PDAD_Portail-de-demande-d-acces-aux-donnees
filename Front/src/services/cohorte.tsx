import jwtAxios from "@/Idev/services/axiosInstance";

export const getCohortList = async (
  compact: boolean = false,
  nbPage = 1,
  itemsPerPage = 9,
  filters: {
    name?: string;
    isArchived?: boolean;
    userIds?: number[];
    themeIds?: number[];
    databaseId?: any
  } = {},
  myCohorts = false,
) => {
  const params: any = {
    nbPage,
    itemsPerPage,

  };
  if (compact) { params.compact = true; }

  if (filters.name) {
    params["search[name]"] = filters.name;
  }

  if (filters.userIds && filters.userIds.length > 0) {
    params["search[userIds]"] = JSON.stringify(filters.userIds);
  }
  if (filters.themeIds && filters.themeIds.length > 0) {
    params["search[themeIds]"] = JSON.stringify(filters.themeIds);
  }
  if (filters.databaseId !== undefined && filters.databaseId !== null) {
    params["search[databaseId]"] = Array.isArray(filters.databaseId)
      ? filters.databaseId[0]
      : filters.databaseId;
  }

  if (filters.isArchived !== undefined) {
    params["search[isArchived]"] = filters.isArchived;
  }
  if (myCohorts) {
    params.myCohorts = true;
  }

  const response = await jwtAxios.get("/cohort/list", { params });
  return response.data;
};

export const getCohortListcompact = async (
  compact: boolean = false,
  nbPage = 1,
  itemsPerPage = 100,
  filters: {
    name?: string;
    isArchived?: boolean;
    userIds?: number[];
    themeIds?: number[];
  } = {}
) => {
  const params: any = {
    nbPage,
    itemsPerPage,

  };
  if (compact) { params.compact = true; }

  if (filters.name) {
    params["search[name]"] = filters.name;
  }

  if (filters.userIds && filters.userIds.length > 0) {
    params["search[userIds]"] = JSON.stringify(filters.userIds);
  }
  if (filters.themeIds && filters.themeIds.length > 0) {
    params["search[themeIds]"] = JSON.stringify(filters.themeIds);
  }

  if (filters.isArchived !== undefined) {
    params["search[isArchived]"] = filters.isArchived;
  }

  const response = await jwtAxios.get("/cohort/list", { params });
  return response.data;
};

export const addCohort = async (data: FormData) => {
  const response = await jwtAxios.post("/cohort/upsert", data, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return response.data;
};

export const updateCohort = async (id: any, data: FormData) => {
  const response = await jwtAxios.post(`/cohort/upsert?id=${id}`, data, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return response.data;
};


export const assignAdmin = async (data: {
  userIds: number[];
  cohortIds: number[];
  assignmentType: string;
  firstname?: string;
  lastname?: string;
  email?: string;
}) => {
  const response = await jwtAxios.post(`/cohort/assign-admin`, data);
  return response.data;
};

export const deleteCohort = async (id: any) => {
  const response = await jwtAxios.delete(`/cohort/${id}/delete`);
  return response.data;
};



export const getDataBase = async (params?: {
  compact?: boolean;
}) => {
  const queryParams: any = {};
  if (params?.compact) queryParams.compact = params.compact;

  const response = await jwtAxios.get("/database/list", { params: queryParams });
  return response.data;
};

export const getCohortById = async (id: number | string) => {
  const config = !localStorage.getItem('token')
    ? { headers: { requiresAuth: false } }
    : {};

  const { data } = await jwtAxios.get(`/cohort/${id}/detail`, config);
  return data;
};