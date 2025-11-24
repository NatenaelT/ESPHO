import api from './api';

export const contentService = {
  // Content CRUD
  createContent: async (contentData) => {
    const response = await api.post('/api/content/', contentData);
    return response.data;
  },

  getContent: async (contentId) => {
    const response = await api.get(`/api/content/${contentId}`);
    return response.data;
  },

  getContentBySlug: async (slug) => {
    const response = await api.get(`/api/content/slug/${slug}`);
    return response.data;
  },

  listContent: async (params) => {
    const response = await api.get('/api/content/', { params });
    return response.data;
  },

  updateContent: async (contentId, contentData) => {
    const response = await api.put(`/api/content/${contentId}`, contentData);
    return response.data;
  },

  deleteContent: async (contentId) => {
    const response = await api.delete(`/api/content/${contentId}`);
    return response.data;
  },

  toggleLike: async (contentId) => {
    const response = await api.post(`/api/content/${contentId}/like`);
    return response.data;
  },

  // Categories
  getCategories: async () => {
    const response = await api.get('/api/content/categories/');
    return response.data;
  },

  // Upload
  uploadFile: async (file, folder = 'content') => {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('folder', folder);
    const response = await api.post('/api/content/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    });
    return response.data;
  }
};