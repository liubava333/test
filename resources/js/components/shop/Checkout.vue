<script setup>
import { ref, computed } from 'vue'
import { useShopStore } from '/resources/js/stores/shopStore'
import { useAuthStore } from "../../stores/authStore.js";

const store = useShopStore();
const authStore = useAuthStore();
const currentStep = ref(1)
const isProcessing = ref(false);
const savedData = JSON.parse(sessionStorage.getItem('checkout_steps')) || {};
const checkoutData = ref({
    // Беремо збережений у sessionStorage, ІНАКШЕ беремо з профілю юзера, ІНАКШЕ пустий рядок
    email: savedData.email || authStore.user?.email || '',
    address: savedData.address || '',
});
const saveToSession = () => {
    sessionStorage.setItem('checkout_steps', JSON.stringify(checkoutData.value))
}

const totalCartAmount = computed(() => {
   //  return store.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    return 1;
})
const removeItem = (productId) => {
    store.removeFromCart(productId);
};
const increaseQuantity = (item) => {
    store.updateQuantity(item.id, 1);
};
const decreaseQuantity = (item) => {
    store.updateQuantity(item.id, -1);
};
const nextStep = () => { saveToSession(); currentStep.value++ }
const prevStep = () => { currentStep.value-- }
const submitOrder = async () => {
    if (isProcessing.value) return; // Додатковий захист від подвійного кліку

    isProcessing.value = true;

    try {
        const params = {
            email: checkoutData.value.email,
            amount: totalCartAmount.value,
            // Передаємо масив товарів із кошика
            items: store.cart.map(item => ({
                id: item.id,
                quantity: item.quantity
            }))
        };
        await store.createCheckoutSession(params);

        if (store.stripeUrl) {
            window.location.href = store.stripeUrl; // Перенаправляем пользователя на безопасную страницу оплаты Stripe
        } else {
            alert('Помилка: не вдалося отримати посилання на оплату.');
            isProcessing.value = false;
        }
    } catch (error) {
        console.log(error.response)
        console.error('Payment error:', error);

        // 1. Проверяем, пришел ли ответ с текстом ошибки от Laravel
        if (error.response && error.response.data && error.response.data.error) {
            // Выводим текст ошибки, который вернул сервер
            alert(error.response.data.error);
        } else {
            // 2. Если сервер "упал" (500) или нет сети, показываем стандартную заглушку
            alert('Сталася помилка при ініціалізації платежу. Спробуйте пізніше.');
        }
        isProcessing.value = false;
    }
}
</script>

<template>
    <!-- 1. Якщо кошик порожній (сума 0) — показуємо заглушку -->
    <div v-if="totalCartAmount <= 0" class="empty-cart">
        <h2>Ваша корзина пуста</h2>
        <p>Добавьте товары из каталога, чтобы оформить заказ.</p>

        <router-link to="/" class="btn-primary">Перейти в каталог</router-link>
    </div>
    <div v-else class="checkout-container">
        <!-- Индикатор шагов (Progress Bar) -->
        <div class="steps-progress">
            <!-- Крок 1: Кошик -->
            <div :class="['step-item', { active: currentStep >= 1, completed: currentStep > 1 }]">
                <span class="step-number">1</span>
                <span class="step-label">Корзина</span>
            </div>
            <div class="step-line" :class="{ active: currentStep > 1 }"></div>

            <div :class="['step-item', { active: currentStep >= 2, completed: currentStep > 2 }]">
                <span class="step-number">2</span>
                <span class="step-label">Контакты</span>
            </div>
            <div class="step-line" :class="{ active: currentStep > 2 }"></div>
            <div :class="['step-item', { active: currentStep >= 3, completed: currentStep > 3 }]">
                <span class="step-number">3</span>
                <span class="step-label">Доставка</span>
            </div>
            <div class="step-line" :class="{ active: currentStep > 3 }"></div>
            <div :class="['step-item', { active: currentStep === 4 }]">
                <span class="step-number">4</span>
                <span class="step-label">Оплата</span>
            </div>
        </div>

        <!-- Сама форма -->
        <div class="checkout-form">
            <div v-if="currentStep === 1" class="step-content">
                <h2>Шаг 1: Ваши товары в корзине</h2>

                <div class="cart-items-list">
                    <router-link v-for="item in store.cart" :key="item.id" :to="`/product/${item.id}`" class="cart-item">
                        <!-- Картинка товару -->
                        <img
                            :src="item.image || 'https://picsum.photos'"
                            :alt="item.name"
                            class="item-image"
                        />

                        <!-- Назва та ціна за одиницю -->
                        <div class="item-details">
                            <h3 class="item-name">{{ item.name }}</h3>
                            <span class="item-unit-price">{{ item.price }} ₴ / шт.</span>
                            {{item.stock}} сток
                        </div>

                        <!-- Зміна кількості (+ / -) -->
                        <div class="quantity-controls">
                            <button
                                class="btn-qty"
                                @click.stop.prevent="decreaseQuantity(item)"
                                :disabled="item.quantity <= 1"
                            >
                                −
                            </button>
                            <span class="qty-value">{{ item.quantity }}</span>
                            <button
                                class="btn-qty"
                                @click.stop.prevent="increaseQuantity(item)"
                                :disabled="item.stock !== undefined && item.quantity >= item.stock"
                                :title="item.quantity >= item.stock ? 'Більше немає в наявності' : 'Додати ще 1'"
                            >
                                +
                            </button>
                        </div>

                        <!-- Підсумок по конкретному товару -->
                        <div class="item-total">
                            {{ (item.price * item.quantity).toFixed(2) }} ₴
                        </div>

                        <!-- Кнопка видалення товару -->
                        <button
                            class="btn-delete"
                            @click.stop.prevent="removeItem(item.id)"
                            title="Удалить товар"
                        >
                            🗑
                        </button>
                    </router-link>
                </div>

                <!-- Підсумковий блок та кнопка "Далее" -->
                <div class="cart-footer">
                <div class="total-block">
                    <span>Итого к оплате:</span>
                    <strong class="total-price">{{ totalCartAmount.toFixed(2) }} ₴</strong>
                </div>

                <div class="form-actions">
                    <button class="btn-primary" @click="nextStep">Оформить заказ (Далее)</button>
                </div>
            </div>
            </div>
            <!-- ШАГ 1: Контакты -->
            <div v-if="currentStep === 2" class="step-content">
                <h2>Шаг 2: Контактные данные</h2>
                <div class="input-group">
                    <label>Электронная почта</label>
                    <input
                        type="email"
                        v-model="checkoutData.email"
                        @input="saveToSession"
                        placeholder="example@mail.com"
                    >
                </div>
                <div class="form-actions right-only">
                    <button class="btn-secondary" @click="prevStep">Назад</button>
                    <button class="btn-primary" @click="nextStep" :disabled="!checkoutData.email">Далее</button>
                </div>
            </div>

            <!-- ШАГ 2: Доставка -->
            <div v-if="currentStep === 3" class="step-content">
                <h2>Шаг 3: Адрес доставки</h2>
                <div class="input-group">
                    <label>Полный адрес</label>
                    <input
                        type="text"
                        v-model="checkoutData.address"
                        @input="saveToSession"
                        placeholder="Город, улица, дом, квартира"
                    >
                </div>
                <div class="form-actions">
                    <button class="btn-secondary" @click="prevStep">Назад</button>
                    <button class="btn-primary" @click="nextStep" :disabled="!checkoutData.address">Далее</button>
                </div>
            </div>

            <!-- ШАГ 3: Оплата -->
            <div v-if="currentStep === 4" class="step-content">
                <h2>Шаг 4: Оплата картой</h2>

                <div class="total-summary">
                    <span>Сумма к оплате:</span>
                    <strong>{{ totalCartAmount }} USD</strong>
                </div>
                <div class="form-actions">
                    <button class="btn-secondary" @click="prevStep" :disabled="isProcessing">Назад</button>
                    <button class="btn-submit" @click="submitOrder" :disabled="isProcessing">
                        {{ isProcessing ? 'Переход к оплате...' : 'Оплатить через Stripe' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
<style scoped>
/* Главный контейнер */
.checkout-container {
    max-width: 700px;
    margin: 40px auto;
    padding: 0 20px;
    color: #2d3748;
}

/* Верхний индикатор шагов (Progress Bar) */
.steps-progress {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 35px;
}

.step-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    z-index: 2;
}

.step-number {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #edf2f7;
    color: #718096;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 14px;
    border: 2px solid #e2e8f0;
    transition: all 0.3s ease;
}

.step-label {
    font-size: 12px;
    margin-top: 8px;
    color: #718096;
    font-weight: 500;
}

/* Состояния шагов */
.step-item.active .step-number {
    background: #3b82f6;
    color: #fff;
    border-color: #3b82f6;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
}

.step-item.active .step-label {
    color: #3b82f6;
    font-weight: 600;
}

.step-item.completed .step-number {
    background: #10b981;
    color: #fff;
    border-color: #10b981;
}

/* Линии между шагами */
.step-line {
    flex-grow: 1;
    height: 2px;
    background: #e2e8f0;
    margin: 0 10px;
    transform: translateY(-11px); /* центрирование по кругу */
    transition: background 0.3s ease;
}

.step-line.active {
    background: #10b981;
}

/* Контейнер самой формы */
.checkout-form {
    background: #ffffff;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    border: 1px solid #e2e8f0;
}

.step-content h2 {
    margin-top: 0;
    margin-bottom: 25px;
    font-size: 22px;
    font-weight: 700;
}

/* Поля ввода и группы формы */
.input-group {
    margin-bottom: 25px;
}

.input-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #4a5568;
}

.input-group input {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #cbd5e0;
    border-radius: 10px;
    font-size: 15px;
    box-sizing: border-box;
    transition: all 0.2s;
    background-color: #f8fafc;
}

.input-group input:focus {
    outline: none;
    border-color: #3b82f6;
    background-color: #fff;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

/* Окно с итоговой суммой (3 шаг) */
.total-summary {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 10px;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.total-summary span {
    font-size: 15px;
    color: #166534;
}

.total-summary strong {
    font-size: 20px;
    color: #14532d;
}

.stripe-mock input[readonly] {
    background-color: #edf2f7;
    color: #4a5568;
    cursor: not-allowed;
    border-style: dashed;
}

.secure-text {
    display: block;
    margin-top: 6px;
    font-size: 12px;
    color: #718096;
}

/* Кнопки управления шагами */
.form-actions {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-top: 10px;
}

.form-actions.right-only {
    justify-content: flex-end;
}

button {
    padding: 12px 24px;
    font-size: 15px;
    font-weight: 600;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
}

/* Синяя главная кнопка */
.btn-primary {
    background: #3b82f6;
    color: #fff;
}

.btn-primary:hover:not(:disabled) {
    background: #2563eb;
}

/* Серая кнопка "Назад" */
.btn-secondary {
    background: #edf2f7;
    color: #4a5568;
}

.btn-secondary:hover {
    background: #e2e8f0;
}

/* Зеленая финальная кнопка */
.btn-submit {
    background: #10b981;
    color: #fff;
    flex-grow: 1;
}

.btn-submit:hover {
    background: #059669;
}

/* Состояние заблокированной кнопки */
button:disabled {
    background: #cbd5e0;
    color: #a0aec0;
    cursor: not-allowed;
    transform: none;
}
.cart-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.empty-cart {
    text-align: center;
    padding: 50px 20px;
    background: #f9fafb;
    border-radius: 12px;
    border: 1px dashed #d1d5db;
}

.empty-icon {
    font-size: 48px;
    margin-bottom: 10px;
}

.cart-items-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-top: 20px;
}

.cart-item {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 14px;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    transition: box-shadow 0.2s;
}

.cart-item:hover {
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.item-image {
    width: 70px;
    height: 70px;
    object-fit: contain;
    background: #f3f4f6;
    border-radius: 8px;
    padding: 4px;
}

.item-details {
    flex-grow: 1;
}

.item-name {
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 4px 0;
    color: #111827;
}

.item-unit-price {
    font-size: 13px;
    color: #6b7280;
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f3f4f6;
    padding: 4px 8px;
    border-radius: 8px;
}

.btn-qty {
    width: 28px;
    height: 28px;
    border: none;
    background: #ffffff;
    border-radius: 6px;
    font-weight: bold;
    cursor: pointer;
    transition: background-color 0.15s, transform 0.1s;
}

.btn-qty:hover:not(:disabled) {
    background: #e5e7eb;
}

.btn-qty:active:not(:disabled) {
    transform: scale(0.92);
}

.btn-qty:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.qty-value {
    font-weight: 600;
    min-width: 20px;
    text-align: center;
}

.item-total {
    font-weight: 700;
    font-size: 16px;
    min-width: 90px;
    text-align: right;
    color: #1f2937;
}

.btn-delete {
    background: transparent;
    border: none;
    font-size: 18px;
    cursor: pointer;
    padding: 6px;
    border-radius: 6px;
    transition: background-color 0.2s, transform 0.1s;
}

.btn-delete:hover {
    background: #fee2e2;
}

.btn-delete:active {
    transform: scale(0.9);
}

.cart-footer {
    margin-top: 24px;
    padding-top: 20px;
    border-top: 2px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.total-block {
    display: flex;
    flex-direction: column;
}

.total-price {
    font-size: 24px;
    color: #2563eb;
}

.btn-primary {
    background-color: #2563eb;
    color: #ffffff;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: background-color 0.2s, transform 0.1s;
}

.btn-primary:hover {
    background-color: #1d4ed8;
}

.btn-primary:active {
    background-color: #1e40af;
    transform: scale(0.97);
}
.empty-cart .btn-primary {
    display: inline-block; /* Обов'язково, щоб працювали верхні та нижні відступи */
    margin-top: 28px;      /* Відступ від тексту зверху (можна змінити на 32px або 40px) */
}

</style>
