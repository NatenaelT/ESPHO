import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import axios from 'axios';

const useAuthStore = create(
  persist(
    (set, get) => ({
      user: null,
      token: null,
      isAuthenticated: false,
      tokenExpiry: null,
      
      setUser: (user) => set({ user, isAuthenticated: !!user }),
      setToken: (token) => {
        // Set token expiry to 7 days from now
        const expiry = new Date().getTime() + (7 * 24 * 60 * 60 * 1000);
        set({ token, tokenExpiry: expiry });
      },
      
      login: (user, token) => {
        const expiry = new Date().getTime() + (7 * 24 * 60 * 60 * 1000);
        set({ user, token, isAuthenticated: true, tokenExpiry: expiry });
        
        // Set default auth header for axios
        if (token) {
          axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
        }
      },
      
      logout: () => {
        set({ user: null, token: null, isAuthenticated: false, tokenExpiry: null });
        localStorage.removeItem('token');
        delete axios.defaults.headers.common['Authorization'];
        
        // Redirect to home
        window.location.href = '/';
      },
      
      updateUser: (userData) => set((state) => ({
        user: { ...state.user, ...userData }
      })),
      
      // Check if token is expired
      isTokenExpired: () => {
        const { tokenExpiry } = get();
        if (!tokenExpiry) return true;
        return new Date().getTime() > tokenExpiry;
      },
      
      // Initialize auth on app load
      initAuth: () => {
        const { token, isTokenExpired } = get();
        if (token && !isTokenExpired()) {
          axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
        } else if (token && isTokenExpired()) {
          // Token expired, logout
          get().logout();
        }
      }
    }),
    {
      name: 'auth-storage',
      getStorage: () => localStorage
    }
  )
);

export default useAuthStore;