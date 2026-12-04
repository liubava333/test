import api  from './api.js';
export const reportService = {
    async reportGenerate(filters) {
        return await api.post('/reports/generate', filters);
    },
    async parseData(formData) {
        return await api.post('/parseData', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        });
    }
}
