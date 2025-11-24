import api from './api';

export const userService = {
  getAllUsers: async () => {
    const response = await api.get('/api/users/');
    return response.data;
  },

  getUser: async (userId) => {
    const response = await api.get(`/api/users/${userId}`);
    return response.data;
  },

  updateUser: async (userId, userData) => {
    const response = await api.put(`/api/users/${userId}`, userData);
    return response.data;
  },

  deleteUser: async (userId) => {
    const response = await api.delete(`/api/users/${userId}`);
    return response.data;
  },

  getUserStats: async () => {
    const response = await api.get('/api/users/stats/summary');
    return response.data;
  }
};