# Назва проєкту (Laravel + Vue 3 SPA)

Повноцінний веб-додаток із роздільною архітектурою (REST API + SPA), фоновою обробкою важких завдань через черги та оновленням прогресу в реальному часі через WebSockets.

## Архітектура та технології

* **Backend:** Laravel (REST API, Queues, Laravel Reverb).
* **Frontend:** Vue 3 (`<script setup>`), Pinia (стан магазину, синхронізований із `localStorage`), Axios.
* **Автентифікація:** Оскільки використовується роздільна SPA без Inertia, авторизація працює через **API-токени (Bearer)** за допомогою **Laravel Sanctum**, а не через сесії та cookies (тому CSRF-захист не потрібен).
* **Асинхронність та WebSockets:** Важкі операції (генерація CSV/PDF-звітів, парсинг файлів) не блокують інтерфейс — Laravel ставить завдання у фонову чергу, а фронтенд відстежує статус виконання у реальному часі через WebSockets (Laravel Reverb).

---

## Швидкий старт (Первинне налаштування)

1. **Запустіть контейнери Laravel Sail та встановіть залежності:**
   ```bash
   ./vendor/bin/sail up -d
   sail composer install
   sail npm install
   ```

2. **Налаштуйте змінні середовища (`.env`), міграції та тестові дані:**
   ```bash
   cp .env.example .env
   sail artisan key:generate
   sail artisan migrate --seed
   ```

3. **Створіть символічне посилання для доступу до завантажених фото:**
   ```bash
   sail artisan storage:link
   ```

4. **Запустіть фронтенд-збірку (Vite):**
   ```bash
   sail npm run dev
   ```

---

## Запуск фонових процесів (для звітів та парсингу файлів)

Для коректної роботи **генератора звітів** та **парсингу завантажених файлів** запустіть у двох окремих вкладках терміналу:

```bash
# 1. Обробник фонових черг (генерація звітів та розбір файлів)
sail artisan queue:work

# 2. WebSocket-сервер для відображення прогресу в реальному часі
sail artisan reverb:start
```
*(Примітка: якщо база замовлень `Orders` порожня, наповніть її командою `sail artisan db:seed`).*

---

## Тестування оплат через Stripe (Webhook)

Щоб протестувати прийом оплат через Stripe у локальному середовищі, запустіть Stripe CLI для перенаправлення вебхуків на ваш сервер:

```bash
WWWUSER=1000 WWWGROUP=1000 docker compose run --rm -e STRIPE_API_KEY=ваш_тестовий_ключ_stripe stripe listen --forward-to http://laravel.test/api/stripe/webhook
```

