import jwtAxios from "@/Idev/services/axiosInstance";

export const getComiteList = async (params?: {
  cohortId?: number;
  nbPage?: number;
  itemsPerPage?: number;
  orderBy?: string;
  direction?: "ASC" | "DESC";
  filters?: {
    name?: string;
    description?: string;
    userIds?: number[];
  };
  compact? : boolean
}) => {
  const queryParams: Record<string, any> = {};
  if (params?.cohortId) {
      queryParams.cohortId = params.cohortId;
  }
  if (params?.compact) {
      queryParams.compact = params.compact;
  }
  if (params?.nbPage) {
    queryParams.nbPage = params.nbPage;
  }

  if (params?.itemsPerPage) {
    queryParams.itemsPerPage = params.itemsPerPage;
  }

  const filters = params?.filters;

  if (filters) {
    if (filters.name) {
      queryParams["search[name]"] = filters.name;
    }

    if (filters.description) {
      queryParams["search[description]"] = filters.description;
    }

    if (Array.isArray(filters.userIds) && filters.userIds.length > 0) {
      queryParams["search[userIds]"] = JSON.stringify(filters.userIds);
    }
  }

  const response = await jwtAxios.get("/committee/list", { params: queryParams });

  return response.data;
};

export const addComite = async (data: any,cohortId:number) => {
  return await jwtAxios.post(`/committee/upsert?cohortId=${cohortId}`, data);
};

export const updateComite = async (id: any, data: any) => {
  return await jwtAxios.post(`/committee/upsert?id=${id}`, data);
}

export const affectToComite = async (id: any, data: any) => {
  return await jwtAxios.post(`/committee/${id}/affect-operators`, data);
}

export const deletComite = async (id: any) => {
  return await jwtAxios.delete(`/committee/${id}/delete`);
}
