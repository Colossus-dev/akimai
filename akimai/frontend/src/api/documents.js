import client from './client';

export const listDocuments = (params) => client.get('/documents', { params }).then((r) => r.data);
export const getDocument = (id) => client.get(`/documents/${id}`).then((r) => r.data);
export const createDocument = (formData, onProgress) =>
  client.post('/documents', formData, {
    headers: { 'Content-Type': 'multipart/form-data' },
    onUploadProgress: (e) => onProgress?.(Math.round((e.loaded * 100) / (e.total || 1))),
  }).then((r) => r.data.data);
export const addVersion = (id, file) => {
  const fd = new FormData();
  fd.append('file', file);
  return client.post(`/documents/${id}/files`, fd, { headers: { 'Content-Type': 'multipart/form-data' } });
};
export const recognize = (id) => client.post(`/documents/${id}/recognize`).then((r) => r.data);
export const suggestRoute = (id, refresh = false) => client.post(`/documents/${id}/route`, { refresh }).then((r) => r.data);
export const registerDocument = (id, body) => client.post(`/documents/${id}/register`, body).then((r) => r.data.data);

/** Скачивание через blob: заголовок Authorization нельзя передать обычной ссылкой. */
export async function downloadFile(docId, file) {
  const r = await client.get(`/documents/${docId}/files/${file.id}/download`, { responseType: 'blob' });
  const url = URL.createObjectURL(r.data);
  const a = document.createElement('a');
  a.href = url;
  a.download = file.original_name;
  a.click();
  URL.revokeObjectURL(url);
}
