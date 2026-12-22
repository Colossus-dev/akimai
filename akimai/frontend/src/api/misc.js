import client from './client';

export const getLookups = () => client.get('/lookups').then((r) => r.data);
export const search = (params) => client.get('/search', { params }).then((r) => r.data);
export const getSummary = () => client.get('/analytics/summary').then((r) => r.data);
export const getNotifications = () => client.get('/notifications').then((r) => r.data);
export const readNotifications = () => client.post('/notifications/read');
export const listAudit = (params) => client.get('/audit', { params }).then((r) => r.data);
export const listUsers = (params) => client.get('/admin/users', { params }).then((r) => r.data);
export const createUser = (body) => client.post('/admin/users', body).then((r) => r.data.data);
export const updateUser = (id, body) => client.patch(`/admin/users/${id}`, body).then((r) => r.data.data);
export const getSystem = () => client.get('/admin/system').then((r) => r.data);

export async function exportAssignmentsCsv() {
  const r = await client.get('/analytics/export/assignments', { responseType: 'blob' });
  const url = URL.createObjectURL(r.data);
  const a = document.createElement('a');
  a.href = url;
  a.download = `poruchenia-${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  URL.revokeObjectURL(url);
}
