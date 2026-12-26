import api  from './api.js';
export const reportService = {
    async reportGenerate(filters) {
        return await api.post('/reports/generate', filters);
    },
    async parseData(formData) {
        return await api.post('/parseData', formData, {
            headers: {'Content-Type': 'multipart/form-data'}
        });
    },
    async fetchOrders(params) {
        return await api.get('/orders', {params});
    },
    async download(reportId) {
        return await api.get(`/reports/${reportId}/download`, {
            responseType: 'blob', // Обов'язково для скачування файлів (CSV / Excel / PDF)
        });
    },
    async fetchServerImages() {
        return await api.get('/images');
    },
    async uploadImages(formData) {
        return await api.post('/upload-images', formData);
    },
    async deleteImage(id) {
        return await api.delete(`/images/${id}`);
    },
    async saveEditedImage(id, formData) {
       const resp = await api.post(`/images/${id}`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
        console.log(resp)
        return resp;
    }
}
