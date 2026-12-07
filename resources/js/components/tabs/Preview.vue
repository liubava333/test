<script setup>
import { useImageStore } from '@/stores/imageStore.js';

const imageStore = useImageStore();

</script>
<template>
    <div class="p-6 max-w-xl mx-auto bg-white rounded-xl shadow-md space-y-6">
        <h2 class="text-xl font-bold text-gray-900">Управление изображениями</h2>
        <div class="max-w-2xl p-4 mb-6 bg-amber-50 border-l-4 border-amber-500 rounded-r-lg text-sm text-gray-800">
            <p class="font-semibold text-amber-900 mb-2">
                ⚙️ Перед завантаженням фото переконайтеся, що створено символічне посилання для доступу до завантажених фото:
            </p>

            <div class="pl-4 space-y-1.5 font-mono text-xs text-gray-700">
                <div class="flex items-center gap-2">
                    <span class="bg-white/80 px-2.5 py-1 rounded border border-amber-200">sail artisan storage:link</span>
                </div>
            </div>
        </div>
        <!-- ЗОНА ЗАГРУЗКИ С ДИНАМИЧЕСКИМ КЛАССОМ ПОДСВЕТКИ -->
        <div class="flex items-center justify-center w-full">
            <label
                class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed rounded-lg cursor-pointer transition-colors"
                :class="[
          imageStore.isDragOver
            ? 'border-blue-500 bg-blue-50 text-blue-600'
            : 'border-gray-300 bg-gray-50 hover:bg-gray-100 text-gray-500'
        ]"
                @dragover.prevent="imageStore.isDragOver = true"
                @dragenter.prevent="imageStore.isDragOver = true"
                @dragleave.prevent="imageStore.isDragOver = false"
                @drop.prevent="imageStore.handleDrop"
            >
                <div class="flex flex-col items-center justify-center pt-5 pb-6 pointer-events-none">
                    <p class="mb-2 text-sm"><span class="font-semibold">Перетащите файлы сюда</span> или нажмите для выбора</p>
                    <p class="text-xs">PNG, JPG или WEBP</p>
                </div>
                <input type="file" multiple accept="image/*" class="hidden" @change="imageStore.handleFileChange" />
            </label>
        </div>

        <!-- БЛОК 1: ВРЕМЕННОЕ ПРЕВЬЮ (До отправки) -->
        <div v-if="imageStore.previewImages.length > 0" class="space-y-2">
            <h3 class="text-sm font-semibold text-gray-600">Новые файлы для отправки:</h3>
            <div class="grid grid-cols-3 gap-4">
                <div v-for="(image, index) in imageStore.previewImages" :key="index" class="relative group border rounded-lg overflow-hidden h-24 bg-gray-100">
                    <img :src="image.preview" class="w-full h-full object-cover" alt="Превью" />
                    <button
                        @click="imageStore.removeLocalImage(index)"
                        class="absolute top-1 right-1 bg-red-500 text-white rounded-full p-1 text-xs opacity-0 group-hover:opacity-100 transition-opacity"
                        type="button"
                    >✕</button>
                </div>
            </div>
        </div>

        <!-- КНОПКА ОТПРАВКИ -->
        <button
            @click="imageStore.uploadImages"
            :disabled="imageStore.previewImages.length === 0 || imageStore.isUploading"
            class="w-full py-2 px-4 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed transition-colors"
        >
            {{ imageStore.isUploading ? 'Загрузка...' : 'Загрузить на сервер' }}
        </button>

        <!-- БЛОК 2: СЕРВЕРНЫЕ КАРТИНКИ (Уже сохраненные) -->
        <div v-if="imageStore.serverImages.length > 0" class="border-t pt-4 space-y-2">
            <h3 class="text-sm font-semibold text-gray-700">Уже загружены на сервер (можно удалять/редактировать):</h3>
            <div class="grid grid-cols-3 gap-4">
                <div v-for="(image, index) in imageStore.serverImages" :key="image.id" class="relative group border rounded-lg overflow-hidden h-24 bg-gray-50 flex flex-col justify-between">

                    <!-- Если картинка в режиме редактирования (замены) -->
                    <div v-if="image.isEditing" class="p-1 text-center flex flex-col items-center justify-center h-full">
                        <span class="text-[10px] text-gray-500 mb-1">Выберите замену:</span>
                        <input type="file" accept="image/*" @change="imageStore.saveEditedImage($event, index)" class="text-[10px] w-full" />
                        <button @click="image.isEditing = false" class="text-[10px] text-red-500 mt-1 underline">Отмена</button>
                    </div>

                    <!-- Обычный показ картинки с сервера -->
                    <template v-else>
                        <img :src="image.url" class="w-full h-full object-cover" alt="Серверное фото" />

                        <!-- Панель действий при наведении -->
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                            <button
                                @click="image.isEditing = true"
                                class="bg-yellow-500 text-white rounded px-2.5 py-1 text-s hover:bg-yellow-600"
                                title="Редактировать"
                            > ✎ </button>
                            <button
                                @click="imageStore.deleteFromServer(image.id, index)"
                                class="bg-red-500 text-white rounded px-2.5 py-1 text-s hover:bg-red-600"
                                title="Удалить"
                            > 🗑 </button>
                        </div>
                    </template>

                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>

</style>
