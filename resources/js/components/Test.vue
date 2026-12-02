<script>
import {onMounted, ref, reactive, watch, onUnmounted} from 'vue';
import {useAuthStore} from "../stores/authStore1.js";
import { useRouter } from 'vue-router';


export default {
    name: "Test",
    setup(){
        const authStore = useAuthStore()
        const router = useRouter();
        const haveToRegister = ref(false);
        const form = reactive({
            name: '',
            email: '',
            password: ''
        })
        const handleRegister = async() => {
            try{
                await authStore.register({name:form.name,email:form.email,password:form.password});
                return router.push('/me')

            }catch(e) {
                console.log(e)
            }
        }
        const handleLogin = async() => {
            try{
                await authStore.login(form);
                return router.push('/me')

            }catch(e) {
                console.log(e)
            }
        }
        return {
            haveToRegister,form,authStore,handleRegister,handleLogin,
        }
    }
}
</script>

<template>
<div v-if="haveToRegister">
    <form @submit.prevent="handleRegister">
        <input v-model="form.name" placeholder="name">
        <input v-model="form.email" placeholder="email">
        <input v-model="form.password" placeholder="password">
        <button type="submit" :disabled="authStore.isLoading"> {{authStore.isLoading ? 'Реєстраціяє' : 'Створити акаунт' }}</button>
    </form>
    <div v-if="authStore.errorMessage"  class="max-w-md mx-auto mt-4">
        <div
            class="flex items-center gap-3 p-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg shadow-sm"
            role="alert"
        >
            <!-- Исправленный и чистый SVG консорциума W3C без опечаток -->
            <svg class="flex-shrink-0 w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20" xmlns="http://w3.org">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
            </svg>

            <span class="font-medium">{{ authStore.errorMessage }}</span>
        </div>
    </div>
    <button @click.prevent="haveToRegister=false">Вже є акаунт?</button>
</div>
    <div v-if="!haveToRegister ">
        <form @submit.prevent="handleLogin">
            <input type="email" v-model.trim="form.email" placeholder="email">
            <input type="password" v-model="form.password" placeholder="password">
            <button type="submit" :disabled="authStore.isLoading">ЛОгін</button>
        </form>
        <div v-if="authStore.errorMessage" class="max-w-md mx-auto mt-4">
            <div
                class="flex items-center gap-3 p-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg shadow-sm"
                role="alert"
            >
                <!-- Исправленный и чистый SVG консорциума W3C без опечаток -->
                <svg class="flex-shrink-0 w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20" xmlns="http://w3.org">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>

                <span class="font-medium">{{ authStore.errorMessage }}</span>
            </div>
        </div>
    <button @click.prevent="haveToRegister=true">Створити акаунт</button>
    </div>
</template>

<style scoped>

</style>
