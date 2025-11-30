import React from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import useAuthStore from '../store/authStore';
import { 
  UserGroupIcon, 
  ShieldCheckIcon, 
  DocumentTextIcon,
  CalendarIcon,
  ChartBarIcon,
  CogIcon
} from '@heroicons/react/24/outline';

const DashboardPage = () => {
  const { t } = useTranslation();
  const { user } = useAuthStore();
  const [stats, setStats] = React.useState({ users: 0, publications: 0, events: 0 });

  const menuItems = [
    {
      name: t('dashboard.users'),
      icon: UserGroupIcon,
      href: '/admin/users',
      permission: 'view_users',
      color: 'bg-blue-500'
    },
    {
      name: t('dashboard.roles'),
      icon: ShieldCheckIcon,
      href: '/admin/roles',
      permission: 'manage_roles',
      color: 'bg-purple-500'
    },
    {
      name: t('dashboard.content'),
      icon: DocumentTextIcon,
      href: '/admin/content',
      permission: 'create_blog',
      color: 'bg-green-500'
    },
    {
      name: 'Events',
      icon: CalendarIcon,
      href: '/admin/events',
      permission: 'create_event',
      color: 'bg-yellow-500'
    },
    {
      name: 'Analytics',
      icon: ChartBarIcon,
      href: '/admin/analytics',
      permission: 'view_users',
      color: 'bg-pink-500'
    },
    {
      name: t('dashboard.settings'),
      icon: CogIcon,
      href: '/admin/settings',
      permission: 'manage_site_settings',
      color: 'bg-gray-500'
    },
  ];

  // Filter menu items based on user permissions
  const accessibleMenuItems = menuItems.filter(item => 
    !item.permission || user?.permissions?.includes(item.permission) || user?.role_name === 'admin'
  );

  return (
    <div className="min-h-screen bg-gray-50 py-8">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Welcome Section */}
        <div className="mb-8">
          <h1 className="text-3xl font-bold text-gray-900">
            {t('dashboard.welcome_back')}, {user?.full_name}!
          </h1>
          <p className="text-gray-600 mt-2">
            Role: <span className="font-semibold capitalize">{user?.role_name || 'Member'}</span>
          </p>
        </div>

        {/* Stats Cards */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <div className="card">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Total Users</p>
                <p className="text-2xl font-bold text-gray-900">---</p>
              </div>
              <UserGroupIcon className="h-12 w-12 text-blue-500" />
            </div>
          </div>
          <div className="card">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Publications</p>
                <p className="text-2xl font-bold text-gray-900">---</p>
              </div>
              <DocumentTextIcon className="h-12 w-12 text-green-500" />
            </div>
          </div>
          <div className="card">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Upcoming Events</p>
                <p className="text-2xl font-bold text-gray-900">---</p>
              </div>
              <CalendarIcon className="h-12 w-12 text-yellow-500" />
            </div>
          </div>
        </div>

        {/* Quick Actions */}
        <div>
          <h2 className="text-2xl font-bold text-gray-900 mb-4">{t('dashboard.overview')}</h2>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {accessibleMenuItems.map((item) => {
              const Icon = item.icon;
              return (
                <Link
                  key={item.name}
                  to={item.href}
                  className="card hover:shadow-lg transition-shadow"
                  data-testid={`dashboard-${item.name.toLowerCase()}`}
                >
                  <div className="flex items-center space-x-4">
                    <div className={`${item.color} p-3 rounded-lg`}>
                      <Icon className="h-6 w-6 text-white" />
                    </div>
                    <div>
                      <h3 className="font-semibold text-gray-900">{item.name}</h3>
                      <p className="text-sm text-gray-600">Manage {item.name.toLowerCase()}</p>
                    </div>
                  </div>
                </Link>
              );
            })}
          </div>
        </div>

        {/* Recent Activity */}
        <div className="mt-8">
          <h2 className="text-2xl font-bold text-gray-900 mb-4">Recent Activity</h2>
          <div className="card">
            <p className="text-gray-600">No recent activity to display</p>
          </div>
        </div>
      </div>
    </div>
  );
};

export default DashboardPage;