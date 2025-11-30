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
    <div className="min-h-screen bg-gray-50 py-4 sm:py-6 lg:py-8">
      <div className="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
        {/* Welcome Section */}
        <div className="mb-6 sm:mb-8">
          <h1 className="text-2xl sm:text-3xl lg:text-4xl font-bold text-gray-900">
            {t('dashboard.welcome_back')}, {user?.full_name}!
          </h1>
          <p className="text-sm sm:text-base text-gray-600 mt-1 sm:mt-2">
            Role: <span className="font-semibold capitalize">{user?.role_name || 'Member'}</span>
          </p>
        </div>

        {/* Stats Cards */}
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 mb-6 sm:mb-8">
          <div className="bg-white rounded-lg shadow p-4 sm:p-6 hover:shadow-md transition-shadow">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-xs sm:text-sm text-gray-600">Total Users</p>
                <p className="text-xl sm:text-2xl font-bold text-gray-900 mt-1">{stats.users}</p>
                <p className="text-xs text-gray-500 mt-1">Active members</p>
              </div>
              <UserGroupIcon className="h-10 w-10 sm:h-12 sm:w-12 text-blue-500" />
            </div>
          </div>
          <div className="bg-white rounded-lg shadow p-4 sm:p-6 hover:shadow-md transition-shadow">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-xs sm:text-sm text-gray-600">Publications</p>
                <p className="text-xl sm:text-2xl font-bold text-gray-900 mt-1">{stats.publications}</p>
                <p className="text-xs text-gray-500 mt-1">Research papers</p>
              </div>
              <DocumentTextIcon className="h-10 w-10 sm:h-12 sm:w-12 text-green-500" />
            </div>
          </div>
          <div className="bg-white rounded-lg shadow p-4 sm:p-6 hover:shadow-md transition-shadow sm:col-span-2 lg:col-span-1">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-xs sm:text-sm text-gray-600">Upcoming Events</p>
                <p className="text-xl sm:text-2xl font-bold text-gray-900 mt-1">{stats.events}</p>
                <p className="text-xs text-gray-500 mt-1">Scheduled</p>
              </div>
              <CalendarIcon className="h-10 w-10 sm:h-12 sm:w-12 text-yellow-500" />
            </div>
          </div>
        </div>

        {/* Quick Actions */}
        <div className="mb-6 sm:mb-8">
          <h2 className="text-xl sm:text-2xl font-bold text-gray-900 mb-3 sm:mb-4">{t('dashboard.overview')}</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 lg:gap-6">
            {accessibleMenuItems.map((item) => {
              const Icon = item.icon;
              return (
                <Link
                  key={item.name}
                  to={item.href}
                  className="bg-white rounded-lg shadow p-4 sm:p-5 hover:shadow-lg transition-all hover:scale-105 duration-200"
                  data-testid={`dashboard-${item.name.toLowerCase()}`}
                >
                  <div className="flex items-center space-x-3 sm:space-x-4">
                    <div className={`${item.color} p-2 sm:p-3 rounded-lg flex-shrink-0`}>
                      <Icon className="h-5 w-5 sm:h-6 sm:w-6 text-white" />
                    </div>
                    <div className="min-w-0 flex-1">
                      <h3 className="font-semibold text-gray-900 text-sm sm:text-base truncate">{item.name}</h3>
                      <p className="text-xs sm:text-sm text-gray-600 truncate">Manage {item.name.toLowerCase()}</p>
                    </div>
                  </div>
                </Link>
              );
            })}
          </div>
        </div>

        {/* Recent Activity */}
        <div>
          <h2 className="text-xl sm:text-2xl font-bold text-gray-900 mb-3 sm:mb-4">Recent Activity</h2>
          <div className="bg-white rounded-lg shadow p-4 sm:p-6">
            <div className="text-center py-6 sm:py-8">
              <ChartBarIcon className="h-12 w-12 sm:h-16 sm:w-16 text-gray-300 mx-auto mb-3" />
              <p className="text-sm sm:text-base text-gray-600">No recent activity to display</p>
              <p className="text-xs sm:text-sm text-gray-500 mt-2">Activity will appear here as you use the system</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default DashboardPage;