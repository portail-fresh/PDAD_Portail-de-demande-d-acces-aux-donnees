import jwtAxios from "@/Idev/services/axiosInstance";

export interface DataCategoryFilters {
  name?: string;
  description?: string;
  userIds?: string;
  orderBy?: string;
  direction?: "ASC" | "DESC";
  nbPage?: number;
  itemsPerPage?: number;
  compact?: boolean;
}

export const getCatList = async (params?: {
  cohortId?: number;
  databaseId?: number;
  nbPage?: number;
  itemsPerPage?: number;
  filters?: { name?: string; description?: string };
  orderBy?: string;
  direction?: "ASC" | "DESC";
  compact?: boolean
}) => {
  const queryParams: any = {};
  if (params?.cohortId) queryParams.cohortId = params.cohortId;
  if (params?.databaseId) queryParams.databaseId = params.databaseId;

  if (params?.nbPage) queryParams.nbPage = params.nbPage;
  if (params?.itemsPerPage) queryParams.itemsPerPage = params.itemsPerPage;
  if (params?.compact) queryParams.compact = params.compact;

  if (params?.filters) {
    if (params.filters.name) {
      queryParams["search[name]"] = params.filters.name;
    }
    if (params.filters.description) {
      queryParams["search[description]"] = params.filters.description;
    }
  }

  if (params?.orderBy) {
    queryParams.orderBy = params.orderBy;
  }
  if (params?.direction) {
    queryParams.direction = params.direction;
  }

  const response = await jwtAxios.get("/data-category/list", { params: queryParams });
  return response.data;
};

export const addCategorie = async (data: Theme) => {
  const response = await jwtAxios.post('/data-category/upsert', data);
  return response.data;
}

export const updateCategorie = async (id: any, data: Theme) => {
  const response = await jwtAxios.post(`/data-category/upsert?id=${id}`, data);
  return response.data;
}

export const archiveCategorie = async (id: number) => {
  const response = await jwtAxios.post(`/data-category/${id}/archive`);
  return response.data;
};
