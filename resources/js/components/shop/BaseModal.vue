<script setup>
import { onMounted, onUnmounted } from 'vue';

const props = defineProps({
    isOpen: {
        type: Boolean,
        required: true
    }
});

const emit = defineEmits(['close']);

const close = () => emit('close');

// Закриття модального вікна по натисканню клавіші Escape
const handleKeydown = (e) => {
    if (e.key === 'Escape' && props.isOpen) {
        close();
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <!-- Teleport переносить вікно в <body>, щоб воно завжди було поверх усіх блоків -->
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="isOpen" class="modal-backdrop" @click.self="close">
                <div class="modal-window" role="dialog" aria-modal="true">

                    <!-- Шапка модального вікна (іменований слот) -->
                    <div class="modal-header">
                        <slot name="header">
                            <h3>Повідомлення</h3>
                        </slot>
                        <button class="btn-close" @click="close" aria-label="Закрити">✕</button>
                    </div>

                    <!-- Основний контент (головний слот — сюди прилетить усе, що всередині тегу) -->
                    <div class="modal-body">
                        <slot></slot>
                    </div>

                    <!-- Нижня панель кнопок (іменований слот, показується лише якщо його передали) -->
                    <div v-if="$slots.footer" class="modal-footer">
                        <slot name="footer"></slot>
                    </div>

                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(17, 24, 39, 0.55);
    backdrop-filter: blur(2px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 16px;
}

.modal-window {
    background: #ffffff;
    border-radius: 12px;
    width: 100%;
    max-width: 440px;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
    overflow: hidden;
}

.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid #e5e7eb;
}

.modal-header :deep(h3) {
    margin: 0;
    font-size: 18px;
    color: #111827;
}

.btn-close {
    background: transparent;
    border: none;
    font-size: 18px;
    color: #6b7280;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 6px;
}

.btn-close:hover {
    background: #f3f4f6;
    color: #111827;
}

.modal-body {
    padding: 20px;
    color: #374151;
}

.modal-footer {
    padding: 12px 20px;
    background: #f9fafb;
    border-top: 1px solid #e5e7eb;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* Плавна поява */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
