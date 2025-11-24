import api from './api';

export const publicationService = {
  submitPublication: async (publicationData) => {
    const response = await api.post('/api/publications/submit', publicationData);
    return response.data;
  },

  getPublication: async (publicationId) => {
    const response = await api.get(`/api/publications/${publicationId}`);
    return response.data;
  },

  listPublications: async (params) => {
    const response = await api.get('/api/publications/', { params });
    return response.data;
  },

  getPendingPublications: async () => {
    const response = await api.get('/api/publications/pending-review');
    return response.data;
  },

  getKnowledgeHub: async (params) => {
    const response = await api.get('/api/publications/knowledge-hub', { params });
    return response.data;
  },

  reviewPublication: async (publicationId, reviewData) => {
    const response = await api.post(`/api/publications/${publicationId}/review`, reviewData);
    return response.data;
  },

  trackDownload: async (publicationId) => {
    const response = await api.post(`/api/publications/${publicationId}/download`);
    return response.data;
  }
};