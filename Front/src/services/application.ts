import jwtAxios from "@/Idev/services/axiosInstance";

interface AddCommentPayload {
  applicationId: number;
  reference: string;
  fieldType?: string;
  fieldValue: string;
}

export const doiData = async (data: any) => {
  const response = await jwtAxios.post(`/application/doi`, data);
  return response.data;
}

export const transformJson = async (userId: any) => {
  const response = await jwtAxios.get('/transform-json', {
    params: { userId },
  });
  return response.data;
};

export const addAppliaction = async (formdata: FormData) => {
  const response = await jwtAxios.post(`/application/upsert`, formdata);
  return response.data;
}

export const sendComments = async (applicationId: number) => {
  const response = await jwtAxios.post(
    `/application/send-comments`,
    null,
    {
      params: { applicationId },
    }
  );
  return response.data;
};

export const applicationDetails = async (id: any) => {
  const response = await jwtAxios.get(`/application/${id}/detail`);
  return response.data;
};

export const addFieldComment = async (formData: FormData) => {
  const response = await jwtAxios.post(
    "/application/comment/add",
    formData,
    {
      headers: {
        "Content-Type": "multipart/form-data",
      },
    }
  );
  return response.data;
};

export const resolveFieldComments = async ({
  applicationId,
  reference,
}: {
  applicationId: number;
  reference: string;
}) => {
  return jwtAxios.post(`/application/${applicationId}/comment/resolve`, null, {
    params: {
      reference,
    },
  });
};


export const sendMessageApi = async ({
  applicationId,
  formData,
  profileId,
}: {
  applicationId: string | number;
  formData: FormData;
  profileId: number | string;
}) => {

  formData.append("profileId", profileId.toString());
  return jwtAxios.post(`/application/${applicationId}/messages`, formData, {
    headers: {
      "Content-Type": "multipart/form-data",
    },
  });
};

export const getMessagesByApplicationId = async (applicationId: number | string, profileId: any) => {
  const response = await jwtAxios.get(`/application/${applicationId}/messages`, {
    params: { profileId },
  });
  return response.data;
};

export const readMessages = async (applicationId: number | string, profileId: number | string) => {
  const response = await jwtAxios.post(`/message/resolve-notification`, null, {
    params: {
      profileId: Number(profileId),
      applicationId: Number(applicationId),
    },
  });
  return response.data;
};
