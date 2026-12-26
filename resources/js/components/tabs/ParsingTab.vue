<script setup>
import { ref } from "vue";
import { useFileParsing } from '@/composables/useFileParsing';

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

const handleUploadFile = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    // 1. Спочатку визначаємо розширення нового файлу
    const ext = file.name.includes('.')
        ? file.name.split('.').pop().toLowerCase()
        : '';

    // 2. Перевіряємо розширення вже для нового файлу
    if (!['csv', 'json'].includes(ext)) {
        errorMessage.value = 'Невірний формат файлу. Оберіть файл .csv або .json.';
        selectedFile.value = null;
        fileExtension.value = null;
        if (fileInput.value) fileInput.value.value = '';
        return;
    }

    // 3. Якщо формат вірний — скидаємо попередні стани та зберігаємо файл
    fileParsingStatus.value = '';
    errorMessage.value = '';
    parsedData.value = [];
    progress.value = 0;

    selectedFile.value = file;
    fileExtension.value = ext;
};
const uploadFile = async () => {
    if (!selectedFile.value) return;

    await startFileUpload(selectedFile.value); // Викликаємо метод із composable (useFileParsing)
    selectedFile.value = null;
    // Очищаємо видимий інпут після відправки файлу на сервер
    if (fileInput.value) fileInput.value.value = '';
}

// Перевірка, чи є значення саме об'єктом (а не масивом чи null)
const isPlainObject = (val) => {
    return typeof val === 'object' && val !== null && !Array.isArray(val);
};

// Отримуємо список усіх унікальних ключів для динамічних <th>
const getDynamicHeaders = (obj) => {
    if (!isPlainObject(obj)) return [];

    const keys = new Set();
    Object.values(obj).forEach((nestedVal) => {
        if (isPlainObject(nestedVal)) {
            Object.keys(nestedVal).forEach((k) => keys.add(k));
        }
    });

    return Array.from(keys);
};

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

            <div class="mt-3 pt-3 border-t border-amber-200/80 flex flex-wrap items-center gap-2 text-xs text-amber-900">
                <span>🔐 Для парсингу файлу необхідно увійти як адміністратор:</span>
                <code class="font-mono bg-white/80 px-2 py-0.5 rounded border border-amber-200 text-gray-700">login: admin</code>
                <code class="font-mono bg-white/80 px-2 py-0.5 rounded border border-amber-200 text-gray-700">pass: 123456</code>
            </div>
        </div>
        <div class="form flex-1 flex flex-col justify-center gap-3  w-full max-w-md mx-auto ">
            <div class="flex flex-col space-y-2">
                <label class="text-sm font-medium text-gray-700">Выберите файл с компьютера (CSV, JSON):</label>
                <input
                    type="file"
                    ref="fileInput"
                    @change="handleUploadFile"
                    accept=".csv, .json"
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
                class="w-full px-4 py-2 bg-blue-600 text-white rounded disabled:bg-gray-400 font-medium">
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
                <table v-else-if="fileExtension === 'json'" class="w-full text-left text-sm min-w-[650px]">
                    <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th class="p-3 border-b font-semibold w-1/5">Ключ</th>
                        <th class="p-3 border-b font-semibold">Значение</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                    <tr v-for="item in parsedData" :key="item.row" class="hover:bg-gray-50 align-top">
                        <td class="p-3 font-bold text-gray-800">{{ item.row }}</td>
                        <td class="p-3">
                            <!-- Випадок 1: Вкладений об'єкт з під-об'єктами (наприклад, datasets) -->
                            <div v-if="getDynamicHeaders(parseJsonData(item.data)).length > 0" class="overflow-x-auto">
                                <table class="w-full text-xs border border-gray-200 rounded-lg overflow-hidden">
                                    <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                                    <tr>
                                        <!-- Перша колонка завжди для ключа елемента (customers, orders) -->
                                        <th class="p-2 text-left font-semibold">Элемент</th>

                                        <!-- ДИНАМІЧНІ ЗАГОЛОВКИ (fields, active тощо) -->
                                        <th
                                            v-for="header in getDynamicHeaders(parseJsonData(item.data))"
                                            :key="header"
                                            class="p-2 text-left font-semibold capitalize"
                                        >
                                            {{ header }}
                                        </th>
                                    </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr v-for="(nestedObj, nestedKey) in parseJsonData(item.data)" :key="nestedKey">
                                        <!-- Назва вкладеного елемента -->
                                        <td class="p-2 font-mono font-bold text-blue-700 align-top">
                                            {{ nestedKey }}
                                        </td>

                                        <!-- ДИНАМІЧНІ КОМІРКИ під кожен <th> -->
                                        <td
                                            v-for="header in getDynamicHeaders(parseJsonData(item.data))"
                                            :key="header"
                                            class="p-2 align-top"
                                        >
                                            <!-- Якщо значення — масив (наприклад, fields) -->
                                            <ul v-if="Array.isArray(nestedObj?.[header])" class="space-y-1 font-mono text-gray-700">
                                                <li v-for="(el, idx) in nestedObj[header]" :key="idx">
                                            <span v-if="isPlainObject(el)">
                                                {{ Object.values(el).join(' — ') }}
                                            </span>
                                                    <span v-else>{{ el }}</span>
                                                </li>
                                            </ul>

                                            <!-- Якщо значення — boolean (наприклад, active: true/false) -->
                                            <span
                                                v-else-if="typeof nestedObj?.[header] === 'boolean'"
                                                :class="nestedObj[header] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                                class="px-2 py-0.5 rounded-full font-medium"
                                            >
                                        {{ nestedObj[header] }}
                                    </span>

                                            <!-- Якщо значення — інший об'єкт -->
                                            <pre v-else-if="isPlainObject(nestedObj?.[header])" class="text-[11px] text-gray-600">{{ JSON.stringify(nestedObj[header], null, 2) }}</pre>

                                            <!-- Якщо просте значення (рядок, число) або поле відсутнє -->
                                            <span v-else class="text-gray-800">
                                        {{ nestedObj?.[header] ?? '—' }}
                                    </span>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Випадок 2: Простий плоский об'єкт (наприклад, { "version": "1.0", "author": "Admin" }) -->
                            <ul v-else-if="isPlainObject(parseJsonData(item.data))" class="list-none space-y-1 text-xs">
                                <li v-for="(value, key) in parseJsonData(item.data)" :key="key">
                                    <span class="font-semibold text-gray-600">{{ key }}:</span>
                                    {{ typeof value === 'object' ? JSON.stringify(value) : value }}
                                </li>
                            </ul>

                            <!-- Випадок 3: Звичайний рядок, число або масив -->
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
