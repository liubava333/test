<script setup>
import { ref, onMounted, watch } from 'vue'
import { useShopStore } from '@/stores/shopStore'
import ViewedProducts from "./ViewedProducts.vue";
import FavoriteButton from '@/components/shop/FavoriteButton.vue';
import BaseModal from '@/components/shop/BaseModal.vue';

const store = useShopStore()
const filters = ref({ category: '', price_from: '', price_to: '', page: 1, search: '' })
const pagination = ref({ last_page: 1 });
const fetchProducts = async () => {
    try {
        await store.fetchProducts(filters.value);
        pagination.value = {
            last_page: store.products.last_page
        };
    } catch (e) {
        console.log(e)
    }
}
const changePage = (page) => {
    if (page < 1 || page > pagination.value.last_page) return;
    filters.value.page = page;
};
watch(
    () => [filters.value.category, filters.value.price_from, filters.value.price_to, filters.value.search],
    () => {
        filters.value.page = 1;
    }
);

watch(filters, fetchProducts, { deep: true });

onMounted(() => fetchProducts())
</script>

<template>
    <div class="catalog-layout">
        <!-- Блок Фильтров -->
        <aside class="filters">
            <h3>Фильтры</h3>

            <div class="filter-group">
                <label>Категория</label>
                <select v-model="filters.category">
                    <option value="">Все категории</option>
                    <option value="Електроніка">Электроника</option>
                    <option value="Одяг">Одежда</option>
                    <option value="Взуття">Взуття</option>
                    <option value="Аксесуари">Аксесуари</option>
                </select>
            </div>

            <div class="filter-group">
                <label>Цена</label>
                <div class="price-inputs">
                    <input type="number" v-model.lazy="filters.price_from" placeholder="От">
                    <input type="number" v-model.lazy="filters.price_to" placeholder="До">
                </div>
            </div>
            <div class="filter-group">
                <label>Пошук за назвою</label>
                <div class="price-inputs">
                    <input type="text" v-model.lazy="filters.search" placeholder="Назва">
                </div>
            </div>
            <div class="form-actions">
            <button class="bg-blue-600 text-white px-4 py-2 rounded-lg transition duration-150 hover:bg-blue-700 active:bg-blue-800 active:scale-95 disabled:opacity-50 disabled:pointer-events-none" @click="fetchProducts()">Шукати</button>
            </div>
        </aside>

        <!-- Сетка товаров -->
        <main v-if="store.products?.data?.length" class="products-grid">
            <router-link
                v-for="product in store.products['data']"
                :key="product.id"
                :to="`/product/${product.id}`"
                class="card"
            >

                <img
                    :src="product.image || 'https://picsum.photos'"
                    :alt="product.name"
                    class="w-full h-48 object-cover"
                />

                <div class="card-content">
                    <h3 class="product-title">{{ product.name }}</h3>
                    <p class="product-price">{{ product.price }} <span>UAH</span></p>
                </div>

                <!-- Блок с кнопками внизу карточки -->
                <div class="card-actions">
                    <FavoriteButton :product="product" />
                    <button class="btn-cart" @click.prevent.stop="store.addToCart(product, 1)"
                            :disabled="product.stock !== undefined && product.quantity >= product.stock"
                            :title="product.quantity >= product.stock ? 'Більше немає в наявності' : 'Додати ще 1'"
                    >
                        В корзину
                    </button>
                </div>
                <!-- Використовуємо BaseModal і наповнюємо його через слоти -->
                <BaseModal :is-open="store.isCartModalOpen" @close="store.isCartModalOpen = false">

                    <!-- Вставляємо свій заголовок у слот header -->
                    <template #header>
                        <h3>✅ Товар додано в кошик!</h3>
                    </template>

                    <!-- Усе, що тут — автоматично потрапить у головний <slot></slot> -->
                    <div class="added-product-info">
                        <p>Ви додали: <strong>{{ product.name }}</strong></p>
                        <p>Кількість: 1 шт.</p>
                    </div>

                    <!-- Вставляємо кнопки в слот footer -->
                    <template #footer>
                        <button
                            type="button"
                            class="cursor-pointer hover:text-blue-600 transition-colors"
                            @click="store.isCartModalOpen = false"
                        >
                            Продовжити покупки
                        </button>

                        <router-link
                            to="/checkout"
                            class="btn-primary cursor-pointer hover:text-blue-600 transition-colors"
                            @click="store.isCartModalOpen = false"
                        >
                            Перейти в кошик
                        </router-link>
                    </template>

                </BaseModal>
            </router-link>
            <!-- Простая пагинация -->
            <div class="mt-4 flex gap-2">
                <button
                    :disabled="filters.page === 1"
                    @click="changePage(filters.page - 1)"
                    class="px-4 py-2 bg-blue-500 text-white rounded disabled:bg-gray-300"
                >
                    Назад
                </button>
                <button
                    :disabled="filters.page === pagination.last_page"
                    @click="changePage(filters.page + 1)"
                    class="px-4 py-2 bg-blue-500 text-white rounded disabled:bg-gray-300"
                >
                    Вперед
                </button>
            </div>
        </main>
        <div v-else class="flex flex-col items-center justify-center py-16 text-center">
            <p class="text-lg font-medium text-gray-700 mb-3">
                Товарів поки що немає
            </p>
            <p class="text-sm text-gray-500 mb-3">
                Згенеруйте тестові дані у терміналі командою:
            </p>
            <code class="px-4 py-2 bg-gray-900 text-emerald-400 rounded-lg text-sm font-mono">
                sail artisan migrate --seed
            </code>
        </div>
    </div>
    <ViewedProducts></ViewedProducts>
</template>
<style scoped>
/* Основной контейнер каталога */
.catalog-layout {
    display: grid;
    grid-template-columns: 260px 1fr; /* 260px зліва під фільтри, решта місця праворуч */
    gap: 30px;
    max-width: 1200px;
    width: 100%;
    margin: 0 auto;
    padding: 20px;
    align-items: start;
}
/* Стили сайдбара с фильтрами */
.filters {
    background: #ffffff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    border: 1px solid #eef2f5;
    height: fit-content;
}

.filters h3 {
    margin-top: 0;
    margin-bottom: 20px;
    font-size: 18px;
    font-weight: 600;
}

.filter-group {
    margin-bottom: 15px;
}

.filter-group label {
    display: block;
    font-size: 13px;
    color: #777;
    margin-bottom: 5px;
    font-weight: 500;
}

.filters select,
.filters input {
    width: 100%;
    padding: 10px;
    border: 1px solid #dcdcdc;
    border-radius: 8px;
    font-size: 14px;
    box-sizing: border-box;
    transition: border-color 0.2s;
}

.filters select:focus,
.filters input:focus {
    outline: none;
    border-color: #3b82f6;
}

.price-inputs {
    display: flex;
    gap: 10px;
}

/* Сетка товаров */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 25px;
}

/* Карточка товара */
.card {
    background: #ffffff;
    border: 1px solid #eef2f5;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.2s, box-shadow 0.2s;
    cursor: pointer;
    position: relative;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
}

/* Заглушка для фото (если картинок пока нет) */
.card-image-placeholder {
    height: 180px;
    background-color: #f3f4f6;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
}

/* Текстовый контент карточки */
.card-content {
    padding: 15px;
    flex-grow: 1;
}

.product-title {
    margin: 0 0 10px 0;
    font-size: 16px;
    font-weight: 600;
    line-height: 1.4;
    height: 44px; /* Ограничение высоты для двух строк текста */
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.product-price {
    font-size: 20px;
    font-weight: 700;
    color: #10b981; /* Зеленый цвет для цены */
    margin: 0;
}

.product-price span {
    font-size: 13px;
    font-weight: 500;
    color: #888;
}

/* Кнопки действий */
.card-actions {
    display: flex;
    gap: 10px;
    padding: 0 15px 15px 15px;
    align-items: center;
}

/* Кнопка "В корзину" */
.btn-cart {
    flex-grow: 1;
    background: #3b82f6; /* Приятный синий цвет */
    color: #fff;
    border: none;
    padding: 10px;
    font-weight: 600;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.2s;
}

.btn-cart:hover {
    background: #2563eb;
}

.product-price {
    font-size: 15px;
    font-weight: 700;
    color: #2563eb;
    margin: auto 0 0 0;
}
/* Адаптивность для мобильных экранов */
@media (max-width: 768px) {
    .catalog-layout {
        grid-template-columns: 1fr; /* Фильтры становятся сверху товаров */
        gap: 20px;
    }
}
</style>
