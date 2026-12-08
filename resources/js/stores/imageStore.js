import { defineStore } from "pinia";
import { onMounted, ref } from "vue";
import { reportService } from '@/services/reportService';

export const useImageStore = defineStore('image', () => {
    const previewImages = ref([]); // Для превью до отправки
    const serverImages = ref([]); // Для картинок, которые уже на сервере
    const isUploading = ref(false);
    const isDragOver = ref(false); // Управляет подсветкой

    const fetchServerImages = async () => {
        try {
            const response = await reportService.fetchServerImages();

            // Заполняем массив серверных картинок данными из БД
            serverImages.value = response.data.images.map(img => ({
                ...img,
                isEditing: false // не забываем добавить флаг для редактирования
            }));
        } catch (error) {
            console.error('Не удалось загрузить картинки с сервера:', error);
        }
    };
    // Отправка изображений на Laravel-бэкенд (сервер)
    const uploadImages = async () => {
        if (previewImages.value.length === 0) return;
        isUploading.value = true;
        const formData = new FormData();
        previewImages.value.forEach(item => formData.append('images[]', item.file));
        try {
            const response = await reportService.uploadImages(formData)
            // Laravel должен вернуть массив объектов с id и url
            // Пример ответа: [{id: 1, url: '/storage/uploads/1.jpg'}, ...]
            serverImages.value.push(...response.data.images.map(img => ({
                ...img, // .map - робить новий изменнений масив
                isEditing: false // флаг для переключения режима редактирования
            }))); // без ...(spread operator) буде масив в масиві(вложенность,яка зламає верстку)
            // Очищаем локальное превью
            previewImages.value.forEach(item => URL.revokeObjectURL(item.preview));
            previewImages.value = [];
        } catch (error) {
            if (error.response?.status === 403) {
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
            const previewUrl = URL.createObjectURL(file); // Blob URL (існує в цій вкладці  до тех пор, пока документ (страница)
            // blob:http://localhost/e732168e-8b34-4d77-b42d-10f59ae0e8b6
            // живёт в этой вкладке, либо пока вы вручную не удалите ссылку из памяти с помощью метода URL.revokeObjectURL(previewUrl))
            previewImages.value.push({ file, preview: previewUrl });
        });
    };
    // Обработка обычного выбора через клик и окно проводника
    const handleFileChange = (e) => { processFiles(e.target.files); e.target.value = ''; };
    // ОБРАБОТКА ДРОПА (ПЕРЕТАСКИВАНИЯ) МЫШЬЮ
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
        if (!file || !file.type.startsWith('image/')) return;

        const imageId = serverImages.value[index].id;

        const formData = Object.entries({ image: file, _method: 'PUT' })
            .reduce((fd, [k, v]) =>
                (fd.append(k, v), fd), new FormData());
        try {
            const response = await reportService.saveEditedImage(imageId, formData);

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

    onMounted(() => {
        fetchServerImages();
    });
    return {
        handleDrop, handleFileChange, previewImages, removeLocalImage, uploadImages, isUploading, serverImages, saveEditedImage, deleteFromServer,
    };
});
