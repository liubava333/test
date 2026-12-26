<script setup>
import { computed } from 'vue';
import { useShopStore } from '@/stores/shopStore';

const props = defineProps({
    product: {
        type: Object,
        required: true
    }
});
const store = useShopStore();
const isFavorite = computed(() => {
    if (!props.product?.id) return false;
    return store.favorites.some(item => item.id === props.product.id);
});
const handleToggle = () => {
    if (!props.product) return;
    store.toggleFavorite(props.product);
};
</script>

<template>
    <button
        type="button"
        class="btn-favorite"
        :class="{ active: isFavorite }"
        @click.prevent.stop="handleToggle"
        :title="isFavorite ? 'Видалити з обраного' : 'В обране'"
        :aria-label="isFavorite ? 'Видалити з обраного' : 'В обране'"
    >
        {{ isFavorite ? '❤️' : '🤍' }}
    </button>
</template>

<style scoped>
/* Кнопка Избранного (сердечко) */
.btn-favorite {
    background: #ffffff;
    border: none;
    width: 38px;
    height: 38px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 16px;
    transition: background 0.2s, transform 0.1s;
}

.btn-favorite:hover {
    background: #e5e7eb;
}

</style>
