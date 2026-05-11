import jwtAxios from "@/Idev/services/axiosInstance";
export type ViewResult = {
  blobUrl: string;
  mimeType: string;
};

export const downloadDocument = async (doc: {
  filePath: string;
  originFileName?: string;
  filename?: string;
  filenamePath?: string;
}) => {
  const response = await jwtAxios.get(doc.filePath, {baseURL: process.env.NEXT_API_URL_PUBLIC,
    responseType: 'blob', 
    headers: {
      Authorization: `Bearer ${localStorage.getItem("token")}`,
    },
  });

  const blob = new Blob([response.data]);
  const url = window.URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = doc.originFileName || doc.filename || 'download';
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
};


export const downloadmessageDocument = async (doc: {
  filenamePath: string;
  filePath?: string;
  originFileName?: string;
  filename?: string;
}) => {
  const response = await jwtAxios.get(doc.filenamePath, {
    responseType: 'blob', baseURL: process.env.NEXT_API_URL_PUBLIC,
    headers: {
      Authorization: `Bearer ${localStorage.getItem("token")}`,
    },
  });

  const blob = new Blob([response.data]);
  const url = window.URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = doc.originFileName || doc.filename || 'download';
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
};

export const downloaddecisionDocument = async (doc: {
  documentPath: string;
  filePath?: string;
  originFileName?: string;
  filename?: string;
  documentFilename?: string;
}) => {
  const response = await jwtAxios.get(doc.documentPath, {
    responseType: 'blob', baseURL: process.env.NEXT_API_URL_PUBLIC,
    headers: {
      Authorization: `Bearer ${localStorage.getItem("token")}`,
    },
  });

  const blob = new Blob([response.data]);
  const url = window.URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = doc.originFileName || doc.filename || doc.documentFilename || 'download';
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
};


export const viewDocument = async (filePath: string): Promise<ViewResult> => {
  const response = await jwtAxios.get(`${filePath}?mode=view`, {
    responseType: 'blob',baseURL: process.env.NEXT_API_URL_PUBLIC,
    headers: {
      Authorization: `Bearer ${localStorage.getItem("token")}`,
    },
  });

  const mimeType =
    response.headers['content-type'] || 'application/octet-stream';

  const blob = new Blob([response.data], { type: mimeType });
  const blobUrl = URL.createObjectURL(blob);

  return { blobUrl, mimeType };
};