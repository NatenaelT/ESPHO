import React, { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { authService } from '../../services/authService';
import useAuthStore from '../../store/authStore';
import toast from 'react-hot-toast';
import LoadingSpinner from '../common/LoadingSpinner';

const RegisterForm = () => {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { login } = useAuthStore();
  const [loading, setLoading] = useState(false);
  const [authMethod, setAuthMethod] = useState('email');
  const [requiresOTP, setRequiresOTP] = useState(false);
  const [identifier, setIdentifier] = useState('');
  const [formData, setFormData] = useState({
    email: '',
    mobile_number: '',
    telegram_id: '',
    full_name: '',
    password: '',
    confirmPassword: '',
    otpCode: '',
    auth_provider: 'email',
    preferred_language: localStorage.getItem('language') || 'en'
  });

  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.name]: e.target.value });
  };

  const handleRegister = async (e) => {
    e.preventDefault();
    setLoading(true);

    // Validate passwords match for email registration
    if (authMethod === 'email' && formData.password !== formData.confirmPassword) {
      toast.error('Passwords do not match');
      setLoading(false);
      return;
    }

    try {
      const userData = {
        full_name: formData.full_name,
        auth_provider: authMethod,
        preferred_language: formData.preferred_language
      };

      if (authMethod === 'email') {
        userData.email = formData.email;
        userData.password = formData.password;
      } else if (authMethod === 'mobile') {
        userData.mobile_number = formData.mobile_number;
      } else if (authMethod === 'telegram') {
        userData.telegram_id = formData.telegram_id;
      }

      const result = await authService.register(userData);

      if (result.requires_otp) {
        setRequiresOTP(true);
        setIdentifier(result.identifier);
        toast.success(result.message);
      } else {
        login(result.user, result.token);
        localStorage.setItem('token', result.token);
        if (result.is_first_user) {
          toast.success('Welcome! You are now an Admin.');
        } else {
          toast.success('Registration successful!');
        }
        navigate('/dashboard');
      }
    } catch (error) {
      toast.error(error.response?.data?.detail || 'Registration failed');
    } finally {
      setLoading(false);
    }
  };

  const handleVerifyOTP = async (e) => {
    e.preventDefault();
    setLoading(true);

    try {
      const userData = {
        full_name: formData.full_name,
        auth_provider: authMethod,
        preferred_language: formData.preferred_language
      };

      if (authMethod === 'email') {
        userData.email = formData.email;
      } else if (authMethod === 'mobile') {
        userData.mobile_number = formData.mobile_number;
      }

      const result = await authService.verifyOTP(identifier, formData.otpCode, userData);
      login(result.user, result.token);
      localStorage.setItem('token', result.token);
      toast.success('Registration successful!');
      navigate('/dashboard');
    } catch (error) {
      toast.error(error.response?.data?.detail || 'Invalid OTP');
    } finally {
      setLoading(false);
    }
  };

  if (requiresOTP) {
    return (
      <div className="card max-w-md mx-auto">
        <h2 className="text-2xl font-bold text-center mb-6">{t('auth.enter_otp')}</h2>
        <p className="text-sm text-gray-600 text-center mb-4">
          {t('auth.otp_sent')} {identifier}
        </p>
        <form onSubmit={handleVerifyOTP} className="space-y-4">
          <div>
            <label className="label">OTP Code</label>
            <input
              type="text"
              name="otpCode"
              value={formData.otpCode}
              onChange={handleChange}
              className="input-field"
              placeholder="Enter 6-digit code"
              required
              data-testid="otp-input"
            />
          </div>
          <button
            type="submit"
            disabled={loading}
            className="btn-primary w-full"
            data-testid="verify-otp-button"
          >
            {loading ? <LoadingSpinner size="sm" /> : t('auth.verify')}
          </button>
        </form>
      </div>
    );
  }

  return (
    <div className="card max-w-md mx-auto">
      <h2 className="text-2xl font-bold text-center mb-6">{t('auth.sign_up')}</h2>
      
      {/* Auth Method Tabs */}
      <div className="flex space-x-2 mb-6">
        <button
          onClick={() => setAuthMethod('email')}
          className={`flex-1 py-2 text-sm font-medium rounded-lg transition ${
            authMethod === 'email' ? 'bg-primary text-white' : 'bg-gray-200 text-gray-700'
          }`}
          data-testid="email-tab"
        >
          {t('auth.email')}
        </button>
        <button
          onClick={() => setAuthMethod('mobile')}
          className={`flex-1 py-2 text-sm font-medium rounded-lg transition ${
            authMethod === 'mobile' ? 'bg-primary text-white' : 'bg-gray-200 text-gray-700'
          }`}
          data-testid="mobile-tab"
        >
          {t('auth.mobile')}
        </button>
        <button
          onClick={() => setAuthMethod('telegram')}
          className={`flex-1 py-2 text-sm font-medium rounded-lg transition ${
            authMethod === 'telegram' ? 'bg-primary text-white' : 'bg-gray-200 text-gray-700'
          }`}
          data-testid="telegram-tab"
        >
          Telegram
        </button>
      </div>

      <form onSubmit={handleRegister} className="space-y-4">
        <div>
          <label className="label">{t('auth.full_name')}</label>
          <input
            type="text"
            name="full_name"
            value={formData.full_name}
            onChange={handleChange}
            className="input-field"
            required
            data-testid="full-name-input"
          />
        </div>

        <div>
          <label className="label">
            {authMethod === 'email' && t('auth.email')}
            {authMethod === 'mobile' && t('auth.mobile')}
            {authMethod === 'telegram' && t('auth.telegram')}
          </label>
          <input
            type={authMethod === 'email' ? 'email' : 'text'}
            name={authMethod === 'email' ? 'email' : authMethod === 'mobile' ? 'mobile_number' : 'telegram_id'}
            value={formData[authMethod === 'email' ? 'email' : authMethod === 'mobile' ? 'mobile_number' : 'telegram_id']}
            onChange={handleChange}
            className="input-field"
            required
            data-testid="identifier-input"
          />
        </div>

        {authMethod === 'email' && (
          <>
            <div>
              <label className="label">{t('auth.password')}</label>
              <input
                type="password"
                name="password"
                value={formData.password}
                onChange={handleChange}
                className="input-field"
                required
                data-testid="password-input"
              />
            </div>
            <div>
              <label className="label">Confirm Password</label>
              <input
                type="password"
                name="confirmPassword"
                value={formData.confirmPassword}
                onChange={handleChange}
                className="input-field"
                required
                data-testid="confirm-password-input"
              />
            </div>
          </>
        )}

        <button
          type="submit"
          disabled={loading}
          className="btn-primary w-full"
          data-testid="register-button"
        >
          {loading ? <LoadingSpinner size="sm" /> : t('auth.sign_up')}
        </button>
      </form>

      <div className="mt-6">
        <div className="relative">
          <div className="absolute inset-0 flex items-center">
            <div className="w-full border-t border-gray-300"></div>
          </div>
          <div className="relative flex justify-center text-sm">
            <span className="px-2 bg-white text-gray-500">{t('auth.or')}</span>
          </div>
        </div>

        <div className="mt-6 space-y-3">
          <button className="w-full flex items-center justify-center px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
            <img src="https://www.google.com/favicon.ico" alt="Google" className="w-5 h-5 mr-2" />
            {t('auth.continue_with_google')}
          </button>
          <button className="w-full flex items-center justify-center px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
            <img src="https://www.linkedin.com/favicon.ico" alt="LinkedIn" className="w-5 h-5 mr-2" />
            {t('auth.continue_with_linkedin')}
          </button>
        </div>
      </div>

      <p className="mt-6 text-center text-sm text-gray-600">
        {t('auth.already_have_account')}{' '}
        <Link to="/login" className="text-primary hover:underline">
          {t('auth.sign_in')}
        </Link>
      </p>
    </div>
  );
};

export default RegisterForm;