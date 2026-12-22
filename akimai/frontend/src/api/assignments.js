import client from './client';

export const listAssignments = (params) => client.get('/assignments', { params }).then((r) => r.data);
export const getAssignment = (id) => client.get(`/assignments/${id}`).then((r) => r.data.data);
export const createAssignment = (body) => client.post('/assignments', body).then((r) => r.data.data);
export const updateAssignment = (id, body) => client.patch(`/assignments/${id}`, body).then((r) => r.data.data);
export const addComment = (id, body) => client.post(`/assignments/${id}/comments`, { body }).then((r) => r.data);
