<script setup>
import { useImageStore } from '@/stores/imageStore';
import { onMounted, onUnmounted } from "vue";

const imageStore = useImageStore();
const getPreviewStyle = () => {
    const opts = imageStore.processingOptions;

    if (opts.resize_mode === 'crop' && opts.crop_width && opts.crop_height) {
        return {
            width: `${opts.crop_width}px`,
            height: `${opts.crop_height}px`,
            maxWidth: '100%', // щоб не зламало сітку, якщо введуть 1500px
            aspectRatio: `${opts.crop_width} / ${opts.crop_height}`,
        };
    }

    if (opts.resize_mode === 'scale' && opts.max_width) {
        return {
            width: `${opts.max_width}px`,
            maxWidth: '100%',
            height: '140px',
        };
    }

    return { width: '100%', height: '140px' };
};

onMounted(() => {
    imageStore.fetchServerImages();
});
onUnmounted(() => {
    imageStore.previewImages.forEach(item => URL.revokeObjectURL(item.preview));
});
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
            <div
                v-for="(image, index) in imageStore.previewImages"
                :key="index"

                class="relative group border rounded-lg overflow-hidden h-24 bg-gray-100"
                :style="getPreviewStyle()"
            >
                <img
                    :src="image.preview"
                    class="w-full h-full transition-all duration-200 "
                    :class="imageStore.processingOptions.resize_mode === 'crop' ? 'object-cover' : 'object-contain'"
                    alt="Live прев'ю"
                />
                <button
                    @click="imageStore.removeLocalImage(index)"
                    class="absolute top-1 right-1 bg-red-500 text-white rounded-full p-1 text-xs opacity-0 group-hover:opacity-100 transition-opacity"
                    type="button"
                >✕</button>
                <!-- Бейдж із майбутніми параметрами у реальному часі -->
                <span class="absolute bottom-1 left-1 bg-black/70 text-white text-[10px] px-1.5 py-0.5 rounded">
                    {{ imageStore.processingOptions.to_webp ? 'WEBP' : 'ORIG' }} •
                    {{ imageStore.processingOptions.quality }}% •
                    <template v-if="imageStore.processingOptions.resize_mode === 'crop'">
                        {{ imageStore.processingOptions.crop_width }}×{{ imageStore.processingOptions.crop_height }}
                    </template>
                    <template v-else-if="imageStore.processingOptions.resize_mode === 'scale'">
                        max {{ imageStore.processingOptions.max_width }}px
                    </template>
                </span>
            </div>
            <!-- ПАНЕЛЬ НАЛАШТУВАНЬ ОБРОБКИ IMAGEMAGICK -->
            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg space-y-4">
                <h3 class="text-sm font-semibold text-gray-700">Налаштування обробки зображень (ImageMagick)</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- 1. Чекбокс конвертації у WebP -->
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input
                            type="checkbox"
                            v-model="imageStore.processingOptions.to_webp"
                            class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500"
                        />
                        <span class="text-sm text-gray-700">Конвертувати у формат <strong>WebP</strong></span>
                    </label>

                    <!-- 2. Повзунок якості стиснення -->
                    <div class="flex flex-col space-y-1">
                        <div class="flex justify-between text-sm text-gray-700">
                            <span>Якість стиснення:</span>
                            <span class="font-semibold text-blue-600">{{ imageStore.processingOptions.quality }}%</span>
                        </div>
                        <input
                            type="range"
                            min="10"
                            max="100"
                            step="5"
                            v-model.number="imageStore.processingOptions.quality"
                            class="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-600"
                        />
                    </div>
                </div>

                <!-- 3. Режим зміни розміру / обрізки -->
                <div class="space-y-2 pt-2 border-t border-gray-200">
                    <label class="block text-sm font-medium text-gray-700">Зміна розміру:</label>
                    <div class="flex flex-wrap gap-4 text-sm text-gray-700">
                        <label class="flex items-center space-x-1.5 cursor-pointer">
                            <input type="radio" value="none" v-model="imageStore.processingOptions.resize_mode" class="text-blue-600" />
                            <span>Оригінальний розмір</span>
                        </label>
                        <label class="flex items-center space-x-1.5 cursor-pointer">
                            <input type="radio" value="scale" v-model="imageStore.processingOptions.resize_mode" class="text-blue-600" />
                            <span>Зменшити по ширині</span>
                        </label>
                        <label class="flex items-center space-x-1.5 cursor-pointer">
                            <input type="radio" value="crop" v-model="imageStore.processingOptions.resize_mode" class="text-blue-600" />
                            <span>Точна обрізка (Crop)</span>
                        </label>
                    </div>

                    <!-- Поле максимальної ширини -->
                    <div v-if="imageStore.processingOptions.resize_mode === 'scale'" class="pt-2 max-w-xs">
                        <label class="block text-xs text-gray-500 mb-1">Максимальна ширина (px):</label>
                        <input
                            type="number"
                            min="100"
                            max="4000"
                            v-model.number="imageStore.processingOptions.max_width"
                            class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                        />
                    </div>

                    <!-- Поля ширини та висоти для обрізки -->
                    <div v-if="imageStore.processingOptions.resize_mode === 'crop'" class="pt-2 flex items-center gap-3 max-w-sm">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Ширина (px):</label>
                            <input
                                type="number"
                                min="50"
                                max="4000"
                                v-model.number="imageStore.processingOptions.crop_width"
                                class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md"
                            />
                        </div>
                        <span class="text-gray-400 pt-4">×</span>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Висота (px):</label>
                            <input
                                type="number"
                                min="50"
                                max="4000"
                                v-model.number="imageStore.processingOptions.crop_height"
                                class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md"
                            />
                        </div>
                    </div>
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
                                v-if="imageStore.canUpdateImage(image)"
                                @click="image.isEditing = true"
                                class="bg-yellow-500 text-white rounded px-2.5 py-1 text-s hover:bg-yellow-600"
                                title="Редактировать"
                            > ✎ </button>
                            <button
                                v-if="imageStore.canDeleteImage(image)"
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
