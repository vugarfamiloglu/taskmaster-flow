import axios from 'axios';

// API client for the Laravel backend. Routes live under /api and are stateless
// (no CSRF needed for the api middleware group).
const api = axios.create({
  baseURL: '/api',
  headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

export default api;
