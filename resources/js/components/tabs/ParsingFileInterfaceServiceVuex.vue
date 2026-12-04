<script>
import { computed } from 'vue';
import { useStore } from 'vuex';
export default {
    name: "ParsingFileInterfaceServiceVuex",
    setup() {

        const store = useStore();

        // Привязываем переменные из Vuex State через computed
        const progress = computed(() => store.state.report.progress);
        const fileParsingStatus = computed(() => store.state.report.fileParsingStatus);
        const isLoading = computed(() => store.state.report.isLoading);
        const parsedData = computed(() => store.state.report.parsedData);
        const errorMessage = computed(() => store.state.report.errorMessage);

        const handleFileUpload = async (event) => {
            const file = event.target.files[0]; // Берем первый выбранный файл
            if (!file) return;

            try {
                // Вызываем экшен из Vuex модуля 'report'
                await store.dispatch('report/uploadReportFile', file);
            } catch (err) {
                // Ошибки уже обработаны внутри Vuex, но здесь можно добавить локальную логику
                console.error('Ошибка в компоненте:', err);
            }
        };

        return {
            progress, isLoading, fileParsingStatus, parsedData, errorMessage, handleFileUpload, store
        }
    }
}
</script>

<template>
    <div class="p-6 max-w-xl mx-auto bg-white rounded-xl shadow-md space-y-4">
        <h2 class="text-xl font-bold text-gray-800">Загрузка и парсинг отчета</h2>

        <!-- Поле выбора файла -->
        <input
            type="file"
            @change="handleFileUpload"
            :disabled="isLoading"
            class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100"
        />

        <!-- Прогресс бар (Показывается во время обработки) -->
        <div v-if="fileParsingStatus === 'processing' || fileParsingStatus === 'pending'" class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700 mt-4">
            <div class="bg-blue-600 h-2.5 rounded-full transition-all duration-300" :style="{ width: progress + '%' }"></div>
            <p class="text-sm text-gray-600 mt-1">Статус: {{ fileParsingStatus }} ({{ progress }}%)</p>
        </div>

        <!-- Вывод ошибки -->
        <div v-if="fileParsingStatus === 'error'" class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50">
            {{ errorMessage }}
        </div>

        <!-- ВЫВОД РАСПАРСЕННЫХ ДАННЫХ (Когда всё готово) -->
        <div v-if="fileParsingStatus === 'completed' && parsedData.length" class="mt-6 border-t pt-4">
            <h3 class="text-lg font-semibold text-green-700 mb-2">🎉 Обработка завершена! Превью данных:</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                    <tr>
                        <th class="px-4 py-2">Ряд / Ключ</th>
                        <th class="px-4 py-2">Сырые JSON данные</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-for="(item, index) in parsedData" :key="index" class="bg-white border-b">
                        <td class="px-4 py-2 font-medium text-gray-900 whitespace-nowrap">{{ item.row }}</td>
                        <td class="px-4 py-2 font-mono text-xs text-gray-600">{{ item.data }}</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
<style scoped>

</style>
