<script setup>
import { ref, computed } from 'vue';

import Preview from '@/components/tabs/Preview.vue';
import ReportGenerator from '@/components/tabs/ReportGenerator.vue';
import ParsingFile from '@/components/tabs/ParsingFile.vue';
import ParsingFileInterfaceServiceVuex from '@/components/tabs/ParsingFileInterfaceServiceVuex.vue';
import FiltersSortingPagination from '@/components/tabs/FiltersSortingPagination.vue';

// 1. Описуємо масив із 5 вкладок
const tabs = [
    { id: 'photos', label: 'Завантаження фото', icon: '🖼️', component: Preview },
    { id: 'reports', label: 'Генератор отчетов (CSV)', icon: '📊', component: ReportGenerator },
    { id: 'parsing', label: 'Парсинг даних локально', icon: '⚙️', component: ParsingFile },
    { id: 'products', label: 'Парсинг даних з зовні', icon: '📦', component: ParsingFileInterfaceServiceVuex },
    { id: 'settings', label: 'Налаштування', icon: '🔧', component: FiltersSortingPagination },
];

// 2. Зберігаємо ID поточної активної вкладки (за замовчуванням — перша)
const activeTabId = ref('photos');

// 3. Знаходимо активний компонент для рендеру
const currentTabComponent = computed(() => {
    const found = tabs.find(tab => tab.id === activeTabId.value);
    return found ? found.component : null;
});
</script>

<template>
    <div class="dashboard-container">
        <h1>Панель керування</h1>

        <!-- Панель кнопок (5 вкладок) -->
        <div class="tabs-header" role="tablist">
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                role="tab"
                class="tab-btn"
                :class="{ active: activeTabId === tab.id }"
                :aria-selected="activeTabId === tab.id"
                @click="activeTabId = tab.id"
            >
                <span class="tab-icon">{{ tab.icon }}</span>
                <span>{{ tab.label }}</span>
            </button>
        </div>

        <!-- Вміст активної вкладки -->
        <div class="tab-content" role="tabpanel">
            <!-- KeepAlive зберігає введені дані при перемиканні між вкладками -->
            <KeepAlive>
                <component :is="currentTabComponent" />
            </KeepAlive>
        </div>
    </div>
</template>

<style scoped>
.dashboard-container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 24px 16px;
}

.tabs-header {
    display: flex;
    gap: 8px;
    border-bottom: 2px solid #e5e7eb;
    margin-bottom: 24px;
    overflow-x: auto; /* Щоб на телефоні вкладки зручно горталися вбік */
}

.tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 18px;
    background: transparent;
    border: none;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px; /* Накладається поверх нижньої лінії */
    font-size: 15px;
    font-weight: 500;
    color: #6b7280;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.2s ease;
}

.tab-btn:hover {
    color: #111827;
    background-color: #f9fafb;
}

.tab-btn.active {
    color: #2563eb;
    border-bottom-color: #2563eb;
    font-weight: 600;
}

.tab-content {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 24px;
    min-height: 300px;
}
</style>

