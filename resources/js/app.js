import './bootstrap';
// 1. Импортируем внешние библиотеки и компоненты
import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import { createStore } from 'vuex';
import { createPinia } from 'pinia';
import AppMain from "./components/AppMain.vue";

// Импорт модулей Vuex
import report from "@/stores/modules/report";
import test from "@/stores/modules/test";
import router from './router';

// 2. Создаем экземпляр приложения Vue
const app = createApp(AppMain);

// Pinia должна быть подключена ДО роутера, чтобы beforeEach мог успешно прочитать useAuthStore()
const pinia = createPinia();
app.use(pinia);

const vuexStore = createStore({
    modules: {
        report: report,
        test: test,
    }
});
app.use(vuexStore);
app.use(router);

// 4. Монтируем приложение
app.mount('#app');

export default router;
