import api from './api.js';
export const shopService = {
    async fetchProducts(params) {
        const response = await api.get('/products', {params})
        return response.data
    },
    async createCheckoutSession(params) {
        return await api.post('/create-checkout-session', params);
    },
    async getSessionStatus(sessionId) {
        const response = await api.get(`stripe/session-status/${sessionId}`);
        return response.data;
    },
    async getProduct(id) {
        const response = await api.get(`/products/${id}`);
        return response.data;
    }
}
