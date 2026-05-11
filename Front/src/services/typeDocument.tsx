import jwtAxios from "@/Idev/services/axiosInstance";

interface Document {
  id?: string;
  label: string;
  description: string;
}

export const getTypeDocumentList = async (params?: {
  cohortId?: number;
  nbPage?: number;
  itemsPerPage?: number;
  filters?: { label?: string; description?: string };
  orderBy?: string;
  direction?: "ASC" | "DESC";
  compact? : boolean;
  allDocumentTypes? : boolean;
}) => {
  const queryParams: any = {};
  if (params?.cohortId) queryParams.cohortId = params.cohortId;
  if (params?.nbPage) queryParams.nbPage = params.nbPage;
  if (params?.itemsPerPage) queryParams.itemsPerPage = params.itemsPerPage;
  if (params?.compact) {queryParams.compact = params.compact;}
  if (params?.allDocumentTypes) {queryParams.allDocumentTypes = params.allDocumentTypes;}

  if (params?.filters) {
    if (params.filters.label) {
      queryParams["search[label]"] = params.filters.label;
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

  const response = await jwtAxios.get("/type-documents/list", { params: queryParams } );
  return response.data;
};

export const addTypeDocument = async (data: Document) => {
  const response = await jwtAxios.post('/type-documents/upsert', data);
  return response.data;
}

export const updateTypeDocument = async (id: any, data: Document) => {
  const response = await jwtAxios.post(`/type-documents/upsert?id=${id}`, data);
  return response.data;
}

export const deleteTypeDocument = async (id: any) => {
  const response = await jwtAxios.delete(`/type-documents/${id}/delete`);
  return response.data;
}