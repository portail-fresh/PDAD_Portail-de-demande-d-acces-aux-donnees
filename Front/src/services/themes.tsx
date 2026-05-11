import jwtAxios from "@/Idev/services/axiosInstance";

export const getThemeList = async (params?: {
  cohortId?: number;
  databaseId?: number;
  nbPage?: number;
  itemsPerPage?: number;
  filters?: { name?: string; description?: string };
  orderBy?: string;
  direction?: "ASC" | "DESC";
  compact?: boolean;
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

  const response = await jwtAxios.get("/theme/list", { params: queryParams });
  return response.data;
};

export const addTheme = async (data: Theme) => {
  const response = await jwtAxios.post('/theme/upsert', data);
  return response.data;
}

export const updateTheme = async (id: any, data: Theme) => {
  const response = await jwtAxios.post(`/theme/upsert?id=${id}`, data);
  return response.data;
}

export const deleteTheme = async (id: any) => {
  const response = await jwtAxios.delete(`/theme/${id}/delete`);
  return response.data;
}
