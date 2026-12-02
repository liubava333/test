import { defineStore } from 'pinia'
import { ref, watch, computed } from 'vue'
import { shopService} from "../services/shopService.js";

export const useShopStore = defineStore('shop', () => {
    const product = ref({})
    const products = ref([]);
    const cart = ref(JSON.parse(localStorage.getItem('cart') || '[]'))
    const favorites = ref(JSON.parse(localStorage.getItem('favorites') || '[]'))
    const viewedProducts = ref(JSON.parse(localStorage.getItem('viewed') || '[]'))
    const stripeUrl = ref('');
    const data = ref('');
    const isCartModalOpen = ref(false)

    // Синхронизация с localStorage
    watch(cart, (newVal) => localStorage.setItem('cart', JSON.stringify(newVal)), { deep: true })
    watch(favorites, (newVal) => localStorage.setItem('favorites', JSON.stringify(newVal)), { deep: true })
    watch(viewedProducts, (newVal) => localStorage.setItem('viewed', JSON.stringify(newVal)), { deep: true })

    const addToCart = (product, quantity) => {
        const item = cart.value.find(i => i.id === product.id);

        if (item) {
            // Якщо товар вже є в кошику — додаємо вибрану кількість
            item.quantity += quantity;
        } else {
            // Якщо товару ще немає — додаємо його із заданою кількістю
            cart.value.push({ ...product, quantity }); // повний обєкт cart, к-сть така яку додали,а не та що в бд
        }
        isCartModalOpen.value = true; // Відкриваємо модалку
    }
    const totalCartItems = computed(() => {
        return cart.value.reduce((sum, item) => sum + item.quantity, 0);
    });
    // Екшен для видалення товару
    function removeFromCart(productId) {
        cart.value = cart.value.filter(item => item.id !== productId);
    }
    function updateQuantity(productId, delta) {
        const item = cart.value.find(i => i.id === productId);
        if (item) {
            item.quantity += delta;
            if (item.quantity <= 0) {
                removeFromCart(productId);
            }
        }
    }
    function clearViewed() {
        viewedProducts.value = [];
        localStorage.removeItem('viewed');
    }

    const toggleFavorite = (product) => {
        const index = favorites.value.findIndex(f => f.id === product.id)
        if (index > -1) favorites.value.splice(index, 1)
        else favorites.value.push(product) // -1 => значить нема в масиві
    }

    const addViewed = (product) => {
        if (!viewedProducts.value.some(p => p.id === product.id)) {
            viewedProducts.value.unshift(product)
            if (viewedProducts.value.length > 15) viewedProducts.value.pop() // Храним только последние 5
        }
    }
    async function fetchProducts (params) {
        products.value = await shopService.fetchProducts(params)
    }

    async function fetchProduct (id) {
        product.value = await shopService.getProduct(id)
        if (product.value && addViewed) {
            addViewed(product.value);
        }
    }

    async function createCheckoutSession(params) { // 1
        const response = await shopService.createCheckoutSession(params)
        if (response.status === 200) {
            stripeUrl.value = response.data.url
            sessionStorage.removeItem('checkout_steps') // Чистим сессию
            cart.value = [] // Очищаем корзину
        }
    }

    async function getSessionStatus(sessionId) {
        const response = await shopService.getSessionStatus(sessionId)
        console.log(response)
        if (response.status === 'complete') {
            alert('Оплата успешна! Заказ # '+ response.order_id + ' на сумму: ' + response.amount + '$')
        }
        data.value = response;
    }

    return { cart, clearViewed, removeFromCart, updateQuantity, getSessionStatus, data, fetchProduct,isCartModalOpen, totalCartItems, favorites, viewedProducts, addToCart, toggleFavorite, addViewed, fetchProducts, products,createCheckoutSession, stripeUrl, product }
})
