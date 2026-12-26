import { ref } from 'vue';
import { reportService } from '@/services/reportService';
import { useReportSocket } from '@/composables/useReportSocket';

export function useFileParsing() {
    const parseReportId = ref(null);
    const parsedData = ref([]);

    // Підключаємо спільний сокет-трекер
    const {
        progress,
        status: fileParsingStatus,
        isLoading,
        errorMessage,
        setInitialState,
        trackProgress,
    } = useReportSocket();

    function parseJsonData(stringData) {
        try {
            if (typeof stringData === 'object') return stringData;
            return JSON.parse(stringData);
        } catch (e) {
            console.error('Помилка парсингу рядка даних:', e);
            return { Помилка: 'Не вдалося прочитати дані рядка' };
        }
    }

    const startFileUpload = async (selectedFile) => {
        const formData = new FormData();
        formData.append('uploaded_file', selectedFile);

        parsedData.value = [];

        try {
            const response = await reportService.parseData(formData);
            if (response.data && response.data.report_id) {
                parseReportId.value = response.data.report_id;

                // 1. Ініціалізуємо стартовий стан
                setInitialState(response.data.status, response.data.progress);

                // 2. Запускаємо сокет і передаємо дію після завершення парсингу
                trackProgress(response.data.report_id, {
                    onCompleted: (data) => {
                        parsedData.value = data.parsed_data || [];
                    },
                });
            }
        } catch (error) {
            setInitialState('error', 0);
            if (error.response?.status === 403) {
                errorMessage.value = ''; // Toast уже показав перехоплювач Axios
                return;
            }
            errorMessage.value = error.response?.data?.message || 'Помилка під час відправки файлу на сервер.';
        }
    };

    return {
        parseReportId,
        parsedData,
        progress,
        fileParsingStatus,
        isLoading,
        errorMessage,
        parseJsonData,
        startFileUpload,
    };
}
