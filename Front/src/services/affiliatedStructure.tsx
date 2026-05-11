import jwtAxios from '@/Idev/services/axiosInstance';

interface GetStructureParams {
    nbPage: number;
    itemsPerPage: number;
    orderBy?: string;
    direction?: "ASC" | "DESC";
    filters?: {
      designation?: string;
      description?: string;
    };
  }
  
  export const getStructureList = async ({
    nbPage,
    itemsPerPage,
    orderBy,
    direction,
    filters,
  }: GetStructureParams) => {
    const params: any = {
      nbPage,
      itemsPerPage,
      orderBy,
      direction,
      compact: false
    };
  
    if (filters?.designation || filters?.description) {
      params.search = {};
      if (filters.designation) {
        params.search["designation"] = filters.designation;
      }
      if (filters.description) {
        params.search["description"] = filters.description;
      }
    }

    const response = await jwtAxios.get("/affiliated-structure/list", {
      params,
    });

    return {
      data: response.data.data,
      total: response.data.pagination?.totalItems || 0,
    };
  };

  export const upsertStructure = async (
    payload: { designation: string; description: string },
    id?: number
  ) => {
    const params = id ? { id } : {};
    const response = await jwtAxios.post(
      "/affiliated-structure/upsert",
      payload,
      { params }
    );
    return response.data;
  };

  export const archiveStructure = async (id: number) => {
    const response = await jwtAxios.post(`/affiliated-structure/archive/${id}`);
    return response.data;
  };