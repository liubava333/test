<script setup>
import { ref, computed, watch, reactive, provide, toRefs } from 'vue';
import { useRoute } from 'vue-router';
import { useShopStore } from '@/stores/shopStore';
import ViewedProducts from "./ViewedProducts.vue";
import FavoriteButton from '@/components/shop/FavoriteButton.vue';

const state = reactive({count:0})
// let {count} =state
// count = 1;


const {count } = toRefs(state)
console.log(count)
const route = useRoute();
const store = useShopStore();
const isLoading = ref(true);
const errorMessage = ref('');
const selectedQuantity = ref(1);

const fetchProduct = async (id) => {
    isLoading.value = true;
    errorMessage.value = '';
    selectedQuantity.value = 1;

    try {
        await store.fetchProduct(id);
    } catch (error) {
        console.error('Помилка завантаження товару:', error);
        errorMessage.value = error.response?.status === 404
            ? 'Товар не знайдено або його вже видалено.'
            : 'Не вдалося завантажити дані товару.';
    } finally {
        isLoading.value = false;
    }
};

// Слідкуємо за зміною параметра :id у URL (важливо, якщо користувач клікне на інший товар у блоці "Ви переглядали")
// якщо URL зміниться на /product/5,на екрані залишиться старий товар №2, бо компонент не перестворюється
watch( // і onMounted вдруге не запускається.
    () => route.params.id, // стежить тільки за одним параметром, який є не ref -> тому стрілкова функція
    (newId) => {
        if (newId) {
            fetchProduct(newId);
        }
    },
    { immediate: true }
);

const increaseQty = () => {
    if (store.product && selectedQuantity.value < store.product.quantity) {
        selectedQuantity.value++;
    }
};
const decreaseQty = () => {
    if (selectedQuantity.value > 1) {
        selectedQuantity.value--;
    }
};
const handleAddToCart = () => {
    if (!store.product) return;
    store.addToCart(store.product, selectedQuantity.value);
    alert(`Додано "${store.product.name}" (${selectedQuantity.value} шт.) у кошик!`);
};

// Перевірка та перемикання "Обраного" (localStorage)
// const favorites = ref(JSON.parse(localStorage.getItem('favorites') || '[]'));

const isFavorite = computed(() => { // Vue відстежує всі реактивні змінні всередині computed і перераховує
    // результат лише тоді, коли одна з них змінюється
    console.log('isFavorite: ')
    console.log(store.product ? store.favorites.some(item => item.id === store.product.id) : false)
    return store.product ? store.favorites.some(item => item.id === store.product.id) : false;
});

const toggleFavorite = () => {
    if (!store.product) return;

    if (isFavorite.value) {
        store.favorites = store.favorites.filter(item => item.id !== store.product.id);
    } else {
        store.toggleFavorite(store.product);
    }
    localStorage.setItem('favorites', JSON.stringify(store.favorites));
};

</script>
<template>
<!--    <ChildComponent/>-->
    <div class="product-page">
        <!-- Кнопка повернення назад -->
        <div class="breadcrumbs">
            <router-link to="/" class="back-link">← Повернутися до каталогу</router-link>
        </div>

        <!-- 1. Стан завантаження -->
        <div v-if="isLoading" class="status-box">
            <div class="spinner"></div>
            <p>Завантаження інформації про товар...</p>
        </div>

        <!-- 2. Стан помилки (наприклад, 404 товар не знайдено) -->
        <div v-else-if="errorMessage" class="status-box error">
            <h2>Упс!</h2>
            <p>{{ errorMessage }}</p>
            <router-link to="/" class="btn-primary">На головну</router-link>
        </div>

        <!-- 3. Основна картка товару -->
        <div v-else-if="store.product" class="product-container">
            <!-- Ліва колонка: Фото товару -->
            <div class="product-gallery">
                <img
                    :src="store.product.image || 'https://picsum.photos'"
                    :alt="store.product.name"
                    class="main-image"
                />
            </div>

            <!-- Права колонка: Деталі та дії -->
            <div class="product-details">
                <span class="category-badge">{{ store.product.category }}</span>
                <h1 class="product-title">{{ store.product.name }}</h1>

                <div class="stock-status" :class="store.product.quantity > 0 ? 'in-stock' : 'out-of-stock'">
                    <span v-if="store.product.quantity > 0">
                        ✓ В наявності ({{ store.product.quantity }} шт.)
                    </span>
                    <span v-else>
                        ✕ Немає в наявності
                    </span>
                </div>

                <div class="price-block">
                    {{ store.product.price }} ₴
                </div>

                <p class="product-description">
                    {{ store.product.description || 'Якісний товар з офіційною гарантією та швидкою доставкою по Україні.' }}
                </p>

                <!-- Вибір кількості та кнопки дій -->
                <div v-if="store.product.quantity > 0" class="actions-block">
                    <div class="quantity-selector">
                        <button @click="decreaseQty" :disabled="selectedQuantity <= 1">−</button>
                        <span>{{ selectedQuantity }}</span>
                        <button @click="increaseQty" :disabled="selectedQuantity >= store.product.quantity">+</button>
                    </div>

                    <button class="btn-primary btn-buy" @click="handleAddToCart">
                        🛒 Додати в кошик
                    </button>

                    <FavoriteButton :product="store.product" />
                </div>

                <div v-else class="actions-block">
                    <button class="btn-primary" disabled>Товар закінчився</button>
                </div>
            </div>
        </div>
        <ViewedProducts></ViewedProducts>


    </div>
</template>

<style scoped>
.product-page {
    max-width: 1100px;
    margin: 0 auto;
    padding: 24px 20px;
}

.breadcrumbs {
    margin-bottom: 24px;
}

.back-link {
    color: #4b5563;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.15s;
}

.back-link:hover {
    color: #2563eb;
}

.status-box {
    text-align: center;
    padding: 60px 20px;
    background: #f9fafb;
    border-radius: 12px;
}

.product-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    background: #ffffff;
    padding: 32px;
    border-radius: 16px;
    border: 1px solid #e5e7eb;
}

@media (max-width: 768px) {
    .product-container {
        grid-template-columns: 1fr;
        gap: 24px;
        padding: 20px;
    }
}

.product-gallery {
    background: #f9fafb;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    min-height: 360px;
}

.main-image {
    max-width: 100%;
    max-height: 380px;
    object-fit: contain;
}

.product-details {
    display: flex;
    flex-direction: column;
}

.category-badge {
    align-self: flex-start;
    background: #eff6ff;
    color: #2563eb;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    padding: 4px 10px;
    border-radius: 6px;
    margin-bottom: 12px;
}

.product-title {
    font-size: 28px;
    font-weight: 700;
    color: #111827;
    margin: 0 0 12px 0;
}

.stock-status {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 20px;
}

.in-stock {
    color: #16a34a;
}

.out-of-stock {
    color: #dc2626;
}

.price-block {
    font-size: 32px;
    font-weight: 800;
    color: #1f2937;
    margin-bottom: 20px;
}

.product-description {
    color: #4b5563;
    line-height: 1.6;
    margin-bottom: 32px;
}

.actions-block {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: auto;
}

.quantity-selector {
    display: flex;
    align-items: center;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    overflow: hidden;
}

.quantity-selector button {
    width: 38px;
    height: 44px;
    border: none;
    background: #f9fafb;
    font-size: 18px;
    cursor: pointer;
    transition: background-color 0.15s;
}

.quantity-selector button:hover:not(:disabled) {
    background: #e5e7eb;
}

.quantity-selector button:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.quantity-selector span {
    width: 44px;
    text-align: center;
    font-weight: 600;
}

.btn-primary {
    background-color: #2563eb;
    color: #ffffff;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: background-color 0.2s, transform 0.1s;
}

.btn-primary:hover:not(:disabled) {
    background-color: #1d4ed8;
}

.btn-primary:active:not(:disabled) {
    transform: scale(0.97);
}

.btn-primary:disabled {
    background-color: #9ca3af;
    cursor: not-allowed;
}

.btn-buy {
    flex-grow: 1;
}

</style>
