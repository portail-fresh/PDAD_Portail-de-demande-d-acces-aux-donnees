import jwtAxios from "@/Idev/services/axiosInstance";

export interface ContactPayload {
  email: string;
  subject: string;
  content: string;
  captchaToken: string;
  firstName: string;
  lastName: string;
}



export const getUserInfo = async () => {
  const response = await jwtAxios.get('/user-infos');
  return response.data;
};

export const getListResearcher = async (params?: {
  nbPage?: number;
  itemsPerPage?: number;
  filters?: {
    firstname?: string;
    lastname?: string,
    email?: string
  };
}) => {
  const queryParams: any = {};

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
  }
  const response = await jwtAxios.get('/researcher/list', { params: queryParams });
  return response.data;
};

export const getOperatorList = async (params?: {
  cohortId?: number; 
  nbPage?: number;
  itemsPerPage?: number;
  filters?: {
    firstname?: string;
    lastname?: string,
    email?: string,
    committeesIds?: number[];
    affiliatedStructuresIds?: number[];
  };
  orderBy?: string;
  direction?: "ASC" | "DESC";
  compact?: boolean
}) => {
  const queryParams: any = {};
  if (params?.cohortId) queryParams.cohortId = params.cohortId;
  if (params?.nbPage) queryParams.nbPage = params.nbPage;
  if (params?.itemsPerPage) queryParams.itemsPerPage = params.itemsPerPage;
  if (params?.compact) queryParams.compact = params.compact;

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
    if (Array.isArray(params.filters.committeesIds) && params.filters.committeesIds.length > 0) {
      queryParams["search[committeesIds]"] = JSON.stringify(params.filters.committeesIds);
    }
    if (Array.isArray(params.filters.affiliatedStructuresIds) && params.filters.affiliatedStructuresIds.length > 0) {
      queryParams["search[affiliatedStructuresIds]"] = JSON.stringify(params.filters.affiliatedStructuresIds);
    }
  }

  if (params?.orderBy) {
    queryParams.orderBy = params.orderBy;
  }
  if (params?.direction) {
    queryParams.direction = params.direction;
  }

  const response = await jwtAxios.get("/operator/list", { params: queryParams });

  return response.data;
};

export const getAffiliatedStructures = async () => {
  return await jwtAxios.get("/affiliated-structure/list", { params: { compact: true } });
};

export const addOperator = async (data: any) => {
  return await jwtAxios.post("/operator/upsert", data);
};

export const updateOperator = async (id: any, data: any) => {
  return await jwtAxios.post(`/operator/upsert?id=${id}`, data);
}

export const deleteOperator = async (id: any) => {
  return await jwtAxios.post(`/operator/${id}/archive`);
}

export const affectIntoComite = async (id: any, data: any) => {
  return await jwtAxios.post(`/operator/${id}/affect-to-committee`, data);
}

export const updateUser = async (
  data: {
    firstname: string;
    lastname: string;
    position?: string;
    phoneNumber?: string;
    email: string;
    address?: string;
    institution?: string;
    laboratory?: string;
    orcidNumber?: string;
    affiliatedStructureIds?: Array<string>;
  }
) => {  
  const response = await jwtAxios.post('/update-account', data);
  return response.data;
};

export const validateEmail = async (token: string) => {
  const payload = { token }
  const response = await jwtAxios.get('/validate-email', {params: payload});
  return response.data;
};


export const sendToContact = async (data: ContactPayload) => {
  const res = await jwtAxios.post("/contact/add", data);
  return res.data;
};