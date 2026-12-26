<script setup>
import { ref, onMounted } from 'vue';
import { useShopStore } from '@/stores/shopStore';
import { useToast } from '@/composables/useToast';

const store = useShopStore();
const favorites = ref([]);
const { showToast } = useToast();

const removeFromFavorites = (productId) => {
    favorites.value = favorites.value.filter(item => item.id !== productId);
    localStorage.setItem('favorites', JSON.stringify(favorites.value));
};
const isInCart = (productId) => {
    return store.cart.some(item => item.id === productId);
};

const moveToCart = (product, qty = 1) => {
    if (isInCart(product.id)) {
        store.removeFromCart(product.id);
        showToast(
            { before: 'Товар ', bold: `"${product.name}"`, after: ' видалено з кошику!' },
            'info'
        );
    } else {
        store.addToCart(product, qty);
        showToast(
            { before: 'Товар ', bold: `"${product.name}"`, after: ' додано в кошик!' },
            'success'
        );
    }
};

onMounted(() => {
    const saved = localStorage.getItem('favorites');
    if (saved) {
        favorites.value = JSON.parse(saved);
    }
});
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
                <router-link :to="`/product/${product.id}`">
                    <div class="image-wrapper">
                    <img
                        :src="product.image || 'https://picsum.photos'"
                        :alt="product.name"
                        class="product-image"
                    />
                </div>
                </router-link>

                <!-- Інформація про товар -->
                <div class="product-info">
                    <span class="product-category">{{ product.category }}</span>
                    <router-link :to="`/product/${product.id}`"><h3 class="product-title">{{ product.name }}</h3></router-link>
                    <p class="product-price">{{ product.price }} ₴</p>
                    <button
                        type="button"
                        class="btn-primary btn-cart"
                        :class="{ 'btn-in-cart': isInCart(product.id) }"
                        @click="moveToCart(product, 1)"
                        :disabled="product.stock !== undefined && product.quantity >= product.stock || product.quantity <= 0"
                        :title="product.quantity >= product.stock ? 'Більше немає в наявності' : 'Додати ще 1'"
                    >
                        <template v-if="product.quantity <= 0">
                            Немає в наявності
                        </template>
                        <template v-else-if="isInCart(product.id)">
                            Вже в кошику
                        </template>
                        <template v-else>
                            В кошик
                        </template>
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

.products-grid {
    display: grid;
    /* Автоматично ставить картки в рядок (мінімум 250px на картку) і переносить на новий рядок */
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 24px;
    width: 100%;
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
.btn-in-cart {
    background-color: #9ca3af; /* Сірий колір (Tailwind gray-400) */
    border-color: #9ca3af;
    color: #ffffff;
    cursor: pointer;
}

.btn-in-cart:hover {
    background-color: #9ca3af;
}
</style>
