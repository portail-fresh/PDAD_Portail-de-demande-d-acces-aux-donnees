import jwtAxios from "@/Idev/services/axiosInstance";

interface AdminPayload {
  email: string;
  firstname: string;
  lastname: string;
  cohortIds: Array<string>;
}

export const getAdminList = async (params?: {
  compact?: boolean;
  nbPage?: number;
  itemsPerPage?: number;
  filters?: {
    firstname?: string;
    lastname?: string;
    email?: string
    cohortIds?: Array<string>;
  };
  orderBy?: string;
  direction?: "ASC" | "DESC";
}) => {
  const queryParams: any = {};
  if (params?.compact) queryParams.compact = params.compact;
  if (params?.nbPage) queryParams.nbPage = params.nbPage;
  if (params?.itemsPerPage) queryParams.itemsPerPage = params.itemsPerPage;
  if (params?.filters) {
    if (params.filters.firstname) {
      queryParams["search[firstname]"] = params.filters.firstname;
    }
    if (params.filters.lastname) {
      queryParams["search[lastname]"] = params.filters.lastname;
    }
    if (params.filters.email) {
      queryParams["search[email]"] = params.filters.email;
    }

    if (params.filters.cohortIds && params.filters.cohortIds.length > 0) {
      queryParams["search[dbIds]"] = JSON.stringify(params.filters.cohortIds);
    }
  }
  if (params?.orderBy) {
    queryParams.orderBy = params.orderBy;
  }
  if (params?.direction) {
    queryParams.direction = params.direction;
  }
  const response = await jwtAxios.get("/administrator/list", {
    params: queryParams,
  });
  const { data, pagination } = response.data;

  return {
    items: data,
    pagination,
  };
};


export const getAdminListcompact = async (params?: {
  compact?: boolean;
  nbPage?: number;
  itemsPerPage?: number;
  filters?: {
    firstname?: string;
    lastname?: string;
    email?: string
    cohortIds?: Array<string>;
  };
  orderBy?: string;
  direction?: "ASC" | "DESC";
}) => {
  const queryParams: any = {};
  if (params?.compact) queryParams.compact = params.compact;
  if (params?.nbPage) queryParams.nbPage = params.nbPage;
  if (params?.itemsPerPage) queryParams.itemsPerPage = params.itemsPerPage;
  if (params?.filters) {
    if (params.filters.firstname) {
      queryParams["search[firstname]"] = params.filters.firstname;
    }
    if (params.filters.lastname) {
      queryParams["search[lastname]"] = params.filters.lastname;
    }
    if (params.filters.email) {
      queryParams["search[email]"] = params.filters.email;
    }

    if (params.filters.cohortIds && params.filters.cohortIds.length > 0) {
      queryParams["search[dbIds]"] = JSON.stringify(params.filters.cohortIds);
    }
  }
  if (params?.orderBy) {
    queryParams.orderBy = params.orderBy;
  }
  if (params?.direction) {
    queryParams.direction = params.direction;
  }
  const response = await jwtAxios.get("/administrator/list", {
    params: queryParams,
  });

  return response.data;
};
export const validateResearcherAccount = async (id: any) => {
  const response = await jwtAxios.post(
    `/administrator/validate-researcher-account/${id}`
  );
  return response.data;
};

export const archiveAdministrator = async (id: number | string) => {
  const response = await jwtAxios.post(`/administrator/${id}/archive`);
  return response.data;
};

export const addAdministrator = async (data: AdminPayload) => {
  const response = await jwtAxios.post("/administrator/upsert", data);
  return response.data;
};

export const editAdministrator = async (id: number, data: AdminPayload) => {
  const response = await jwtAxios.post(`/administrator/upsert?id=${id}`, data);
  return response.data;
};

export const sendComplementRequest = async ({
  id,
  text,
}: {
  id: string;
  text: string;
}) => {
  const formData = new FormData();
  formData.append("text", text);

  const response = await jwtAxios.post(
    `/application/${id}/request-complement`,
    formData,
    {
      headers: {
        "Content-Type": "multipart/form-data",
      },
    }
  );
  return response.data;
};

export const getUsersList = async (params?: {
  compact?: boolean;
  nbPage?: number;
  itemsPerPage?: number;
  filters?: {
    firstname?: string;
    lastname?: string;
    email?: string
    cohortId?: Array<string>;
  };
  orderBy?: string;
  direction?: "ASC" | "DESC";
}) => {
  const queryParams: any = {};
  if (params?.compact) queryParams.compact = params.compact;
  if (params?.nbPage) queryParams.nbPage = params.nbPage;
  if (params?.itemsPerPage) queryParams.itemsPerPage = params.itemsPerPage;
  if (params?.filters) {
    if (params.filters.firstname) {
      queryParams["search[firstname]"] = params.filters.firstname;
    }
    if (params.filters.lastname) {
      queryParams["search[lastname]"] = params.filters.lastname;
    }
    if (params.filters.email) {
      queryParams["search[email]"] = params.filters.email;
    }

    if (params.filters.cohortId && params.filters.cohortId.length > 0) {
      queryParams["search[cohortId]"] = JSON.stringify(params.filters.cohortId);
    }
  }
  if (params?.orderBy) {
    queryParams.orderBy = params.orderBy;
  }
  if (params?.direction) {
    queryParams.direction = params.direction;
  }
  const response = await jwtAxios.get("/users/list", {
    params: queryParams,
  });
  const { data, pagination } = response.data;

  return {
    items: data,
    pagination,
  };
};
