import axios from 'axios';

export default {
    namespaced: true, // Включаем пространство имен для чистоты кода

    state: () => ({
        progress: 0,
        fileParsingStatus: 'idle', // 'idle', 'pending', 'processing', 'completed', 'error'
        parseReportId: null,
        isLoading: false,
        parsedData: [],
        errorMessage: ''
    }),

    mutations: {
        SET_LOADING(state, isLoading) {
            state.isLoading = isLoading;
        },
        SET_REPORT_ID(state, id) {
            state.parseReportId = id;
        },
        SET_STATUS(state, status) {
            state.fileParsingStatus = status;
        },
        SET_PROGRESS(state, progress) {
            state.progress = progress;
        },
        SET_PARSED_DATA(state, data) {
            state.parsedData = data;
        },
        SET_ERROR_MESSAGE(state, message) {
            state.errorMessage = message;
        },
        RESET_STORE(state) {
            state.progress = 0;
            state.fileParsingStatus = 'idle';
            state.parseReportId = null;
            state.isLoading = false;
            state.parsedData = [];
            state.errorMessage = '';
        }
    },

    actions: {
        // 1. Экшен для отправки файла на сервер
        async uploadReportFile({ commit, dispatch }, file) {
            commit('RESET_STORE');
            commit('SET_LOADING', true);

            const formData = new FormData();
            formData.append('uploaded_file', file);
            try {
                const response = await axios.post('/api/parseData', formData, {
                    headers: { 'Content-Type': 'multipart/form-tabs' }
                });

                if (response.data && response.data.report_id) {
                    const reportId = response.data.report_id;

                    commit('SET_REPORT_ID', reportId);
                    // Защита от Race Condition: ставим стартовые данные из HTTP-ответа
                    commit('SET_PROGRESS', response.data.progress || 0);
                    commit('SET_STATUS', response.data.status || 'pending');

                    // Запускаем прослушивание сокетов
                    dispatch('trackParseProgress', reportId);

                    return reportId;
                }
            } catch (error) {
                commit('SET_LOADING', false);
                commit('SET_STATUS', 'error');
                commit('SET_ERROR_MESSAGE', 'Ошибка при загрузке файла на сервер.');
                console.error(error);
                throw error;
            }
        },

        // 2. Экшен для прослушивания Laravel Echo / Reverb сокетов
        trackParseProgress({ commit }, generateReportId) {
            window.Echo.channel(`reports.${generateReportId}`)
                .listen('.report.status', (data) => {
                    console.log('Данные из сокета во Vuex:', data);

                    // Обновляем состояние на каждый тик сокета
                    commit('SET_PROGRESS', data.progress);
                    commit('SET_STATUS', data.status);

                    if (data.status === 'completed' && data.progress === 100) {
                        commit('SET_LOADING', false);
                        commit('SET_PARSED_DATA', data.parsed_data); // Сохраняем первые 10 строк

                        // Отписываемся от канала, так как задача выполнена
                        window.Echo.leave(`reports.${generateReportId}`);
                    }

                    if (data.status === 'error') {
                        commit('SET_LOADING', false);
                        commit('SET_ERROR_MESSAGE', 'Произошла ошибка при обработке отчета на сервере.');
                        window.Echo.leave(`reports.${generateReportId}`);
                    }
                });
        }
    }
};
