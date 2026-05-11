import jwtAxios from "@/Idev/services/axiosInstance";

export const getDocumentList = async (params: {
  nbPage?: number;
  itemsPerPage?: number;
  filters?: {
    filename: string;
    documentTypes: Array<string>;
    createdAt: string;
    description: string;
  };
  orderBy?: string;
  direction?: "ASC" | "DESC";
  applicationId?: number;
  cohortId?: number;
  activeTab: string;
}) => {
  const queryParams: any = {};

  if (params?.nbPage) queryParams.nbPage = params.nbPage;
  if (params?.itemsPerPage) queryParams.itemsPerPage = params.itemsPerPage;

  if (params?.filters) {
    if (params.filters.filename) {
      queryParams["search[filename]"] = params.filters.filename;
    }
    if (params.filters.documentTypes?.length > 0) {
      queryParams["search[documentTypeIds]"] = JSON.stringify(params.filters.documentTypes);
    }
    if (params.filters.createdAt) {
      queryParams["search[createdAt]"] = params.filters.createdAt;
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

  if (params?.activeTab === "2") {
    queryParams.documentSpaceType = "applicationDocuments";
    queryParams.applicationId = params.applicationId;
  } else {
    queryParams.documentSpaceType = "cohortDocuments";
    if (params.cohortId) queryParams.cohortId = params.cohortId;
    else if (params.applicationId) queryParams.applicationId = params.applicationId;
  }


  const response = await jwtAxios.get("/document/list", { params: queryParams });
  return response.data;
};


export const addDocument = async (
  data: { id?: string, type: string, description: string, file: File, type_upload: string }
) => {
  const formData = new FormData();
  data.id && formData.append("id", data.id);
  formData.append("type", data.type);
  formData.append("description", data.description);
  formData.append("type_upload", data.type_upload);
  formData.append("document", data.file);

  const response = await jwtAxios.post(`/document/upload-file`, formData, {
    headers: {
      "Content-Type": "multipart/form-data",
    },
  });

  return response.data;
};

export const deleteDocument = async (id: any) => {
  const response = await jwtAxios.delete("/document/delete", {
    params: {
      idDocument: id
    }
  });
  return response.data;
}


export const downloadAllDocument = async (
  id?: any,
  cohorteId?: number,
  activeTab?: string,
  filters?: any
) => {
  const queryParams: any = {};


  if (activeTab === "2") {

    queryParams.applicationId = cohorteId;
    queryParams.documentSpaceType = "applicationDocuments";
  } else {

    queryParams.documentSpaceType = "cohortDocuments";
    if (cohorteId) queryParams.cohortId = cohorteId;
  }


  // Ajout des filtres
  if (filters) {
    if (filters.filename) {
      queryParams["search[filename]"] = filters.filename;
    }
    if (filters.documentTypes && filters.documentTypes.length > 0) {
      queryParams["search[documentTypeIds]"] = JSON.stringify(filters.documentTypes);
    }
    if (filters.createdAt) {
      queryParams["search[createdAt]"] = filters.createdAt;
    }
    if (filters.description) {
      queryParams["search[description]"] = filters.description;
    }
  }

  const response = await jwtAxios.get("/document/download-all", {
    params: queryParams,
    responseType: "blob",
  });

  const contentDisposition = response.headers["content-disposition"];
  const filenameMatch = contentDisposition?.match(/filename="?([^"]+)"?/);
  const filename = filenameMatch?.[1] || "documents.zip";


  const url = window.URL.createObjectURL(new Blob([response.data]));
  const link = document.createElement("a");
  link.href = url;
  link.setAttribute("download", filename);
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
  return;
};
