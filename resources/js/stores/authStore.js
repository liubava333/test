import { defineStore } from 'pinia';
import { ref, computed, watch } from 'vue';
import { authService } from '../services/authService';
import { useToast } from '@/composables/useToast';

export const useAuthStore = defineStore('auth', () => {
    // State (Данные)
    const user = ref(null);
    const token = ref(localStorage.getItem('auth_token') || null);
    const isLoading = ref(false);
    const haveToRegister = ref(false);
    const errorMessage = ref('');
    const successMessage = ref('');
    // Getters (Вычисляемые свойства)
    const isAuthenticated = computed(() => !!token.value);

    // Внутренний хелпер для обработки любых ошибок от Laravel (421, 422, 500)
    function handleAuthError(e, defaultMessage) {
        const { showToast } = useToast();
        console.error('Ошибка Laravel:', e.response?.data);

        if (e.response?.data) {
            // Если есть детальные ошибки валидации (статус 422) — склеиваем их в строку
            if (e.response.data.errors) {
                errorMessage.value = Object.values(e.response.data.errors).flat().join(' ');
            } else {
                // Иначе берем общее сообщение от сервера (например, "Неверный email или пароль")
                errorMessage.value = e.response.data.message || defaultMessage;
            }
        } else {
            errorMessage.value = defaultMessage;
        }
        // Показуємо спливаюче сповіщення
        showToast(errorMessage.value, 'error');
        console.log('Итоговый текст ошибки:', errorMessage.value);
        throw e; // Обязательно пробрасываем ошибку дальше в Vue компонент
    }

    // Actions (Методы изменения состояния и вызова сервисов)
    async function register(form) {
        isLoading.value = true;
        errorMessage.value = '';
        successMessage.value = '';
        try {
            const response = await authService.register(form);

            const payload = response.data || response;
            successMessage.value = 'Успішно зареєструвалися!';

            // Заповнюємо стейт із payload
            user.value = payload.user;
            token.value = payload.auth_token || payload.token;

            if (token.value) {
                localStorage.setItem('auth_token', token.value);
            }
        } catch (e) {
            // Вызываем наш хелпер и передаем текст на случай полного падения сервера
            handleAuthError(e, 'Произошла ошибка при регистрации');
        } finally {
            isLoading.value = false;
        }
    }

    async function login(credentials) {
        isLoading.value = true;
        errorMessage.value = '';
        try {
            const data = await authService.login(credentials);

            if (!data) {
                errorMessage.value = 'Сервер вернул пустой ответ';
                return;
            }

            user.value = data.user;
            token.value = data.auth_token || data.token;

            if (token.value) {
                localStorage.setItem('auth_token', token.value);
            }
        } catch (e) {
            // Вызываем тот же хелпер с другим дефолтным текстом
            handleAuthError(e, 'Произошла ошибка при входе');
        } finally {
            isLoading.value = false;
        }
    }

    async function logout() {
        try {
            await authService.logout();
        } catch (e) {
            console.error('Ошибка на бэке при логауте, все равно чистим фронт', e);
        } finally {
            // Очищаем данные на фронтенде в любом случае
            user.value = null;
            token.value = null;
            localStorage.removeItem('auth_token');
        }
    }
    async function fetchUser() {
        if (!token.value) return null;
        try {
            user.value = await authService.getCurrentUser();
            return user.value;
        } catch (error) {
            console.error('Не вдалося завантажити користувача, токен недійсний:', error);
            // Якщо токен на сервері застарів — чистимо все
            logout();
            return null;
        }
    }

    return {
        user,
        token,
        isLoading,
        isAuthenticated,
        login,
        logout,
        register,
        haveToRegister,
        errorMessage,
        successMessage,
        fetchUser,
    };
});
