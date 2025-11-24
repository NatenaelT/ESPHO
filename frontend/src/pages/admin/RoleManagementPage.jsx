import React, { useState, useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { roleService } from '../../services/roleService';
import toast from 'react-hot-toast';
import LoadingSpinner from '../../components/common/LoadingSpinner';
import {
  PlusIcon,
  PencilIcon,
  TrashIcon,
  ShieldCheckIcon
} from '@heroicons/react/24/outline';

const RoleManagementPage = () => {
  const { t } = useTranslation();
  const [roles, setRoles] = useState([]);
  const [permissions, setPermissions] = useState([]);
  const [loading, setLoading] = useState(true);
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [editingRole, setEditingRole] = useState(null);
  const [formData, setFormData] = useState({
    name: '',
    display_name: '',
    description: '',
    permission_ids: []
  });

  useEffect(() => {
    fetchRolesAndPermissions();
  }, []);

  const fetchRolesAndPermissions = async () => {
    try {
      const [rolesData, permissionsData] = await Promise.all([
        roleService.getAllRoles(),
        roleService.getAllPermissions()
      ]);
      setRoles(rolesData);
      setPermissions(permissionsData);
    } catch (error) {
      toast.error('Failed to load roles and permissions');
    } finally {
      setLoading(false);
    }
  };

  const groupPermissionsByCategory = () => {
    const grouped = {};
    permissions.forEach(perm => {
      if (!grouped[perm.permission_group]) {
        grouped[perm.permission_group] = [];
      }
      grouped[perm.permission_group].push(perm);
    });
    return grouped;
  };

  const handlePermissionToggle = (permissionId) => {
    setFormData(prev => ({
      ...prev,
      permission_ids: prev.permission_ids.includes(permissionId)
        ? prev.permission_ids.filter(id => id !== permissionId)
        : [...prev.permission_ids, permissionId]
    }));
  };

  const handleCreateRole = async (e) => {
    e.preventDefault();
    try {
      await roleService.createRole(formData);
      toast.success('Role created successfully');
      setShowCreateModal(false);
      fetchRolesAndPermissions();
      resetForm();
    } catch (error) {
      toast.error(error.response?.data?.detail || 'Failed to create role');
    }
  };

  const handleUpdateRole = async (e) => {
    e.preventDefault();
    try {
      await roleService.updateRole(editingRole.id, {
        display_name: formData.display_name,
        description: formData.description,
        permission_ids: formData.permission_ids
      });
      toast.success('Role updated successfully');
      setEditingRole(null);
      fetchRolesAndPermissions();
      resetForm();
    } catch (error) {
      toast.error(error.response?.data?.detail || 'Failed to update role');
    }
  };

  const handleDeleteRole = async (roleId) => {
    if (!confirm('Are you sure you want to delete this role?')) return;
    
    try {
      await roleService.deleteRole(roleId);
      toast.success('Role deleted successfully');
      fetchRolesAndPermissions();
    } catch (error) {
      toast.error(error.response?.data?.detail || 'Failed to delete role');
    }
  };

  const handleEditRole = (role) => {
    setEditingRole(role);
    setFormData({
      name: role.name,
      display_name: role.display_name,
      description: role.description || '',
      permission_ids: role.permissions.map(p => p.id)
    });
    setShowCreateModal(true);
  };

  const resetForm = () => {
    setFormData({
      name: '',
      display_name: '',
      description: '',
      permission_ids: []
    });
  };

  const groupedPermissions = groupPermissionsByCategory();

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <LoadingSpinner size="lg" />
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-50 py-8">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Header */}
        <div className="flex justify-between items-center mb-8">
          <div>
            <h1 className="text-3xl font-bold text-gray-900">{t('roles.manage_roles')}</h1>
            <p className="text-gray-600 mt-2">Create and manage user roles and permissions</p>
          </div>
          <button
            onClick={() => {
              setEditingRole(null);
              resetForm();
              setShowCreateModal(true);
            }}
            className="btn-primary flex items-center space-x-2"
            data-testid="create-role-button"
          >
            <PlusIcon className="h-5 w-5" />
            <span>{t('roles.create_role')}</span>
          </button>
        </div>

        {/* Roles Grid */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {roles.map(role => (
            <div key={role.id} className="card" data-testid={`role-card-${role.name}`}>
              <div className="flex items-start justify-between mb-4">
                <div className="flex items-center space-x-3">
                  <div className={`p-2 rounded-lg ${role.is_system_role ? 'bg-blue-100' : 'bg-purple-100'}`}>
                    <ShieldCheckIcon className={`h-6 w-6 ${role.is_system_role ? 'text-blue-600' : 'text-purple-600'}`} />
                  </div>
                  <div>
                    <h3 className="font-semibold text-gray-900">{role.display_name}</h3>
                    <p className="text-sm text-gray-500">
                      {role.is_system_role ? t('roles.system_role') : t('roles.custom_role')}
                    </p>
                  </div>
                </div>
                {!role.is_system_role && (
                  <div className="flex space-x-2">
                    <button
                      onClick={() => handleEditRole(role)}
                      className="text-blue-600 hover:text-blue-800"
                      data-testid={`edit-role-${role.name}`}
                    >
                      <PencilIcon className="h-5 w-5" />
                    </button>
                    <button
                      onClick={() => handleDeleteRole(role.id)}
                      className="text-red-600 hover:text-red-800"
                      data-testid={`delete-role-${role.name}`}
                    >
                      <TrashIcon className="h-5 w-5" />
                    </button>
                  </div>
                )}
              </div>
              <p className="text-sm text-gray-600 mb-4">{role.description}</p>
              <div>
                <p className="text-sm font-medium text-gray-700 mb-2">{t('roles.permissions')}:</p>
                <div className="flex flex-wrap gap-2">
                  {role.permissions.slice(0, 3).map(perm => (
                    <span key={perm.id} className="px-2 py-1 bg-gray-100 text-xs rounded">
                      {perm.display_name}
                    </span>
                  ))}
                  {role.permissions.length > 3 && (
                    <span className="px-2 py-1 bg-gray-100 text-xs rounded">
                      +{role.permissions.length - 3} more
                    </span>
                  )}
                </div>
              </div>
            </div>
          ))}
        </div>

        {/* Create/Edit Modal */}
        {showCreateModal && (
          <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-lg max-w-4xl w-full max-h-[90vh] overflow-y-auto">
              <div className="p-6">
                <h2 className="text-2xl font-bold mb-6">
                  {editingRole ? 'Edit Role' : t('roles.create_role')}
                </h2>
                <form onSubmit={editingRole ? handleUpdateRole : handleCreateRole}>
                  <div className="space-y-4 mb-6">
                    {!editingRole && (
                      <div>
                        <label className="label">{t('roles.role_name')} (Internal)</label>
                        <input
                          type="text"
                          value={formData.name}
                          onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                          className="input-field"
                          placeholder="e.g., regional_editor"
                          required
                          disabled={!!editingRole}
                          data-testid="role-name-input"
                        />
                      </div>
                    )}
                    <div>
                      <label className="label">{t('roles.display_name')}</label>
                      <input
                        type="text"
                        value={formData.display_name}
                        onChange={(e) => setFormData({ ...formData, display_name: e.target.value })}
                        className="input-field"
                        placeholder="e.g., Regional Editor"
                        required
                        data-testid="role-display-name-input"
                      />
                    </div>
                    <div>
                      <label className="label">{t('roles.description')}</label>
                      <textarea
                        value={formData.description}
                        onChange={(e) => setFormData({ ...formData, description: e.target.value })}
                        className="input-field"
                        rows="3"
                        placeholder="Describe this role..."
                        data-testid="role-description-input"
                      />
                    </div>
                  </div>

                  {/* Permissions by Group */}
                  <div className="mb-6">
                    <h3 className="text-lg font-semibold mb-4">{t('roles.assign_permissions')}</h3>
                    <div className="space-y-6">
                      {Object.entries(groupedPermissions).map(([group, perms]) => (
                        <div key={group} className="border rounded-lg p-4">
                          <h4 className="font-medium text-gray-900 mb-3 capitalize">
                            {group.replace('_', ' ')}
                          </h4>
                          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            {perms.map(perm => (
                              <label
                                key={perm.id}
                                className="flex items-center space-x-3 cursor-pointer"
                              >
                                <input
                                  type="checkbox"
                                  checked={formData.permission_ids.includes(perm.id)}
                                  onChange={() => handlePermissionToggle(perm.id)}
                                  className="w-4 h-4 text-primary"
                                  data-testid={`permission-${perm.name}`}
                                />
                                <span className="text-sm text-gray-700">{perm.display_name}</span>
                              </label>
                            ))}
                          </div>
                        </div>
                      ))}
                    </div>
                  </div>

                  <div className="flex justify-end space-x-4">
                    <button
                      type="button"
                      onClick={() => {
                        setShowCreateModal(false);
                        setEditingRole(null);
                        resetForm();
                      }}
                      className="btn-secondary"
                      data-testid="cancel-button"
                    >
                      {t('common.cancel')}
                    </button>
                    <button
                      type="submit"
                      className="btn-primary"
                      data-testid="save-role-button"
                    >
                      {t('common.save')}
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default RoleManagementPage;
