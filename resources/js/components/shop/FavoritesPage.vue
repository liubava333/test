<script setup>
import { ref, onMounted } from 'vue';
// Якщо ви зберігаєте обране в Pinia store, розкоментуйте рядок нижче:
import { useShopStore } from '@/stores/shopStore';
const store = useShopStore();

// Локальний стан для прикладу (або беріть напряму зі store.favorites)
const favorites = ref([]);

// Завантаження списку при відкритті сторінки (наприклад, з localStorage або API)
onMounted(() => {
    const saved = localStorage.getItem('favorites');
    if (saved) {
        favorites.value = JSON.parse(saved);
    }
});

// Видалення товару зі списку обраних
const removeFromFavorites = (productId) => {
    favorites.value = favorites.value.filter(item => item.id !== productId);
    localStorage.setItem('favorites', JSON.stringify(favorites.value));
};

// Додавання в кошик
const moveToCart = (product, quantity) => {
    store.addToCart(product, quantity);
    alert(`Товар "${product.name}" додано в кошик!`);
};
</script>
<template>
    <div class="wishlist-page">
        <div class="page-header">
            <h1>Обрані товари</h1>
            <span v-if="favorites.length > 0" class="count-badge">
                {{ favorites.length }} шт.
            </span>
        </div>

        <!-- 1. Якщо список порожній -->
        <div v-if="favorites.length === 0" class="empty-state">
            <p class="empty-icon">❤️</p>
            <h2>Список обраного порожній</h2>
            <p>Натискайте на сердечко біля товарів у каталозі, щоб зберегти їх тут.</p>
            <router-link to="/" class="btn-primary">
                Перейти до каталогу
            </router-link>
        </div>

        <!-- 2. Сітка товарів, які сподобалися -->
        <div v-else class="products-grid">
            <div v-for="product in favorites" :key="product.id" class="product-card">
                <!-- Кнопка видалення з обраного -->
                <button
                    class="btn-remove"
                    @click.stop.prevent="removeFromFavorites(product.id)"
                    title="Видалити з обраного"
                >
                    ✕
                </button>

                <!-- Картинка товару -->
                <div class="image-wrapper">
                    <img
                        :src="product.image || 'https://picsum.photos'"
                        :alt="product.name"
                        class="product-image"
                    />
                </div>

                <!-- Інформація про товар -->
                <div class="product-info">
                    <span class="product-category">{{ product.category }}</span>
                    <h3 class="product-title">{{ product.name }}</h3>
                    <p class="product-price">{{ product.price }} ₴</p>

                    <button
                        class="btn-primary btn-cart"
                        @click="moveToCart(product, 1)"
                        :disabled="product.quantity <= 0"
                    >
                        {{ product.quantity > 0 ? 'В кошик' : 'Немає в наявності' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.wishlist-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 24px;
}

.page-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
}

.page-header h1 {
    font-size: 26px;
    font-weight: 700;
    color: #1f2937;
    margin: 0;
}

.count-badge {
    background-color: #e5e7eb;
    color: #374151;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 14px;
    font-weight: 600;
}

/* Порожній стан */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: #f9fafb;
    border-radius: 12px;
    border: 1px dashed #d1d5db;
}

.empty-icon {
    font-size: 48px;
    margin-bottom: 12px;
}

/* Адаптивна сітка карток */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 24px;
}

.product-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: box-shadow 0.2s ease, transform 0.2s ease;
}

.product-card:hover {
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.btn-remove {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: none;
    background: rgba(255, 255, 255, 0.9);
    color: #6b7280;
    font-size: 14px;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    transition: background-color 0.2s, color 0.2s, transform 0.1s;
    z-index: 10;
}

.btn-remove:hover {
    background-color: #fee2e2;
    color: #dc2626;
}

.btn-remove:active {
    transform: scale(0.9);
}

.image-wrapper {
    width: 100%;
    height: 200px;
    background-color: #f3f4f6;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: contain; /* Щоб фото товарів не обрізалися по краях */
    padding: 12px;
}

.product-info {
    padding: 16px;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
}

.product-category {
    font-size: 12px;
    color: #6b7280;
    text-transform: uppercase;
    margin-bottom: 4px;
}

.product-title {
    font-size: 16px;
    font-weight: 600;
    color: #111827;
    margin: 0 0 8px 0;
}

.product-price {
    font-size: 18px;
    font-weight: 700;
    color: #2563eb;
    margin: auto 0 16px 0;
}

/* Кнопки з ефектами hover та active */
.btn-primary {
    display: inline-block;
    text-align: center;
    background-color: #2563eb;
    color: #ffffff;
    padding: 10px 16px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: background-color 0.2s ease, transform 0.1s ease;
}

.btn-primary:hover:not(:disabled) {
    background-color: #1d4ed8;
}

.btn-primary:active:not(:disabled) {
    background-color: #1e40af;
    transform: scale(0.97);
}

.btn-primary:disabled {
    background-color: #9ca3af;
    cursor: not-allowed;
}

.btn-cart {
    width: 100%;
}
</style>
