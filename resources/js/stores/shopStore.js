import { defineStore } from 'pinia'
import { ref, watch, computed } from 'vue'
import { shopService} from "@/services/shopService";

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

    function clearCart() {
        cart.value = [];
    }

    const addToCart = (product, quantity = 1) => {
        // Запам'ятовуємо реальний залишок зі складу (якщо він уже був збережений — беремо stock, інакше product.quantity)
        const availableStock = product.stock ?? product.quantity;
        if (availableStock <= 0) return;

        const item = cart.value.find(i => i.id === product.id);

        if (item) {
            // Не дозволяємо перевищити доступний залишок на складі
            item.quantity = Math.min(item.quantity + quantity, item.stock);
        } else {
            cart.value.push({
                ...product,
                stock: availableStock, // Зберігаємо залишок зі складу окремо!
                quantity: Math.min(quantity, availableStock),
            });
        }

        isCartModalOpen.value = true;
    };
    function updateQuantity(productId, delta) {
        const item = cart.value.find(i => i.id === productId);
        if (!item) return;

        const nextQuantity = item.quantity + delta;

        // 1. Якщо зменшили до 0 або менше — видаляємо товар із кошика
        if (nextQuantity <= 0) {
            removeFromCart(productId);
            return;
        }

        // 2. Якщо намагаються додати більше, ніж є на складі (item.stock) — блокуємо
        if (item.stock !== undefined && nextQuantity > item.stock) {
            return;
        }

        item.quantity = nextQuantity;
    }
    const totalCartItems = computed(() => {
        return cart.value.reduce((sum, item) => sum + item.quantity, 0);
    });
    // Екшен для видалення товару
    function removeFromCart(productId) {
        cart.value = cart.value.filter(item => item.id !== productId);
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
        if (!product?.id) return;
        viewedProducts.value = viewedProducts.value.filter(p => p.id !== product.id);
        viewedProducts.value.unshift(product);
        if (viewedProducts.value.length > 15) {
            viewedProducts.value.pop();
        }
    };
    async function fetchProducts (params) {
        products.value = await shopService.fetchProducts(params)
    }

    async function fetchProduct (id) {
        product.value = await shopService.getProduct(id)
        if (product.value && addViewed) {
            addViewed(product.value);
        }
    }

    async function createCheckoutSession(params) {
        const response = await shopService.createCheckoutSession(params)
        if (response.status === 200) {
            stripeUrl.value = response.data.url
        }
    }

    async function getSessionStatus(sessionId) {
        const response = await shopService.getSessionStatus(sessionId)
        // if (response.status === 'complete') {
            // можна прибрати
            // alert('Оплата успешна! Заказ # '+ response.order_id + ' на сумму: ' + response.amount + '$')
        // }
        data.value = response;
    }

    return {
        cart,
        clearViewed,
        removeFromCart,
        updateQuantity,
        getSessionStatus,
        data,
        fetchProduct,
        isCartModalOpen,
        totalCartItems,
        favorites,
        viewedProducts,
        addToCart,
        toggleFavorite,
        addViewed,
        fetchProducts,
        products,
        createCheckoutSession,
        stripeUrl,
        product,
        clearCart,
    }
})
