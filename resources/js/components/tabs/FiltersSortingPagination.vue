<script>
import {ref, reactive, onMounted, watch, onUnmounted} from 'vue';
import axios from 'axios'; // Или ваш настроенный клиент API
import debounce from 'lodash-es/debounce'
export default {
    name: "FiltersSortingPagination",
    setup() {
        // Данные
        const orders = ref([]);
        const pagination = ref({});
        const searchInput = ref('')

        // Реактивные параметры фильтрации и сортировки
        const filters = reactive({
            search: '',
            sort_by: 'id',
            sort_order: 'desc',
            page: 1
        });

        // Дебаунс для обновления свойства search в основном объекте фильтров
        const debouncedUpdateSearch = debounce((newValue) => {
            filters.search = newValue
            filters.page = 1 // При новом поиске всегда сбрасываем на 1-ю страницу
        }, 500)

        // Запрос к бэкенду
        const fetchOrders = async () => {
            try {
                const response = await axios.get('/api/orders', {params: filters});
                orders.value = response.data.data;
                pagination.value = {
                   // current_page: response.tabs.current_page,
                    last_page: response.data.last_page
                };
            } catch (error) {
                console.error("Ошибка при загрузке заказов:", error);
            }
        };
        // Логика сортировки
        const sortBy = (field) => {
            if (filters.sort_by === field) {
                // Переключаем направление, если кликнули на то же поле
                filters.sort_order = filters.sort_order === 'asc' ? 'desc' : 'asc';
            } else {
                // Если новое поле — ставим по умолчанию asc
                filters.sort_by = field;
                filters.sort_order = 'asc';
            }
            filters.page = 1; // Сбрасываем на первую страницу при смене сортировки
            fetchOrders();
        };

        // Иконки сортировки
        const renderSortIcon = (field) => {
            if (filters.sort_by !== field) return '↕️';
            return filters.sort_order === 'asc' ? '🔼' : '🔽';
        };

        // Смена страницы
        const changePage = (page) => {
            filters.page = page;
            fetchOrders();
        };
        // 3. Следим за изменением переменной поиска
        watch(searchInput, (newValue) => {
            debouncedUpdateSearch(newValue)
        })
        // 5. Следим за ВСЕМ объектом filters.
        // Как только в нем что-то меняется (search, page, sort) — сразу дергаем API.
        watch(filters, () => {
            fetchOrders()
        }, { immediate: true }) // immediate: true сделает первый запрос при загрузке компонента

        // Загрузка при старте
        onMounted(() => {
            fetchOrders();
        });
        onUnmounted(() => {
            debouncedUpdateSearch.cancel();
        })
        return {
            filters,
            fetchOrders,
            renderSortIcon,
            changePage,
            sortBy,
            orders,
            pagination,
            searchInput
        }
    }
}
</script>
<template>
    <div class="p-6">
        <!-- Блок фильтрации -->
        <div class="mb-4">
            <input
                v-model="searchInput"
                type="text"
                placeholder="Поиск по имени или status..."
                class="border p-2 rounded w-full max-w-md"
            />
        </div>

        <!-- Таблица -->
        <table class="min-w-full bg-white border border-gray-200">
            <thead>
            <tr class="bg-gray-100 text-left">
                <!-- Заголовки с функцией сортировки -->
                <th @click="sortBy('id')" class="p-3 cursor-pointer hover:bg-gray-200">
                    ID {{ renderSortIcon('id') }}
                </th>
                <th @click="sortBy('customer_name')" class="p-3 cursor-pointer hover:bg-gray-200">
                    Имя {{ renderSortIcon('customer_name') }}
                </th>
                <th @click="sortBy('total_amount')" class="p-3 cursor-pointer hover:bg-gray-200">
                    Total amount {{ renderSortIcon('total_amount') }}
                </th>
                <th @click="sortBy('status')" class="p-3 cursor-pointer hover:bg-gray-200">
                    Status {{ renderSortIcon('status') }}
                </th>
            </tr>
            </thead>
            <tbody>
            <tr v-for="order in orders" :key="order.id" class="border-b">
                <td class="p-3">{{ order.id }}</td>
                <td class="p-3">{{ order.customer_name }}</td>
                <td class="p-3">{{ order.total_amount }}</td>
                <td class="p-3">{{ order.status }}</td>
            </tr>
            <tr v-if="orders.length === 0">
                <td colspan="3" class="p-3 text-center text-gray-500">Ничего не найдено</td>
            </tr>
            </tbody>
        </table>

        <!-- Простая пагинация -->
        <div class="mt-4 flex gap-2">
            <button
                :disabled="filters.page === 1"
                @click="changePage(filters.page--)"
                class="px-4 py-2 bg-blue-500 text-white rounded disabled:bg-gray-300"
            >
                Назад
            </button>
            <button
                :disabled="filters.page === pagination.last_page"
                @click="changePage(filters.page++)"
                class="px-4 py-2 bg-blue-500 text-white rounded disabled:bg-gray-300"
            >
                Вперед
            </button>
        </div>
    </div>
</template>

<style scoped>

</style>
