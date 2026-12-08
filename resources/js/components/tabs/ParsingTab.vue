<script setup>
import { ref } from "vue";
import { useFileParsing } from '@/composables/useFileParsing.js';

const {
    parsedData,
    progress,
    fileParsingStatus,
    isLoading,
    errorMessage,
    parseJsonData,
    startFileUpload,
} = useFileParsing();

const fileInput = ref(null); // щоб очищать поле после успешной загрузки, чтобы пользователь мог загрузить новый файл
const selectedFile = ref(null);
const fileExtension = ref(null);

const handleUploadFile = async (event) => {
    const file = event.target.files[0];
    if (!file) return;
    fileParsingStatus.value = ''
    selectedFile.value = file;
    fileExtension.value = file.name.split('.').pop().toLowerCase();
}
const uploadFile = async () => {
    if (!selectedFile.value) return;

    await startFileUpload(selectedFile.value); // Викликаємо метод із хука(чи являється це хуком?)
    selectedFile.value = null; // Очищаємо інпут після успішної відправки:
    if (fileInput.value) fileInput.value.value = '';
}

</script>

<template>
    <div class="font-instrument p-6 w-full max-w-4xl bg-white rounded-xl shadow-md  flex items-center flex-col justify-between">
        <h2 class="text-xl font-bold text-center">Загрузка и парсинг локального файла</h2>
        <div class="max-w-2xl p-4 mb-6 bg-amber-50 border-l-4 border-amber-500 rounded-r-lg text-sm text-gray-800">
            <p class="font-semibold text-amber-900 mb-2">
                ⚙️ Перед завантаженням файлу переконайтеся, що запущені фонові процеси:
            </p>

            <div class="pl-4 space-y-1.5 font-mono text-xs text-gray-700">
                <div class="flex items-center gap-2">
                    <span class="bg-white/80 px-2.5 py-1 rounded border border-amber-200">sail artisan queue:work</span>
                    <span class="font-sans text-gray-600">— фоновий парсинг файлу</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="bg-white/80 px-2.5 py-1 rounded border border-amber-200">sail artisan reverb:start</span>
                    <span class="font-sans text-gray-600">— оновлення прогресу в реальному часі</span>
                </div>
            </div>
        </div>
        <div class="form flex-1 flex flex-col justify-center gap-3  w-full max-w-md mx-auto ">
{{ fileParsingStatus}}
            <div class="flex flex-col space-y-2">
                <label class="text-sm font-medium text-gray-700">Выберите файл с компьютера (XLSX, CSV, JSON):</label>
                <input
                    type="file"
                    @change="handleUploadFile"
                    accept=".csv, .json, .xlsx, .xls"
                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                />
            </div>

            <div v-if="selectedFile" class="text-sm text-green-600 font-medium">
                Выбран файл: {{ selectedFile.name }} ({{ (selectedFile.size / 1024).toFixed(2) }} KB)
            </div>

            <button
                type="button"
                @click="uploadFile"
                :disabled="fileParsingStatus === 'processing' || !selectedFile "
                class="w-full px-4 py-2 bg-blue-600 text-white rounded disabled:bg-gray-400 font-medium"
            >
                {{ fileParsingStatus === 'processing'
                ? 'Парсинг файла...'
                : 'Загрузить и распарсить'
                }}
            </button>
        </div>
        <!-- ПРОГРЕСС БАР -->
        <div class="w-full max-w-md mx-auto mt-6">
            <div class="flex justify-between text-sm font-medium">
                <span>Статус: {{ fileParsingStatus === 'completed' ? 'Готово!' : 'Обработка строк...' }}</span>
                <span>{{ progress }}%</span>
            </div>
            <!-- Полоса прогресса -->
            <div class="w-full max-w-md mx-auto bg-gray-200 rounded-full h-4 overflow-hidden">
                <div
                    class="bg-green-500 h-full transition-all duration-300 ease-out"
                    :style="{ width: progress + '%' }"
                ></div>
            </div>
        </div>

        <!-- ВЫВОД РАСПАРСЕННЫХ ДАННЫХ -->
        <div v-if="fileParsingStatus === 'completed' && parsedData.length" class="mt-6">
            <h3 class="font-semibold mb-2">Результат парсинга (Первые 10 строк):</h3>
            <div class="border rounded overflow-hidden overflow-x-auto">

                <!-- ================= ТАБЛИЦА ДЛЯ CSV ================= -->
                <table v-if="fileExtension === 'csv'" class="w-full text-left text-sm min-w-[500px]">
                    <thead class="bg-gray-100">
                    <tr>
                        <th class="p-2 border-b font-semibold w-16">Строка</th>
                        <th class="p-2 border-b font-semibold">Данные CSV (Строка целиком)</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-for="item in parsedData" :key="item.row" class="border-t hover:bg-gray-50">
                        <td class="p-2 font-bold text-gray-500">{{ item.row }}</td>
                        <!-- Выводим как обычный текст или массив через запятую -->
                        <td class="p-2 text-gray-700">
                            {{ typeof parseJsonData(item.data) === 'object' ? Object.values(parseJsonData(item.data)).join(' | ') : item.data }}
                        </td>
                    </tr>
                    </tbody>
                </table>

                <!-- ================= ТАБЛИЦА ДЛЯ JSON ================= -->
                <table v-else-if="fileExtension === 'json'" class="w-full text-left text-sm min-w-[600px]">
                    <thead class="bg-gray-100">
                    <tr>
                        <th>Ключ</th>
                        <th>Значение</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr v-for="item in parsedData" :key="item.row" class="border-t hover:bg-gray-50">
                        <td> {{ item.row }}</td>
                        <td>
                            <div v-if="typeof parseJsonData(item.data) === 'object' && parseJsonData(item.data) !== null">
                                <ul class="list-none pl-5 space-y-1 text-xs">
                                    <li v-for="(value, key) in parseJsonData(item.data)" :key="key">
                                        <span class="font-semibold text-gray-600">{{ key }}:</span>
                                        {{ typeof value === 'object' ? JSON.stringify(value) : value }}
                                    </li>
                                </ul>
                            </div>
                            <div v-else class="text-sm font-medium text-gray-800">
                                {{ parseJsonData(item.data) }}
                            </div>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<style scoped>

</style>
