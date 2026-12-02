import { ref, onUnmounted } from 'vue';

export function useReportTracker() {
    // Внутреннее изолированное состояние хука
    const progress = ref(0);
    const fileParsingStatus = ref('idle'); // 'idle', 'pending', 'processing', 'completed', 'error'
    const parsedData = ref([]);
    const errorMessage = ref('');
    const isLoading = ref(false);

    // Переменная для хранения имени активного канала, чтобы отписаться при размонтировании
    let activeChannelName = null;

    // Функция для явной установки начального состояния (защита от Race Condition)
    const setInitialState = (status = 'pending', initialProgress = 0) => {
        isLoading.value = true;
        errorMessage.value = '';
        parsedData.value = [];
        fileParsingStatus.value = status;
        progress.value = initialProgress;
    };

    // Функция подключения к сокету
    const trackProgress = (reportId) => {
        if (!reportId) return;

        // Если уже был активный канал — отписываемся от него перед созданием нового
        if (activeChannelName) {
            window.Echo.leave(activeChannelName);
        }

        activeChannelName = `reports.${reportId}`;

        window.Echo.channel(activeChannelName)
            .listen('.report.status', (data) => {
                console.log('Данные пойманы внутри Composable:', data);

                // Динамически обновляем реактивные переменные
                progress.value = data.progress;
                fileParsingStatus.value = data.status;

                if (data.status === 'completed' && data.progress === 100) {
                    isLoading.value = false;
                    parsedData.value = data.parsed_data; // Записываем первые 10 строк

                    // Задача выполнена — покидаем канал
                    window.Echo.leave(activeChannelName);
                    activeChannelName = null;
                }

                if (data.status === 'error') {
                    isLoading.value = false;
                    errorMessage.value = 'Произошла ошибка при обработке отчета на сервере.';
                    window.Echo.leave(activeChannelName);
                    activeChannelName = null;
                }
            });
    };

    // Функция безопасного превращения JSON-строки в JS-объект
    function parseJsonData(stringData) {
        try {
            // Если это уже объект (мало ли), просто возвращаем его
            if (typeof stringData === 'object') return stringData;
            // Иначе парсим строку
            return JSON.parse(stringData);
        } catch (e) {
            console.error("Ошибка парсинга строки данных:", e);
            return {"Ошибка": "Не удалось прочитать данные строки"};
        }
    }

    // АВТОНОМНОСТЬ: Composable сам заботится о чистке памяти!
    // Если пользователь уйдет со страницы до завершения загрузки, сокет закроется автоматически.
    onUnmounted(() => {
        if (activeChannelName) {
            window.Echo.leave(activeChannelName);
        }
    });

    // Возвращаем наружу реактивные переменные и методы управления
    return {
        progress,
        fileParsingStatus,
        parsedData,
        errorMessage,
        isLoading,
        setInitialState,
        trackProgress,
        parseJsonData,
    };
}
