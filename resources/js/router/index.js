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
import MasterDataView from '../views/office/MasterDataView.vue';
import WorkshopLayout from '../layouts/WorkshopLayout.vue';
import SpkQueueView from '../views/workshop/SpkQueueView.vue';
import KlaimBelanjaView from '../views/workshop/KlaimBelanjaView.vue';
import PublicTrackingView from '../views/PublicTrackingView.vue';
import SpkManagementView from '../views/office/SpkManagementView.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', redirect: '/login' },
        { path: '/login', component: LoginOffice },
        { path: '/workshop/login', component: LoginWorkshop },
        { path: '/p/:token', component: PublicTrackingView },
        { path: '/produksi', component: SpkQueueView },
        {
            path: '/office',
            component: OfficeLayout,
            meta: { requiresAuth: true, roles: ['owner', 'admin'] },
            children: [
                { path: 'dashboard', component: DashboardView },
                { path: 'pesanan', component: PesananListView },
                { path: 'pesanan/buat', component: PesananCreateView },
                { path: 'pelanggan', component: PelangganView },
                { path: 'katalog', component: KatalogView },
                { path: 'keuangan', component: KeuanganView },
                { path: 'laporan', component: LaporanView },
                { path: 'master-data', component: MasterDataView },
                { path: 'spk', component: SpkManagementView },
            ],
        },
        {
            path: '/workshop',
            component: WorkshopLayout,
            meta: { requiresAuth: true },
            children: [
                { path: '', redirect: '/workshop/spk' },
                { path: 'spk', name: 'workshop.spk', component: SpkQueueView },
                { path: 'klaim', component: KlaimBelanjaView, meta: { roles: ['kepala_produksi'] } },
            ],
        },
    ],
});

router.beforeEach((to, from, next) => {
    const auth = useAuthStore();
    if (to.path === '/produksi') {
        return next(auth.isAuthenticated ? '/workshop/spk' : '/workshop/login');
    }
    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return next('/login');
    }

    const roles = to.matched.find((route) => route.meta.roles)?.meta.roles;
    if (roles && !roles.includes(auth.user?.role)) {
        return next(auth.user?.role === 'operator' || auth.user?.role === 'kepala_produksi'
            ? '/workshop/spk'
            : '/login');
    }

    return next();
});

export default router;