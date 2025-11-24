import api from './api';

export const authService = {
  register: async (userData) => {
    const response = await api.post('/api/auth/register', userData);
    return response.data;
  },

  verifyOTP: async (identifier, otpCode, userData) => {
    const response = await api.post('/api/auth/verify-otp', {
      identifier,
      otp_code: otpCode,
      ...userData
    });
    return response.data;
  },

  login: async (identifier, password, authProvider = 'email') => {
    const response = await api.post('/api/auth/login', {
      identifier,
      password,
      auth_provider: authProvider
    });
    return response.data;
  },

  loginWithOTP: async (identifier, otpCode) => {
    const response = await api.post('/api/auth/login-otp', {
      identifier,
      otp_code: otpCode
    });
    return response.data;
  },

  requestOTP: async (identifier, purpose = 'login') => {
    const response = await api.post('/api/auth/request-otp', {
      identifier,
      purpose
    });
    return response.data;
  },

  getCurrentUser: async () => {
    const response = await api.get('/api/auth/me');
    return response.data;
  }
};