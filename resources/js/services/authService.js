import api  from './api.js';
export const authService = {

    async register(form) {
        return await api.post('/register', form);
    },
    async login(credentials) {
        const response = await api.post('/login', credentials);
        return response.data; // вернет { user, token }
    },

    async logout() {
        const response = await api.post('/logout');
        return response.data;
    },

    async getCurrentUser() {
        const response = await api.get('/user');
        return response.data;
    }
};
