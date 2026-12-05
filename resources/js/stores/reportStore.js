import { defineStore } from 'pinia';
import { reactive, ref } from 'vue';
import { reportService } from "../services/reportService.js";

export const useReportStore = defineStore('report', () => {
    const fileGenerationStatus = ref('idle'); // idle, processing, completed, error
    const fileParsingStatus = ref('idle');
    const isLoading = ref(false);
    const reportProgress = ref(0);
    const errorMessage = ref('');
    // Инициализация фильтров (по умолчанию текущий месяц)
    const today = new Date().toISOString().split('T')[0];
    const filters = reactive({
        start_date: today,
        end_date: today,
        status: '',
        type: 'export'
    });

    const startGeneration = async () => {
        isLoading.value = true;
        errorMessage.value = '';
        fileGenerationStatus.value = 'pending';
        reportProgress.value = 0;

        try {
            // 1. Создаем отчет и получаем его ID
            const response = await reportService.reportGenerate(filters);
            const reportId = response.data.id;
            reportProgress.value = response.data?.progress;
            // 2. Запускаем опрос статуса по ID
            await trackProgress(reportId);

        } catch (error) {
            isLoading.value = false;
            errorMessage.value = 'Не удалось запустить генерацию.';
        }
    };

    const trackProgress = async(generateReportId) => {
        // Подключаемся к публічному каналу Reverb
        window.Echo.channel(`reports.${generateReportId}`)
            .listen('.report.status', (data) => {
                reportProgress.value = data.progress;
                // Как только сервер пришлет событие — этот код мгновенно сработает!
                fileGenerationStatus.value = data.status;
                if (data.status === 'completed' && data.progress === 100) {
                    isLoading.value = false;

                    // Отписываемся от канала, так как задача выполнена
                    window.Echo.leave(`reports.${generateReportId}`);

                    // Скачиваем готовый файл
                    window.location.href = `/api/reports/${generateReportId}/download`;
                }

                if (data.status === 'error') {
                    isLoading.value = false;
                    window.Echo.leave(`reports.${generateReportId}`);
                    errorMessage.value = 'Произошла ошибка при сборке отчета на сервере.';
                }
            });
    };

    return { fileParsingStatus, filters, fileGenerationStatus, startGeneration, isLoading, reportProgress
    };
});
