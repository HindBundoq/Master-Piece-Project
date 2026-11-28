import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Ask Laravel for JSON responses (and JSON errors) from the API
window.axios.defaults.headers.common['Accept'] = 'application/json';

// Send the session cookie with every request (Sanctum SPA authentication).
// Axios also sends the XSRF-TOKEN cookie as the X-XSRF-TOKEN header (CSRF protection).
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;

// All admin API calls start with /api/admin
window.axios.defaults.baseURL = '/api/admin';
