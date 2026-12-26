<template>
    <!-- Звичайний блок замість зайвого <template> -->
    <div class="max-w-7xl mx-auto px-4 pt-6">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Оплата скасована
        </h2>
    </div>

    <!-- Основний контейнер -->
    <div class="cancel-container py-12">
        <div class="card cancel-card">
            <div class="icon cancel-icon">!</div>

            <h2>Оформлення перервано</h2>
            <p class="message">
                Ви скасували процес оплати або стався збій. Кошти з вашого рахунку списані не були.
            </p>

            <div class="info-box">
                <p>Якщо це сталося помилково, ви можете повернутися до оформлення та спробувати ще раз.</p>
            </div>

            <!-- Використовуємо router-link замість <a>, щоб не перезавантажувати SPA -->
            <div class="actions">
                <router-link to="/checkout" class="btn btn-primary">Повторити спробу</router-link>
                <router-link to="/me" class="btn btn-secondary">В особистий кабінет</router-link>
            </div>
        </div>
    </div>
</template>


<script setup lang="ts">
</script>

<style scoped>
.cancel-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 50vh;
  /*font-family: sans-serif;*/
  background-color: #f9fafb;
}
.card {
  background: white;
  padding: 2.5rem;
  border-radius: 12px;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
  text-align: center;
  max-width: 450px;
  width: 100%;
}
.icon {
  font-size: 2.5rem;
  width: 70px;
  height: 70px;
  line-height: 65px;
  margin: 0 auto 1.5rem;
  border-radius: 50%;
  font-weight: bold;
}
.cancel-icon {
  background: #fef7ea;
  color: #b06000;
  border: 2px solid #ffe2b3;
}
h2 {
  font-size: 1.5rem;
  color: #202124;
  margin-bottom: 0.5rem;
  font-weight: 600;
}
.message {
  color: #5f6368;
  margin-bottom: 1.5rem;
  font-size: 1rem;
  line-height: 1.5;
}
.info-box {
  background: #f8f9fa;
  padding: 1rem;
  border-radius: 8px;
  margin-bottom: 2rem;
  text-align: left;
  font-size: 0.9rem;
  color: #5f6368;
}
.actions {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
.btn {
  display: inline-block;
  padding: 0.75rem 1.5rem;
  border-radius: 6px;
  text-decoration: none;
  font-weight: bold;
  width: 100%;
  box-sizing: border-box;
  transition: background 0.2s;
}
.btn-primary {
  background: #1a73e8;
  color: white;
}
.btn-primary:hover {
  background: #1557b0;
}
.btn-secondary {
  background: #f1f3f4;
  color: #3c4043;
}
.btn-secondary:hover {
  background: #e8eaed;
}
</style>
