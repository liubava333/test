import { defineStore } from 'pinia';
import {onBeforeUnmount, onMounted, reactive, ref} from 'vue';
import axios from 'axios';

export const useReportStore = defineStore('report', () => {
    // -----------PREVIEW-----------------------
    const previewImages = ref([]); // Для превью до отправки
    const serverImages = ref([]); // Для картинок, которые уже на сервере
    const isUploading = ref(false);
    const isDragOver = ref(false); // Управляет подсветкой

    // 2. Создаем функцию загрузки картинок с сервера
    const fetchServerImages = async () => {
        try {
            const response = await axios.get('/api/images');

            // Заполняем массив серверных картинок данными из БД
            serverImages.value = response.data.images.map(img => ({
                ...img,
                isEditing: false // не забываем добавить флаг для редактирования
            }));
        } catch (error) {
            console.error('Не удалось загрузить картинки с сервера:', error);
        }
    };
    // Отправка изображений на Laravel-бэкенд (сервер)
    const uploadImages = async () => {
        if (previewImages.value.length === 0) return;
        isUploading.value = true;
        const formData = new FormData();
        previewImages.value.forEach(item => formData.append('images[]', item.file));
        try {
            const response = await axios.post('/api/upload-images', formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            // Laravel должен вернуть массив объектов с id и url
            // Пример ответа: [{id: 1, url: '/storage/uploads/1.jpg'}, ...]
            serverImages.value.push(...response.data.images.map(img => ({
                ...img, // .map - робить новий изменнений масив
                isEditing: false // флаг для переключения режима редактирования
            }))); // без ...(spread operator) буде масив в масиві(вложенность,яка зламає верстку)
            // Очищаем локальное превью
            previewImages.value.forEach(item => URL.revokeObjectURL(item.preview));
            previewImages.value = [];
        } catch (error) {
            console.error(error);
            alert('Ошибка при сохранении файлов');
        } finally {
            isUploading.value = false;
        }
    };
    // Логика обработки файлов (Клик / Дроп)
    const processFiles = (filesList) => {
        Array.from(filesList).forEach((file) => {
            if (!file.type.startsWith('image/')) return;
            const previewUrl = URL.createObjectURL(file); // Blob URL (існує в цій вкладці  до тех пор, пока документ (страница)
            // blob:http://localhost/e732168e-8b34-4d77-b42d-10f59ae0e8b6
            // живёт в этой вкладке, либо пока вы вручную не удалите ссылку из памяти с помощью метода URL.revokeObjectURL(previewUrl))
            previewImages.value.push({ file, preview: previewUrl });
        });
    };
    // Обработка обычного выбора через клик и окно проводника
    const handleFileChange = (e) => { processFiles(e.target.files); e.target.value = ''; };
    // ОБРАБОТКА ДРОПА (ПЕРЕТАСКИВАНИЯ) МЫШЬЮ
    const handleDrop = (e) => {
        isDragOver.value = false; // гасим подсветку
        if (e.dataTransfer?.files.length > 0) {
            processFiles(e.dataTransfer.files);
        }
    };
    const removeLocalImage = (index) => {
        URL.revokeObjectURL(previewImages.value[index].preview);
        previewImages.value.splice(index, 1);
    };
    // УДАЛЕНИЕ С СЕРВЕРА
    const deleteFromServer = async (id, index) => {
        if (!confirm('Вы уверены, что хотите удалить это изображение с сервера?')) return;

        try {
            await axios.delete(`/api/images/${id}`);
            serverImages.value.splice(index, 1); // Удаляем из отображения
        } catch (error) {
            console.error(error);
            alert('Не удалось удалить картинку');
        }
    };

    // РЕДАКТИРОВАНИЕ (ЗАМЕНА) КАРТИНКИ НА СЕРВЕРЕ
    const saveEditedImage = async (event, index) => {
        const file = event.target.files[0];
        if (!file || !file.type.startsWith('image/')) return;

        const imageId = serverImages.value[index].id;

        const formData = Object.entries({ image: file, _method: 'PUT' })
            .reduce((fd, [k, v]) =>
                (fd.append(k, v), fd), new FormData());
        try {
            const response = await axios.put(`/api/images/${imageId}`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });

            // Обновляем картинку на клиенте данными с сервера
            serverImages.value[index].url = response.data.url;
            serverImages.value[index].isEditing = false;
        } catch (error) {
            console.error(error);
            alert('Ошибка при обновлении изображения');
        }
    };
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
            const response = await axios.post('/api/reports/generate', filters);
            const reportId = response.data.id;
            reportProgress.value = response.data.progress;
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
//---------------- FILE PARSE --------------------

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
                headers: { 'Content-Type': 'multipart/form-data' }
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



    onMounted(() => {
        fetchServerImages();
    });
    return { fileParsingStatus, progress, parsedData, parseReportId, parseData, filters, fileGenerationStatus,
        startGeneration, isLoading, fileExtension,
        uploadImages, isUploading, removeLocalImage, handleFileChange, handleDrop, previewImages, serverImages, isDragOver,
        saveEditedImage, deleteFromServer, reportProgress
    };
});
