<script >
import { useAuthStore } from '../stores/authStore';
import { useShopStore } from '../stores/shopStore';
import { useRouter } from 'vue-router';
import ToastContainer from '@/components/ToastContainer.vue';

export default {
    name: 'AppMain',
    components: {
        ToastContainer,
    },
    setup () {
        const authStore = useAuthStore();
        const shopStore = useShopStore();
        const router = useRouter();
        const handleLogout = async () => {
            // 1. Вызываем экшен logout из нашего Pinia-контейнера
            await authStore.logout()

            // 2. Перенаправляем пользователя на страницу входа
            router.push('/auth')
        }
        return {
            authStore, handleLogout,shopStore
        }
    }
}
</script>

<template>
    <div class="flex flex-col gap-4 justify-center items-center w-full p-4">
        <!-- Навигационные ссылки (опционально, для удобства тестирования) -->

        <nav class="flex items-center gap-6 mb-4 bg-gray-50 p-4 rounded-lg shadow-sm">
            <!-- Головна сторінка доступна завжди -->
            <router-link to="/" class="text-blue-500 hover:underline font-medium">
                Главная
            </router-link>

            <!-- ГРУППА ДЛЯ ГОСТЕЙ (Видна, если НЕ авторизован) -->
            <template v-if="!authStore.isAuthenticated">
                <router-link to="/auth" class="text-gray-600 hover:text-blue-500 font-medium flex items-center gap-1.5">
                    <!-- Проста іконка входу (двері зі стрілкою) -->
                    <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                    </svg>
                    Войти
                </router-link>
            </template>

            <!-- ГРУППА ДЛЯ АВТОРИЗОВАННЫХ (Видна, если АВТОРИЗОВАН) -->
            <template v-else>
                <div class="flex items-center gap-4 ml-auto">
                    <router-link to="/data-hub" class="text-blue-500 hover:underline font-medium">
                        Робота з даними
                    </router-link>
                    <router-link to="/favorites" class="relative inline-flex items-center text-gray-500 hover:text-red-500 transition-colors" title="Избранное">
                        <!-- SVG Иконка сердечка (Heroicons) -->
                        <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                        </svg>

                        <!-- Красный/розовый кружок-бейдж (показывается, только если в избранном есть товары) -->
                        <span v-if="shopStore.favorites?.length > 0"
                              class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center">
                            {{ shopStore.favorites.length }}
                        </span>
                    </router-link>
                    <router-link to="/checkout" class="relative inline-flex items-center text-blue-500 hover:text-blue-600 transition-colors" title="Корзина">
                        <!-- SVG Иконка корзины (Heroicons) -->
                        <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                        </svg>

                        <!-- Красный кружок-бейдж с количеством товаров (показывается, только если в корзине что-то есть) -->
                        <span v-if="shopStore.cart?.length > 0"
                              class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center animate-pulse">
                            {{ shopStore.cart.length }}
                        </span>
                    </router-link>
                    <!-- Блок з іконкою та ім'ям, що веде в особистий кабінет -->
                    <router-link to="/me" class="flex items-center gap-2 text-gray-700 hover:text-blue-500 font-medium transition-colors">
                        <!-- SVG Іконка користувача (User Аватар) -->
                        <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6 text-gray-500">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>

                        <!-- Виводимо ім'я користувача. Оператор `?` захищає від помилок, якщо дані ще завантажуються -->
                        <span>{{ authStore.user?.name || 'Пользователь' }}</span>
                    </router-link>
                    <!-- Кнопка выхода -->
                    <button
                        @click="handleLogout"
                        class="text-red-500 hover:text-red-700 font-semibold cursor-pointer border border-red-200 px-3 py-1 rounded hover:bg-red-50 transition-colors"
                    >
                        Выйти
                    </button>
                </div>
            </template>
        </nav>

        <!-- 🔔 !!ВАЖНО -->
        <router-view />
        <ToastContainer />
    </div>
</template>
