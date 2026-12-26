import { defineStore } from "pinia";
import { reactive, ref } from "vue";
import { reportService } from '@/services/reportService';
import { useAuthStore } from '@/stores/authStore';

export const useImageStore = defineStore('image', () => {
    const previewImages = ref([]); // Для превью до отправки
    const serverImages = ref([]); // Для картинок, которые уже на сервере
    const isUploading = ref(false);
    const isDragOver = ref(false); // Управляет подсветкой    // ОБРАБОТКА ДРОПА (ПЕРЕТАСКИВАНИЯ) МЫШЬЮ
    const authStore = useAuthStore();
    // 1. Налаштування обробки для ImageMagick
    const processingOptions = reactive({
        to_webp: true,
        quality: 80,
        resize_mode: 'crop', // За замовчуванням обрано "Точна обрізка (Crop)"
        max_width: 1200,
        crop_width: 200,     // Ширина за замовчуванням: 200px
        crop_height: 100,    // Висота за замовчуванням: 100px
    });
    // Перевірка, чи може користувач редагувати це фото (лише автор)
    // Спільна перевірка власника фото
    const isImageOwner = (img) => {
        console.log(img)
        // 1. Якщо користувач залогінений — перевіряємо user_id
        if (authStore.isAuthenticated && authStore.user) {
            return Number(img.user_id) === Number(authStore.user.id);
        }

        // 2. Якщо користувач гість — звіряємо guest_token з localStorage
        const guestToken = localStorage.getItem('guest_token');
        console.log(guestToken)
        return Boolean(guestToken && img.guest_token && img.guest_token === guestToken);
    };

    const canUpdateImage = (img) => isImageOwner(img);
    const canDeleteImage = (img) => isImageOwner(img);
    const fetchServerImages = async () => {
        try {
            const response = await reportService.fetchServerImages();

            // Заполняем массив серверных картинок данными из БД
            serverImages.value = response.data.images.map(img => ({
                ...img,
                isEditing: false // флаг для редактирования
            }));
        } catch (error) {
            console.error('Не удалось загрузить картинки с сервера:', error);
        }
    };
    // Отправка изображений на Laravel-бэкенд (сервер)
    const uploadImages = async () => {
        if (previewImages.value.length === 0 || isUploading.value) return;
        isUploading.value = true;
        const formData = new FormData();
        previewImages.value.forEach(item => formData.append('images[]', item.file));
        // 2. Передаємо налаштування обробки на бекенд
        formData.append('to_webp', processingOptions.to_webp ? '1' : '0');
        formData.append('quality', String(processingOptions.quality));

        if (processingOptions.resize_mode === 'scale' && processingOptions.max_width) {
            formData.append('max_width', String(processingOptions.max_width));
        } else if (processingOptions.resize_mode === 'crop' && processingOptions.crop_width && processingOptions.crop_height) {
            formData.append('crop_width', String(processingOptions.crop_width));
            formData.append('crop_height', String(processingOptions.crop_height));
        }

        try {
            const response = await reportService.uploadImages(formData)
            serverImages.value.push(...response.data.images.map(img => ({//response - це вже масив фото,які треба розпакувати і окремо покласти                // без ...(spread operator) буде масив в масиві(вложенность, яка зламає верстку)
                ...img,
                isEditing: false // флаг для переключения режима редактирования
            })));
            // Очищаем локальное превью
            previewImages.value.forEach(item => URL.revokeObjectURL(item.preview));
            previewImages.value = [];
        } catch (error) {
            if (error.response?.status === 403) {
                return;
            }

            // 2. Обробка 422 помилки валідації
            if (error.response?.status === 422) {
                const errors = error.response.data.errors;
                const message = errors
                    ? Object.values(errors).flat().join('\n')
                    : error.response.data.message;
                alert(message);
                return;
            }

            console.error(error);
            alert('Ошибка при сохранении файлов');
        } finally {
            isUploading.value = false;
        }
    };
    // Логика обработки файлов (Клик / Дроп)
    const processFiles = (filesList) => {
        Array.from(filesList).forEach((file) => {
            if (!file.type.startsWith('image/')) return;
            const previewUrl = URL.createObjectURL(file);
            previewImages.value.push({ file, preview: previewUrl });
        });
    };
    // Обработка обычного выбора через клик и окно проводника
    const handleFileChange = (e) => {processFiles(e.target.files);e.target.value = '';};
    const handleDrop = (e) => {
        isDragOver.value = false; // гасим подсветку
        if (e.dataTransfer?.files.length > 0) {
            processFiles(e.dataTransfer.files);
        }
    };
    const removeLocalImage = (index) => {
        URL.revokeObjectURL(previewImages.value[index].preview);
        previewImages.value.splice(index, 1);
    };
    const deleteFromServer = async (id, index) => {
        if (!confirm('Вы уверены, что хотите удалить это изображение с сервера?')) return;

        try {
            await reportService.deleteImage(id);
            serverImages.value.splice(index, 1); // Удаляем из отображения
        } catch (error) {
            if (error.response?.status === 403) {
                return;
            }
            console.error(error);
            alert('Не удалось удалить картинку');
        }
    };
    const saveEditedImage = async (event, index) => {
        const file = event.target.files[0];
        // file exist
        if (!file || !file.type.startsWith('image/')) return;

        const imageId = serverImages.value[index].id;
        const formData = Object.entries({ image: file, _method: 'PUT' })
            .reduce((fd, [k, v]) =>
                (fd.append(k, v), fd), new FormData());
        try {
            const response = await reportService.saveEditedImage(imageId, formData);
            console.log(response) // не приходить відповідь
            // Обновляем картинку на клиенте данными с сервера
            serverImages.value[index].url = response.data.url;
            serverImages.value[index].isEditing = false;
        } catch (error) {
            if (error.response?.status === 403) {
                return;
            }
            console.error(error);
            alert('Ошибка при обновлении изображения');
        }
    };

    return {
        handleDrop,
        handleFileChange,
        previewImages,
        removeLocalImage,
        uploadImages,
        isUploading,
        serverImages,
        saveEditedImage,
        deleteFromServer,
        isDragOver,
        canUpdateImage,
        canDeleteImage,
        fetchServerImages,
        processingOptions
    };
});
