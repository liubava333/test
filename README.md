# Назва проєкту (Laravel + Vue 3 SPA)

Повноцінний веб-додаток із роздільною архітектурою (REST API + SPA), фоновою обробкою важких завдань через черги та оновленням прогресу в реальному часі через WebSockets.

## Архітектура та технології

* **Backend:** Laravel (REST API, Queues, Laravel Reverb).
* **Frontend:** Vue 3 (`<script setup>`), Pinia (стан магазину, синхронізований із `localStorage`), Axios.
* **Автентифікація:** Оскільки використовується роздільна SPA без Inertia, авторизація працює через **API-токени (Bearer)** за допомогою **Laravel Sanctum**, а не через сесії та cookies (тому CSRF-захист не потрібен).
* **Асинхронність та WebSockets:** Важкі операції (генерація CSV/PDF-звітів, парсинг файлів) не блокують інтерфейс — Laravel ставить завдання у фонову чергу, а фронтенд відстежує статус виконання у реальному часі через WebSockets (Laravel Reverb).
* **Планувальник завдань (Cron):** Налаштовано автоматичну генерацію щотижневих звітів по замовленнях за розкладом (щоп'ятниці о 20:00) через Laravel Scheduler у фоновому режимі.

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

## Запуск фонових процесів (локальна розробка)

Для повноцінної роботи черг, WebSocket-сповіщень та розкладу завдань запустіть у окремих вкладках терміналу:

```bash
# Обробка фонових черг (генерація звітів, парсинг, відправка email)
./vendor/bin/sail artisan queue:work

# WebSocket-сервер для оновлення прогрес-барів у реальному часі
./vendor/bin/sail artisan reverb:start

# Планувальник завдань (щотижнева автогенерація звітів по крону)
./vendor/bin/sail artisan schedule:work
```

*(Примітка: якщо база замовлень `Orders` порожня, наповніть її командою `sail artisan db:seed`).*

---


## Оплата та інтеграція зі Stripe (Webhooks)

Обробка платежів побудована через **Stripe Checkout** із підтвердженням оплати через **Webhooks** (`POST /api/stripe/webhook`):
1. Після успішної оплати Stripe надсилає подію `checkout.session.completed` на бекенд.
2. Контролер перевіряє цифровий підпис запиту (`Stripe-Signature`), у межах транзакції БД змінює статус замовлення на `paid`, автоматично списує куплену кількість товарів зі складу та запускає подію `OrderPaid` (для відправки сповіщень/листів).

### Тестування вебхуків у локальному середовищі

1. Запустіть Stripe CLI у Docker для перенаправлення подій на локальний сервер:
   ```bash
   WWWUSER=1000 WWWGROUP=1000 docker compose run --rm -e STRIPE_API_KEY=ваш_тестовий_ключ_stripe stripe listen --forward-to http://laravel.test/api/stripe/webhook
   ```
2. Скопіюйте згенерований у терміналі секрет підпису (`whsec_...`) та додайте його у файл `.env`:
   ```env
   STRIPE_WEBHOOK_SECRET=whsec_...
   ```
