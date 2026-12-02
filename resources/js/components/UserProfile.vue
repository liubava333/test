<template>
    <div class="p-6 max-w-md mx-auto bg-white rounded-xl shadow-md space-y-4 mt-10">
        <h1 class="text-2xl font-bold text-gray-800">Личный кабинет</h1>
        <p class="text-gray-600">Добро пожаловать на страницу /me!</p>
        <div v-if="authStore.successMessage" class="max-w-md mx-auto mt-4">
            <div
                class="flex items-center gap-3 p-4 text-sm text-green-800 bg-green-50 border-green-200 rounded-lg shadow-sm"
                role="alert"
            >
                <!-- Исправленный и чистый SVG консорциума W3C без опечаток -->
                <svg class="flex-shrink-0 w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20" xmlns="http://w3.org">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>

                <span class="font-medium">{{ authStore.successMessage }}</span>
            </div>
        </div>
        <button
            @click="goBack"
            class="mt-4 px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition"
        >
            Назад на главную
        </button>
    </div>
</template>

<script setup>
import { useRouter } from 'vue-router';
import {useAuthStore} from "../stores/authStore.js";

const router = useRouter();
const authStore = useAuthStore();
const goBack = () => {
    router.push('/'); // Возврат на главную страницу
};
</script>
