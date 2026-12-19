import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import LoginOffice from '../views/auth/LoginOffice.vue';
import LoginWorkshop from '../views/auth/LoginWorkshop.vue';
import OfficeLayout from '../layouts/OfficeLayout.vue';
import DashboardView from '../views/office/DashboardView.vue';
import PesananListView from '../views/office/PesananListView.vue';
import PesananCreateView from '../views/office/PesananCreateView.vue';
import PelangganView from '../views/office/PelangganView.vue';
import KatalogView from '../views/office/KatalogView.vue';
import KeuanganView from '../views/office/KeuanganView.vue';
import LaporanView from '../views/office/LaporanView.vue';
import WorkshopLayout from '../layouts/WorkshopLayout.vue';
import SpkQueueView from '../views/workshop/SpkQueueView.vue';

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
                { path: 'pelanggan', component: PelangganView },
                { path: 'katalog', component: KatalogView },
                { path: 'keuangan', component: KeuanganView },
                { path: 'laporan', component: LaporanView },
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