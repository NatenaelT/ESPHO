import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import axios from 'axios';
import {
  UserGroupIcon,
  DocumentTextIcon,
  CalendarIcon,
  BookOpenIcon,
  CogIcon,
  ChartBarIcon,
  ShieldCheckIcon,
  MegaphoneIcon,
  HeartIcon,
  ArrowTrendingUpIcon
} from '@heroicons/react/24/outline';

const AdminDashboard = () => {
  const [stats, setStats] = useState({
    users: 0,
    content: 0,
    events: 0,
    publications: 0,
    loading: true
  });

  useEffect(() => {
    fetchStats();
  }, []);

  const fetchStats = async () => {
    try {
      const [usersRes, contentRes, eventsRes, pubsRes] = await Promise.all([
        axios.get(`${process.env.REACT_APP_BACKEND_URL}/api/users`).catch(() => ({ data: [] })),
        axios.get(`${process.env.REACT_APP_BACKEND_URL}/api/content`).catch(() => ({ data: [] })),
        axios.get(`${process.env.REACT_APP_BACKEND_URL}/api/events`).catch(() => ({ data: [] })),
        axios.get(`${process.env.REACT_APP_BACKEND_URL}/api/publications`).catch(() => ({ data: [] }))
      ]);

      setStats({
        users: usersRes.data?.length || 0,
        content: contentRes.data?.length || 0,
        events: eventsRes.data?.length || 0,
        publications: pubsRes.data?.length || 0,
        loading: false
      });
    } catch (error) {
      console.error('Error fetching stats:', error);
      setStats(prev => ({ ...prev, loading: false }));
    }
  };

  const quickActions = [
    {
      name: 'User Management',
      description: 'Manage users, roles, and permissions',
      icon: UserGroupIcon,
      href: '/admin/users',
      color: 'bg-blue-500',
      stats: `${stats.users} Users`
    },
    {
      name: 'Content Management',
      description: 'Create and manage pages, blogs, and news',
      icon: DocumentTextIcon,
      href: '/admin/content',
      color: 'bg-green-500',
      stats: `${stats.content} Items`
    },
    {
      name: 'Events',
      description: 'Manage conferences, workshops, and activities',
      icon: CalendarIcon,
      href: '/admin/events',
      color: 'bg-yellow-500',
      stats: `${stats.events} Events`
    },
    {
      name: 'Publications',
      description: 'Manage research papers and publications',
      icon: BookOpenIcon,
      href: '/admin/publications',
      color: 'bg-purple-500',
      stats: `${stats.publications} Publications`
    },
    {
      name: 'Roles & Permissions',
      description: 'Configure access control and permissions',
      icon: ShieldCheckIcon,
      href: '/admin/roles',
      color: 'bg-red-500',
      stats: 'RBAC'
    },
    {
      name: 'Analytics',
      description: 'View site statistics and user engagement',
      icon: ChartBarIcon,
      href: '/admin/analytics',
      color: 'bg-indigo-500',
      stats: 'Reports'
    },
    {
      name: 'Announcements',
      description: 'Create system-wide announcements',
      icon: MegaphoneIcon,
      href: '/admin/announcements',
      color: 'bg-orange-500',
      stats: 'Broadcast'
    },
    {
      name: 'Settings',
      description: 'Configure system settings and preferences',
      icon: CogIcon,
      href: '/admin/settings',
      color: 'bg-gray-500',
      stats: 'Configure'
    }
  ];

  const recentActivity = [
    { action: 'User registered', user: 'New Member', time: '2 hours ago', type: 'user' },
    { action: 'Event published', user: 'Admin', time: '5 hours ago', type: 'event' },
    { action: 'Publication submitted', user: 'Dr. Amare', time: '1 day ago', type: 'publication' },
    { action: 'Content updated', user: 'Editor', time: '2 days ago', type: 'content' }
  ];

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Header */}
      <div className="bg-white shadow">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
          <div className="flex items-center justify-between">
            <div>
              <h1 className="text-2xl sm:text-3xl font-bold text-gray-900">Admin Dashboard</h1>
              <p className="text-sm sm:text-base text-gray-600 mt-1">
                Welcome to ESPHO CMS Administration Panel
              </p>
            </div>
            <Link
              to="/admin/settings"
              className="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg transition"
            >
              <CogIcon className="h-5 w-5" />
              <span className="hidden sm:inline">Settings</span>
            </Link>
          </div>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* Stats Overview */}
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8">
          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Total Users</p>
                <p className="text-2xl font-bold text-gray-900 mt-1">
                  {stats.loading ? '...' : stats.users}
                </p>
                <p className="text-xs text-green-600 mt-1 flex items-center gap-1">
                  <ArrowTrendingUpIcon className="h-3 w-3" />
                  +12% this month
                </p>
              </div>
              <UserGroupIcon className="h-12 w-12 text-blue-500" />
            </div>
          </div>

          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Content Items</p>
                <p className="text-2xl font-bold text-gray-900 mt-1">
                  {stats.loading ? '...' : stats.content}
                </p>
                <p className="text-xs text-green-600 mt-1 flex items-center gap-1">
                  <ArrowTrendingUpIcon className="h-3 w-3" />
                  +8% this month
                </p>
              </div>
              <DocumentTextIcon className="h-12 w-12 text-green-500" />
            </div>
          </div>

          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Events</p>
                <p className="text-2xl font-bold text-gray-900 mt-1">
                  {stats.loading ? '...' : stats.events}
                </p>
                <p className="text-xs text-gray-600 mt-1">Upcoming & Past</p>
              </div>
              <CalendarIcon className="h-12 w-12 text-yellow-500" />
            </div>
          </div>

          <div className="bg-white rounded-lg shadow p-6">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-sm text-gray-600">Publications</p>
                <p className="text-2xl font-bold text-gray-900 mt-1">
                  {stats.loading ? '...' : stats.publications}
                </p>
                <p className="text-xs text-gray-600 mt-1">Research Papers</p>
              </div>
              <BookOpenIcon className="h-12 w-12 text-purple-500" />
            </div>
          </div>
        </div>

        {/* Quick Actions */}
        <div className="mb-8">
          <h2 className="text-xl font-bold text-gray-900 mb-4">Quick Actions</h2>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {quickActions.map((action, index) => {
              const Icon = action.icon;
              return (
                <Link
                  key={index}
                  to={action.href}
                  className="bg-white rounded-lg shadow p-6 hover:shadow-lg transition-all group"
                >
                  <div className="flex items-start gap-4 mb-3">
                    <div className={`${action.color} p-3 rounded-lg group-hover:scale-110 transition-transform`}>
                      <Icon className="h-6 w-6 text-white" />
                    </div>
                    <div className="flex-1 min-w-0">
                      <h3 className="font-semibold text-gray-900 truncate">{action.name}</h3>
                      <p className="text-xs text-gray-600 mt-1 line-clamp-2">{action.description}</p>
                    </div>
                  </div>
                  <div className="text-xs font-semibold text-gray-500 uppercase">
                    {action.stats}
                  </div>
                </Link>
              );
            })}
          </div>
        </div>

        {/* Recent Activity & System Health */}
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {/* Recent Activity */}
          <div className="bg-white rounded-lg shadow p-6">
            <h2 className="text-xl font-bold text-gray-900 mb-4">Recent Activity</h2>
            <div className="space-y-4">
              {recentActivity.map((activity, index) => (
                <div key={index} className="flex items-start gap-3 pb-4 border-b last:border-b-0">
                  <div className="flex-shrink-0">
                    {activity.type === 'user' && <UserGroupIcon className="h-5 w-5 text-blue-500" />}
                    {activity.type === 'event' && <CalendarIcon className="h-5 w-5 text-yellow-500" />}
                    {activity.type === 'publication' && <BookOpenIcon className="h-5 w-5 text-purple-500" />}
                    {activity.type === 'content' && <DocumentTextIcon className="h-5 w-5 text-green-500" />}
                  </div>
                  <div className="flex-1 min-w-0">
                    <p className="text-sm font-medium text-gray-900">{activity.action}</p>
                    <p className="text-xs text-gray-600">{activity.user} • {activity.time}</p>
                  </div>
                </div>
              ))}
            </div>
          </div>

          {/* System Health */}
          <div className="bg-white rounded-lg shadow p-6">
            <h2 className="text-xl font-bold text-gray-900 mb-4">System Health</h2>
            <div className="space-y-4">
              <div>
                <div className="flex justify-between text-sm mb-2">
                  <span className="text-gray-600">Database</span>
                  <span className="font-semibold text-green-600">Healthy</span>
                </div>
                <div className="w-full bg-gray-200 rounded-full h-2">
                  <div className="bg-green-500 h-2 rounded-full" style={{ width: '98%' }}></div>
                </div>
              </div>

              <div>
                <div className="flex justify-between text-sm mb-2">
                  <span className="text-gray-600">API Response</span>
                  <span className="font-semibold text-green-600">Fast</span>
                </div>
                <div className="w-full bg-gray-200 rounded-full h-2">
                  <div className="bg-green-500 h-2 rounded-full" style={{ width: '95%' }}></div>
                </div>
              </div>

              <div>
                <div className="flex justify-between text-sm mb-2">
                  <span className="text-gray-600">Storage Usage</span>
                  <span className="font-semibold text-yellow-600">65%</span>
                </div>
                <div className="w-full bg-gray-200 rounded-full h-2">
                  <div className="bg-yellow-500 h-2 rounded-full" style={{ width: '65%' }}></div>
                </div>
              </div>

              <div>
                <div className="flex justify-between text-sm mb-2">
                  <span className="text-gray-600">Uptime</span>
                  <span className="font-semibold text-green-600">99.9%</span>
                </div>
                <div className="w-full bg-gray-200 rounded-full h-2">
                  <div className="bg-green-500 h-2 rounded-full" style={{ width: '99.9%' }}></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Support Section */}
        <div className="mt-8 bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg shadow-lg p-6 text-white">
          <div className="flex items-center gap-4">
            <HeartIcon className="h-12 w-12 flex-shrink-0" />
            <div className="flex-1">
              <h3 className="text-xl font-bold mb-2">Need Help?</h3>
              <p className="text-sm opacity-90">
                Contact our support team for assistance with the admin panel or system configuration.
              </p>
            </div>
            <Link
              to="/contact"
              className="bg-white text-blue-600 px-6 py-2 rounded-lg font-semibold hover:bg-gray-100 transition whitespace-nowrap"
            >
              Get Support
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
};

export default AdminDashboard;
