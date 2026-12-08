<script setup>
import { reactive, watch, ref } from 'vue';
import { useAuthStore } from '../stores/authStore';
import { useRouter } from 'vue-router';

const authStore = useAuthStore();
// Двухстороннее связывание через v-model
const form = reactive({
    name: '',
    email: '',
    password: ''
});
// 1. Отримуємо екземпляр роутера
const router = useRouter();
const handleRegister = async () => {
    authStore.errorMessage = '';
    try {
        await authStore.register(form);
        router.push('/me')
    } catch (error) {
    }
};

const handleLogin = async () => {
    try {
        // Вызываем экшен из контейнера
        await authStore.login({ name: form.name, email: form.email, password: form.password });
        router.push('/me');
    } catch (error) {
        console.log(error)
    }
};

watch(() => authStore.haveToRegister, () => {
    authStore.errorMessage = '';
});
</script>
<template>
    <div v-if="authStore.haveToRegister" class="auth-container">
        <h2>Регистрация в системе</h2>

        <form @submit.prevent="handleRegister">
            <div class="form-group">
                <label>Имя:</label>
                <input v-model.trim="form.name" type="text" required placeholder="Иван Иванов" />
            </div>

            <div class="form-group">
                <label>Email:</label>
                <input v-model.trim="form.email" type="email" required placeholder="example@mail.com" />
            </div>

            <div class="form-group">
                <label>Пароль:</label>
                <input v-model="form.password" type="password" required placeholder="Минимум 6 символов" />
            </div>

            <button type="submit" :disabled="authStore.isLoading">
                {{ authStore.isLoading ? 'Регистрация...' : 'Создать аккаунт' }}
            </button>
        </form>
        <div v-if="authStore.errorMessage" class="max-w-md mx-auto mt-4">
            <div
                class="flex items-center gap-3 p-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg shadow-sm"
                role="alert"
            >
                <!-- Исправленный и чистый SVG консорциума W3C без опечаток -->
                <svg class="flex-shrink-0 w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20" xmlns="http://w3.org">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>

                <span class="font-medium">{{ authStore.errorMessage }}</span>
            </div>
        </div>
        <div class="mt-4 text-center text-sm">
        <span>
        Уже зарегистрированы?
        <button @click="authStore.haveToRegister = false" class="text-blue-600 underline ml-1">
          Войти
        </button>
      </span>
        </div>
    </div>
    <div v-if="!authStore.haveToRegister" class="max-w-md mx-auto mt-10 p-6 border rounded shadow">
        <h2 class="text-2xl font-bold mb-4">Авторизация</h2>
        <form @submit.prevent="handleLogin" class="max-w-md mx-auto">
            <div>
                <label class="block text-sm font-medium">Email</label>
                <input
                    v-model="form.email"
                    type="email"
                    required
                    class="w-full p-2 border rounded"
                />
            </div>

            <div>
                <label class="block text-sm font-medium">Пароль</label>
                <input
                    v-model="form.password"
                    type="password"
                    required
                    class="w-full p-2 border rounded"
                />
            </div>

            <button
                type="submit"
                :disabled="authStore.isLoading"
                class="w-full py-2 bg-blue-600 text-white rounded disabled:bg-blue-300"
            >
                {{ authStore.isLoading ? 'Вход...' : 'Войти' }}
            </button>
        </form>
        <div v-if="authStore.errorMessage"  class="max-w-md mx-auto mt-4">
            <div
                class="flex items-center gap-3 p-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg shadow-sm"
                role="alert"
            >
                <!-- Исправленный и чистый SVG консорциума W3C без опечаток -->
                <svg class="flex-shrink-0 w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20" xmlns="http://w3.org">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>

                <span class="font-medium">{{ authStore.errorMessage }}</span>
            </div>
        </div>
        <div class="mt-4 text-center text-sm">
        <span>
        Впервые у нас?
        <button @click="authStore.haveToRegister = true" class="text-blue-600 underline ml-1">
          Создать аккаунт
        </button>
      </span>
        </div>
    </div>
</template>

<style scoped>
.auth-container { max-width: 400px; margin: 50px auto; padding: 20px; border: 1px solid #ccc; border-radius: 8px; }
.form-group { margin-bottom: 15px; display: flex; flex-direction: column; }
.form-group input { padding: 8px; margin-top: 5px; }
button { width: 100%; padding: 10px; background-color: #42b983; color: white; border: none; cursor: pointer; }
button:disabled { background-color: #a0ddbf; }
</style>
