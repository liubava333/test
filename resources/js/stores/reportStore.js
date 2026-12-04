import { defineStore } from 'pinia';
import {onBeforeUnmount, onMounted, reactive, ref} from 'vue';
import axios from 'axios';
import {authService} from "../services/authService.js";
import {reportService} from "../services/reportService.js";

export const useReportStore = defineStore('report', () => {
    // ---------- FILE GENERATION ----------------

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
//---------------- Parsing FILE --------------------

    const parseReportId = ref(null);
    const progress = ref(0);
    const parsedData = ref([]);
    const fileExtension = ref(null);

    // 1. Только загружаем файл и сохраняем ID
    async function parseData(fileObject) {
        fileParsingStatus.value = 'processing';
        progress.value = 0;
        parsedData.value = [];
        parseReportId.value = null;

        // Запоминаем расширение (приводим к нижнему регистру: csv, json)
        fileExtension.value = fileObject.name.split('.').pop().toLowerCase();
        // pop() удаляет последний элемент из массива и возвращает его в качестве результата.
        try {
            const formData = new FormData();
            formData.append('uploaded_file', fileObject);
            // запуститься job:ProcessReportJob
            const response = await axios.post('/api/parseData', formData, {
                headers: { 'Content-Type': 'multipart/form-tabs' }
            }); // вертаєм report_id
            if (response.data && response.data.report_id) {
                progress.value = response.data.progress || 0;
                fileParsingStatus.value = response.data.status || 'pending';
                await trackParseProgress(response.data.report_id);
                parseReportId.value = response.data.report_id;
                return true; // Говорим компоненту, что загрузка успешна
            }
            fileParsingStatus.value = 'error';
            return false;
        } catch (error) {
            console.error('Ошибка бэкенда при загрузке:', error);
            fileParsingStatus.value = 'error';
            return false;
        }
    }
    const trackParseProgress = async(generateReportId) => {
        // Подключаемся к публічному каналу Reverb
        window.Echo.channel(`reports.${generateReportId}`)
            .listen('.report.status', (data) => {
                progress.value = data.progress;
                // Как только сервер пришлет событие — этот код мгновенно сработает!
                fileParsingStatus.value = data.status;
                if (data.status === 'completed' && data.progress === 100) {
                    isLoading.value = false;
                    parsedData.value = data.parsed_data;
                    // Отписываемся от канала, так как задача выполнена
                    window.Echo.leave(`reports.${generateReportId}`);
                }

                if (data.status === 'error') {
                    isLoading.value = false;
                    window.Echo.leave(`reports.${generateReportId}`);
                    errorMessage.value = 'Произошла ошибка при сборке отчета на сервере.';
                }
            });
    };



    return { fileParsingStatus, progress, parsedData, parseReportId, parseData, filters, fileGenerationStatus,
        startGeneration, isLoading, fileExtension, reportProgress
    };
});
