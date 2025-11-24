import api from './api';

export const roleService = {
  getAllPermissions: async () => {
    const response = await api.get('/api/roles/permissions');
    return response.data;
  },

  getAllRoles: async () => {
    const response = await api.get('/api/roles/');
    return response.data;
  },

  getRole: async (roleId) => {
    const response = await api.get(`/api/roles/${roleId}`);
    return response.data;
  },

  createRole: async (roleData) => {
    const response = await api.post('/api/roles/', roleData);
    return response.data;
  },

  updateRole: async (roleId, roleData) => {
    const response = await api.put(`/api/roles/${roleId}`, roleData);
    return response.data;
  },

  deleteRole: async (roleId) => {
    const response = await api.delete(`/api/roles/${roleId}`);
    return response.data;
  },

  assignRole: async (userId, roleId) => {
    const response = await api.post('/api/roles/assign', {
      user_id: userId,
      role_id: roleId,
      assigned_by: userId
    });
    return response.data;
  },

  getRoleUsers: async (roleId) => {
    const response = await api.get(`/api/roles/${roleId}/users`);
    return response.data;
  },

  getAuditLogs: async (limit = 100) => {
    const response = await api.get(`/api/roles/audit-logs/list?limit=${limit}`);
    return response.data;
  }
};