import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from './stores/authStore';

const routes = [
    {
        path: '/',
        name: 'home',
        // component: () => import('./components/tabs/ReportGenerator.vue'),
        component: () => import('./components/shop/Catalog.vue'),
        meta: { requiresAuth: true }
    },
    {
        path: '/auth',
        name: 'authorization',
        component: () => import('./components/AuthorizationView.vue'),
    },
    {
        path: '/me',
        name: 'profile',
        component: () => import('./components/UserProfile.vue'),
        meta: { requiresAuth: true }
    },
    {
        path: '/data-hub',
        name: 'data-hub',
        component: () => import('./components/tabs/DataHub.vue'),
        meta: { requiresAuth: true }
    },
    {
        path: '/checkout',
        name: 'checkout',
        component: () => import('./components/shop/Checkout.vue'),
        meta: { requiresAuth: true }
    },
    {
        path: '/success',
        name: 'payment.success',
        component: () => import('./components/shop/PaymentSuccess.vue'),
        meta: { requiresAuth: true }
    },
    {
        path: '/cancel',
        name: 'payment.cancel',
        component: () => import('./components/shop/PaymentCancel.vue'),
        meta: { requiresAuth: true }
    },
    {
        path: '/favorites',
        name: 'favorites',
        component: () => import('./components/shop/FavoritesPage.vue'),
        meta: { requiresAuth: true }
    },
    { path: '/product/:id',
        name: 'product',
        component: () => import('./components/shop/ProductView.vue')
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to, from) => {
    const authStore = useAuthStore();
    authStore.errorMessage = '';
    const token = localStorage.getItem('auth_token');

    if (to.path === '/auth' && (authStore.isAuthenticated || token)) {
        return '/me';
    }

    if (authStore.isAuthenticated && authStore.user) {
        return true;
    }

    if (token && !authStore.user) {
        try {
            await authStore.fetchUser();
        } catch (e) {
            return '/auth';
        }
    }

    const hasValidToken = !!localStorage.getItem('auth_token');

    if (to.meta.requiresAuth && !hasValidToken) {
        return '/auth';
    }

    return true;
});

export default router;
