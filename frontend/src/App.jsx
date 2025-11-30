import React from 'react';
import { BrowserRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import { Toaster } from 'react-hot-toast';
import { useTranslation } from 'react-i18next';
import useAuthStore from './store/authStore';

// Layout
import Header from './components/common/Header';
import Footer from './components/common/Footer';

// Pages
import HomePage from './pages/HomePage';
import LoginPage from './pages/LoginPage';
import RegisterPage from './pages/RegisterPage';
import ForgotPasswordPage from './pages/ForgotPasswordPage';
import AboutPage from './pages/AboutPage';
import ServicesPage from './pages/ServicesPage';
import EventsPage from './pages/EventsPage';
import PublicationsPage from './pages/PublicationsPage';
import PatientStoriesPage from './pages/PatientStoriesPage';
import GetInvolvedPage from './pages/GetInvolvedPage';
import ContactPage from './pages/ContactPage';
import DashboardPage from './pages/DashboardPage';
import AdminDashboard from './pages/admin/AdminDashboard';
import RoleManagementPage from './pages/admin/RoleManagementPage';
import SettingsPage from './pages/admin/SettingsPage';
import EventsManagementPage from './pages/admin/EventsManagementPage';
import PublicationsManagementPage from './pages/admin/PublicationsManagementPage';

// Protected Route Component
const ProtectedRoute = ({ children, requiredPermission = null }) => {
  const { isAuthenticated, user } = useAuthStore();

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  if (requiredPermission && !user?.permissions?.includes(requiredPermission)) {
    return <Navigate to="/dashboard" replace />;
  }

  return children;
};

function App() {
  const { i18n } = useTranslation();
  const initAuth = useAuthStore((state) => state.initAuth);

  // Initialize auth on app load
  React.useEffect(() => {
    initAuth();
  }, [initAuth]);

  return (
    <Router>
      <Toaster position="top-right" />
      <div className={`app flex flex-col min-h-screen ${i18n.language === 'am' ? 'font-amharic' : ''}`}>
        <Header />
        <main className="flex-grow">
          <Routes>
            {/* Public Routes */}
            <Route path="/" element={<HomePage />} />
            <Route path="/about" element={<AboutPage />} />
            <Route path="/services" element={<ServicesPage />} />
            <Route path="/events" element={<EventsPage />} />
            <Route path="/publications" element={<PublicationsPage />} />
            <Route path="/stories" element={<PatientStoriesPage />} />
            <Route path="/get-involved" element={<GetInvolvedPage />} />
            <Route path="/contact" element={<ContactPage />} />
            <Route path="/login" element={<LoginPage />} />
            <Route path="/register" element={<RegisterPage />} />
            <Route path="/forgot-password" element={<ForgotPasswordPage />} />
            
            {/* Protected Routes */}
            <Route
              path="/dashboard"
              element={
                <ProtectedRoute>
                  <DashboardPage />
                </ProtectedRoute>
              }
            />
            
            {/* Admin Routes - Temporary public access */}
            <Route path="/admin" element={<AdminDashboard />} />
            <Route path="/admin/roles" element={<RoleManagementPage />} />
            <Route path="/admin/settings" element={<SettingsPage />} />
            <Route path="/admin/events" element={<EventsManagementPage />} />
            <Route path="/admin/publications" element={<PublicationsManagementPage />} />
            <Route path="/admin/users" element={<AdminDashboard />} />
            <Route path="/admin/content" element={<AdminDashboard />} />
            <Route path="/admin/analytics" element={<AdminDashboard />} />
            <Route path="/admin/announcements" element={<AdminDashboard />} />
          </Routes>
        </main>
        <Footer />
      </div>
    </Router>
  );
}

export default App;
