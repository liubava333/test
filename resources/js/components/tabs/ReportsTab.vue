<script setup>
import { reactive } from 'vue';
import { useReportSocket } from '@/composables/useReportSocket';
import { reportService } from "@/services/reportService";

const today = new Date().toISOString().split('T')[0];
const filters = reactive({
    start_date: today,
    end_date: today,
    status: '',
    type: 'export'
});
const { progress: reportProgress, status: fileGenerationStatus, isLoading, errorMessage, trackProgress } = useReportSocket();

const startReportGeneration = async () => {
    try {
        const response = await reportService.reportGenerate(filters);
        console.log(response)
        const generateReportId = response.data.id;

        trackProgress(generateReportId, {
            onCompleted: () => {
                console.log(`/api/reports/${generateReportId}/download`)
                // window.location.href = `/api/reports/${generateReportId}/download`
                downloadReportFile(generateReportId);
            }
        });
    } catch(error) {
        console.log('error')
        console.log(error)
        if (error.response?.status !== 403) {
            errorMessage.value = error.response?.data?.message || 'Не вдалося запустити генерацію звіту.';
        }
    }
};
const downloadReportFile = async (reportId) => {
    try {
        const response = await reportService.download(reportId);

        // Створюємо тимчасове посилання в пам'яті браузера для скачування
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `report_${reportId}.csv`);
        document.body.appendChild(link);
        link.click();

        // Прибираємо тимчасове посилання
        link.remove();
        window.URL.revokeObjectURL(url);
    } catch (error) {
        // Якщо спрацює ReportPolicy (403) — ваш перехоплювач Axios сам покаже Toast!
        console.error('Помилка під час завантаження звіту:', error);
    }
};
</script>

<template>
    <div class="font-instrument p-6 w-full max-w-4xl bg-white rounded-xl shadow-md  flex items-center flex-col justify-between">
        <h2 class="text-xl font-bold text-center w-full mb-4">Генератор отчетов</h2>
        <div class="max-w-2xl p-4 mb-6 bg-amber-50 border-l-4 border-amber-500 rounded-r-lg text-sm text-gray-800">
            <p class="font-semibold text-amber-900 mb-2">
                ⚙️ Перед початком генерації звіту переконайтеся, що виконані такі кроки:
            </p>

            <ol class="list-decimal list-inside space-y-2">
                <li>
                    Заповніть базу тестовими замовленнями:
                    <code class="px-2 py-0.5 bg-amber-100 rounded font-mono text-xs text-amber-950">sail artisan db:seed</code>
                </li>
                <li>
                    Запустіть воркер черг та WebSocket-сервер у терміналі:
                    <div class="mt-1.5 pl-4 space-y-1 font-mono text-xs text-gray-700">
                        <div class="bg-white/80 px-2.5 py-1 rounded border border-amber-200 w-fit">sail artisan queue:work</div>
                        <div class="bg-white/80 px-2.5 py-1 rounded border border-amber-200 w-fit">sail artisan reverb:start</div>
                    </div>
                </li>
                <li>
                    Обирати Дату початку - 1 рік тому
                </li>
            </ol>
        </div>
        <form class="form flex-1 flex flex-col justify-center gap-3">
            <div class="form-group">
                <label>Дата начала:</label>
                <input type="date" v-model="filters.start_date" required />
            </div>

            <div class="form-group">
                <label>Дата окончания:</label>
                <input type="date" v-model="filters.end_date" required />
            </div>

            <div class="form-group">
                <label>Статус заказа: </label>
                <select v-model="filters.status">
                    <option value="">Все статусы </option>
                    <option value="pending">Ожидает</option>
                    <option value="completed">Завершен</option>
                    <option value="cancelled">Отменен</option>
                </select>
            </div>

            <!-- Нижняя часть: Кнопка и статусы (уже отцентрированы) -->
            <div class="flex flex-col items-center w-full mt-auto">

                <button
                    type="submit"
                    @click.prevent="startReportGeneration"
                    :disabled="isLoading"
                    class="px-4 py-2 bg-blue-500 text-white rounded disabled:bg-gray-400 w-fit"
                >
                    {{ isLoading ? 'Формирование...' : 'Скачать отчет (CSV)' }}
                </button>

                <div class="mt-2 text-sm font-medium text-center min-h-[20px]">
                    <p v-if="fileGenerationStatus === 'processing'" class="text-yellow-600">
                        ⏳ Задача добавлена в очередь Laravel.
                    </p>
                    <p v-if="fileGenerationStatus === 'completed'" class="text-green-600">
                        ✅ Отчет успешно сгенерирован воркером!
                    </p>
                    <p v-if="fileGenerationStatus === 'error'" class="text-red-600">
                        ❌ Произошла ошибка.
                    </p>
                </div>
                <!-- Красивая линия прогресса на Tailwind CSS -->
                <span>{{ reportProgress }}%</span>
                <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                    <div
                        class="bg-blue-600 h-2.5 rounded-full transition-all duration-300 ease-out"
                        :style="{ width: reportProgress + '%' }"
                    ></div>
                </div>

            </div>
        </form>
    </div>
</template>

<style scoped>

</style>
