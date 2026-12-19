import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import LoginOffice from '../views/auth/LoginOffice.vue';
import LoginWorkshop from '../views/auth/LoginWorkshop.vue';
import OfficeLayout from '../layouts/OfficeLayout.vue';
import DashboardView from '../views/office/DashboardView.vue';
import PesananListView from '../views/office/PesananListView.vue';
import PesananCreateView from '../views/office/PesananCreateView.vue';
import WorkshopLayout from '../layouts/WorkshopLayout.vue';
import SpkQueueView from '../views/workshop/SpkQueueView.vue';

const ComingSoon = (title) => ({
    template: `<div class="bg-white dark:bg-dsp-surface border border-slate-200 dark:border-dsp-border rounded-2xl p-6"><h1 class="text-lg font-bold">${title}</h1><p class="text-xs text-slate-400 mt-1">Siap dibangun di tahap berikutnya.</p></div>`,
});

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', redirect: '/login' },
        { path: '/login', component: LoginOffice },
        { path: '/workshop/login', component: LoginWorkshop },
        {
            path: '/office',
            component: OfficeLayout,
            meta: { requiresAuth: true },
            children: [
                { path: 'dashboard', component: DashboardView },
                { path: 'pesanan', component: PesananListView },
                { path: 'pesanan/buat', component: PesananCreateView },
                { path: 'pelanggan', component: ComingSoon('Pelanggan & Poin Loyalitas') },
                { path: 'katalog', component: ComingSoon('Katalog Layanan & Bahan Baku') },
                { path: 'keuangan', component: ComingSoon('Buku Kas & Realisasi HPP') },
                { path: 'laporan', component: ComingSoon('Laporan Laba Rugi') },
            ],
        },
        {
            path: '/workshop',
            component: WorkshopLayout,
            meta: { requiresAuth: true },
            children: [
                { path: '', redirect: '/workshop/spk' },
                { path: 'spk', name: 'workshop.spk', component: SpkQueueView },
            ],
        },
    ],
});

router.beforeEach((to, from, next) => {
    const auth = useAuthStore();
    if (to.meta.requiresAuth && !auth.isAuthenticated) next('/login');
    else next();
});

export default router;