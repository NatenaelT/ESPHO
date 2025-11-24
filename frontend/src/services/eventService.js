import api from './api';

export const eventService = {
  createEvent: async (eventData) => {
    const response = await api.post('/api/events/', eventData);
    return response.data;
  },

  getEvent: async (eventId) => {
    const response = await api.get(`/api/events/${eventId}`);
    return response.data;
  },

  listEvents: async (params) => {
    const response = await api.get('/api/events/', { params });
    return response.data;
  },

  registerForEvent: async (eventId, registrationData) => {
    const response = await api.post(`/api/events/${eventId}/register`, registrationData);
    return response.data;
  },

  getRegistrations: async (eventId) => {
    const response = await api.get(`/api/events/${eventId}/registrations`);
    return response.data;
  }
};