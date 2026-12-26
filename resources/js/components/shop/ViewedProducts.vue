<script setup>
import { useShopStore } from '@/stores/shopStore';
import { ref, onMounted, onUnmounted, watch, nextTick } from "vue";
import FavoriteButton from '@/components/shop/FavoriteButton.vue';
import BaseModal from '@/components/shop/BaseModal.vue';

const store = useShopStore()
const scrollContainer = ref(null); // Посилання на контейнер для плавної прокрутки кнопками
// null бо в нас не строка, а посилання на контейнер. а це не є строкою
const canScrollLeft = ref(false);
const canScrollRight = ref(false);
const checkScroll = () => {
    const el = scrollContainer.value;
    if (!el) return;
    // Якщо прокручено хоча б на 2px вправо — є куди гортати вліво
    canScrollLeft.value = el.scrollLeft > 2;

    // Якщо поточна прокрутка + видима ширина менші за повну ширину контенту (з запасом 2px на округлення)
    canScrollRight.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 2;
};
const scrollLeft = () => {
    if (scrollContainer.value) {
        scrollContainer.value.scrollBy({ left: -260, behavior: 'smooth' });
    }
};

const scrollRight = () => {
    if (scrollContainer.value) {
        scrollContainer.value.scrollBy({ left: 260, behavior: 'smooth' });
    }
};
// Перевіряємо стрілки при першому рендері та при зміні розміру екрана

const isConfirmOpen = ref(false);
onMounted(() => {
    checkScroll();
    window.addEventListener('resize', checkScroll);
});
const openConfirmModal = () => {
    isConfirmOpen.value = true;
};

// 2. Клік по кнопці «Так, очистити» всередині модального вікна -> очищає історію та закриває вікно
const confirmClearHistory = () => {
    store.clearViewed();        // Викликаємо метод очищення зі стору
    isConfirmOpen.value = false; // Закриваємо модалку
};

onUnmounted(() => {
    window.removeEventListener('resize', checkScroll);
});

// Перераховуємо стрілки, якщо кількість переглянутих товарів змінилася
watch(
    () => store.viewedProducts.length,
    async () => {
        await nextTick(); // заставляє код чекати, поки Vue домалює нові картки в DOM
        checkScroll();
    }
);

</script>
<template>
    <!-- Показуємо блок лише тоді, коли є хоча б один переглянутий товар -->
    <section v-if="store.viewedProducts.length > 0" class="viewed-section">
        <div class="section-header">
            <h2 class="section-title">Ви нещодавно переглядали</h2>

            <div class="header-actions">
                <button @click="openConfirmModal">Очистити</button>
                <BaseModal :is-open="isConfirmOpen" @close="isConfirmOpen = false">
                    <template #header>
                        <h3>Очистити історію переглядів?</h3>
                    </template>

                    <p>Усі нещодавно переглянуті товари будуть видалені зі списку.</p>

                    <template #footer>
                        <button @click="isConfirmOpen = false">Скасувати</button>
                        <button @click="confirmClearHistory">Так, очистити</button>
                    </template>
                </BaseModal>
                <div class="scroll-buttons">
                    <button class="btn-nav" :class="{ active: canScrollLeft }" :disabled="!canScrollLeft"
                            @click="scrollLeft" aria-label="Вліво">‹</button>
                    <button class="btn-nav" :class="{ active: canScrollRight }" :disabled="!canScrollRight"
                            @click="scrollRight" aria-label="Вправо">›</button>
                </div>
            </div>
        </div>

        <!-- Горизонтальна стрічка карток -->
        <div ref="scrollContainer" class="horizontal-scroll-list flex overflow-x-auto " @scroll="checkScroll">
            <div
                v-for="product in store.viewedProducts"
                :key="product.id"
                class="viewed-card"
            >
                <router-link :to="`/product/${product.id}`" class="card-link">
                    <div class="image-box">
                        <img
                            :src="product.image || 'https://picsum.photos'"
                            :alt="product.name"
                            class="product-img"
                            loading="lazy"
                        />
                    </div>
                    <div class="card-body">
                        <div class="product-info">
                            <h3 class="product-name" :title="product.name">
                                {{ product.name }}
                            </h3>
                            <p class="product-price">{{ product.price }} ₴</p>
                        </div>

                        <FavoriteButton :product="product" />
                    </div>
                </router-link>
            </div>
        </div>
    </section>
</template>
<style scoped>
.viewed-section {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 20px;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.section-title {
    font-size: 20px;
    font-weight: 700;
    color: #1f2937;
    margin: 0;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 16px;
}

.btn-clear {
    background: transparent;
    border: none;
    color: #6b7280;
    font-size: 13px;
    cursor: pointer;
    text-decoration: underline;
    transition: color 0.15s;
}

.btn-clear:hover {
    color: #dc2626;
}

.scroll-buttons {
    display: flex;
    gap: 8px;
}

.btn-nav {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 1px solid #d1d5db;
    background: #f9fafb;
    color: #9ca3af; /* Тьмяний сірий колір, коли гортати нікуди */
    font-size: 18px;
    line-height: 1;
    cursor: not-allowed;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background-color 0.15s, border-color 0.15s, color 0.15s, transform 0.1s;
}

/* Синій колір, коли в цей бік є товари (клас .active через крапку!) */
.btn-nav.active {
    background-color: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    cursor: pointer;
}

.btn-nav.active:hover {
    background-color: #1d4ed8;
    border-color: #1d4ed8;
}

/* Ефект натискання мишкою (псевдоклас :active через двокрапку) */
.btn-nav.active:active {
    transform: scale(0.92);
}

/* Горизонтальний контейнер із прихованим скролбаром */
.horizontal-scroll-list {
    display: flex;
    gap: 16px;
    overflow-x: auto;
    scroll-behavior: smooth;
    padding-bottom: 8px;
    scrollbar-width: none; /* Firefox */
}

.horizontal-scroll-list::-webkit-scrollbar {
    display: none; /* Chrome, Safari, Edge */
}

/* Фіксована ширина картки, щоб вони вишиковувалися в ряд */
.viewed-card {
    flex: 0 0 200px;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    overflow: hidden;
    transition: box-shadow 0.2s ease, transform 0.2s ease;
}

.viewed-card:hover {
    box-shadow: 0 6px 12px -2px rgba(0, 0, 0, 0.08);
    transform: translateY(-2px);
}

.card-link {
    text-decoration: none;
    color: inherit;
    display: flex;
    flex-direction: column;
    height: 100%;
}

.image-box {
    width: 100%;
    height: 140px;
    background: #f9fafb;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 10px;
}

.product-img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.card-body {
    padding: 12px;
    display: flex;
    flex-direction: row; /* Ставимо текстовий блок і кнопку в рядок */
    justify-content: space-between; /* Розводимо текст вліво, а кнопку вправо */
    align-items: center; /* Вирівнюємо по вертикалі (можна замінити на flex-start, щоб кнопка була зверху) */
    gap: 8px; /* Відступ між текстом і кнопкою */
    flex-grow: 1;
}

.product-info {
    display: flex;
    flex-direction: column; /* Назва і ціна залишаються у стовпчик */
    min-width: 0; /* Важливо, щоб довга назва товару коректно обрізалася і не виштовхувала кнопку за межі картки */
}

.product-name {
    font-size: 14px;
    font-weight: 500;
    color: #111827;
    margin: 0 0 8px 0;
    /* Обрізаємо довгу назву в 2 рядки */
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

</style>
