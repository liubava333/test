<script setup>
import { useToast } from '@/composables/useToast';

const { toasts, removeToast } = useToast();
</script>
<template>
    <Teleport to="body">
        <div class="toast-wrapper">
            <TransitionGroup name="toast">
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    class="toast-card"
                    :class="toast.type"
                    @click="removeToast(toast.id)"
                >
                    <!-- Success (Зелена галочка) -->
                    <svg v-if="toast.type === 'success'" class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>

                    <!-- Info (Синя літера i) -->
                    <svg v-else-if="toast.type === 'info'" class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>

                    <!-- Warning (Жовтий трикутник) -->
                    <svg v-else-if="toast.type === 'warning'" class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>

                    <!-- Error (Червоний хрестик за замовчуванням) -->
                    <svg v-else class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>

                    <span class="toast-text">
                        <template v-if="typeof toast.message === 'object'">
                            {{ toast.message.before }}<strong>{{ toast.message.bold }}</strong>{{ toast.message.after }}
                        </template>
                        <template v-else>
                            {{ toast.message }}
                        </template>
                    </span>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>

<style scoped>
.toast-wrapper {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 10000;
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-width: 360px;
}

.toast-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 18px;
    border-radius: 10px;
    background: #ffffff;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
    border-left: 4px solid #ef4444;
    color: #1f2937;
    font-size: 14px;
    cursor: pointer;
}

.toast-icon {
    width: 22px;
    height: 22px;
    flex-shrink: 0; /* Щоб іконка не стискалася, якщо текст довгий */
    color: #ef4444; /* Червона іконка для error */
}

/* Кольори рамки та іконки для кожного типу */
.toast-card.success {
    border-left-color: #10b981;
}
.toast-card.success .toast-icon {
    color: #10b981;
}

.toast-card.info {
    border-left-color: #3b82f6;
}
.toast-card.info .toast-icon {
    color: #3b82f6;
}

.toast-card.warning {
    border-left-color: #f59e0b;
}
.toast-card.warning .toast-icon {
    color: #f59e0b;
}

.toast-enter-active,
.toast-leave-active {
    transition: all 0.3s ease;
}
.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateX(30px);
}
</style>
