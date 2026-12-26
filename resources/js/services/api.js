import axios from 'axios';
import { useToast } from '@/composables/useToast';

const api = axios.create({
    baseURL: 'http://localhost/api',
    // withCredentials: true,
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
    }
});

// Допоміжна функція для отримання або створення guest_token
function getOrCreateGuestToken() {
    let guestToken = localStorage.getItem('guest_token');
    if (!guestToken) {
        guestToken = crypto.randomUUID();
        localStorage.setItem('guest_token', guestToken);
    }
    return guestToken;
}
// 1-й перехватчик: Добавляет токен к каждому запросу
api.interceptors.request.use((config) => {
    const token = localStorage.getItem('auth_token');
    if (token) {
        // Юзер залогінений — відправляємо звичайний токен
        config.headers.Authorization = `Bearer ${token}`;
    } else {
        // Юзер гість — відправляємо guest_token
        config.headers['X-Guest-Token'] = getOrCreateGuestToken();
    }
    config.headers.Accept = 'application/json';
    // Якщо відправляємо файл (FormData) — дозволяємо браузеру самому поставити multipart із boundary
    if (config.data instanceof FormData) {
        delete config.headers['Content-Type'];
    }

    return config;
});

// 2-й перехватчик: Обрабатывает ОТВЕТЫ от сервера
api.interceptors.response.use(
    (response) => {
        return response; // Если статус 2xx — просто возвращаем данные
    },
    async (error) => { // Добавили async для динамического импорта
        if (error.response?.data?.message) {
            console.log(error.response.data.message)
        }
        // Если сервер вернул ошибку 401 (Токен протух)
        if (error.response && error.response.status === 401) {
            console.warn('Токен невалиден или устарел. Принудительный логаут.');
            // ДИНАМИЧЕСКИЙ ИМПОРТ: Решает проблему "not defined" и круговых зависимостей
            const { useAuthStore } = await import('../stores/authStore');
            const { default: router } = await import('../router.js');
            const authStore = useAuthStore();
            // Очищаем стейт фронтенда
            authStore.user = null;
            authStore.token = null;
            localStorage.removeItem('auth_token');
            router.push('/auth');
        }
        // Якщо бекенд повернув 403 (спрацював Gate або Policy)
        if (error.response && error.response.status === 403) {
            const { showToast } = useToast();
            const message = error.response.data?.message || 'Доступ заборонено!';
            showToast(message, 'error');
        }
        // повертає відхилену (зламану) обіцянку (Promise), яка містить у собі інформацію про помилку.
        return Promise.reject(error);
    }
);

export default api;
