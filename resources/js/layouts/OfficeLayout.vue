<template>
    <div class="flex h-screen overflow-hidden bg-dsp-bg text-dsp-ink">
        <!-- Backdrop Drawer Mobile -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 bg-slate-900/30 backdrop-blur-xs z-40 lg:hidden"
            @click="sidebarOpen = false"
        ></div>

        <!-- Sidebar (Desktop & Drawer Mobile) -->
        <aside
            class="flex flex-col fixed lg:static inset-y-0 left-0 z-50 w-64 shrink-0 bg-white border-r border-dsp-border p-4 transition-transform duration-200 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex items-center justify-between mb-7 px-2 pt-1">
                <router-link to="/office/dashboard" class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-dsp-primary flex items-center justify-center text-white">
                        <Shirt class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="text-sm font-extrabold tracking-tight text-dsp-ink leading-none">SIAP-SABLON</div>
                        <div class="text-[10px] font-semibold tracking-wider text-dsp-muted uppercase mt-1">Manajemen Workshop</div>
                    </div>
                </router-link>
                <button class="lg:hidden text-dsp-muted hover:text-dsp-ink" @click="sidebarOpen = false">
                    <X class="w-5 h-5" />
                </button>
            </div>

            <nav class="space-y-6 flex-1 overflow-y-auto">
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-dsp-muted px-3 mb-2">Operasional</div>
                    <ul class="space-y-1">
                        <li v-for="item in menuOperasional" :key="item.to">
                            <router-link
                                :to="item.to"
                                @click="sidebarOpen = false"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition"
                                :class="route.path === item.to ? 'bg-dsp-primary text-white font-semibold shadow-xs' : 'text-dsp-muted hover:bg-dsp-card hover:text-dsp-ink'"
                            >
                                <component :is="item.icon" class="w-4 h-4 shrink-0" />
                                <span>{{ item.label }}</span>
                            </router-link>
                        </li>
                    </ul>
                </div>

                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-dsp-muted px-3 mb-2">Keuangan & HPP</div>
                    <ul class="space-y-1">
                        <li v-for="item in menuKeuangan" :key="item.to">
                            <router-link
                                :to="item.to"
                                @click="sidebarOpen = false"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition"
                                :class="route.path === item.to ? 'bg-dsp-primary text-white font-semibold shadow-xs' : 'text-dsp-muted hover:bg-dsp-card hover:text-dsp-ink'"
                            >
                                <component :is="item.icon" class="w-4 h-4 shrink-0" />
                                <span>{{ item.label }}</span>
                            </router-link>
                        </li>
                    </ul>
                </div>

                <div class="pt-2">
                    <router-link
                        to="/workshop/spk"
                        class="flex items-center justify-between px-3 py-2.5 rounded-xl bg-dsp-card border border-dsp-border text-dsp-ink text-xs font-bold hover:bg-slate-200/70 transition"
                    >
                        <span class="flex items-center gap-2">
                            <Wrench class="w-4 h-4 text-dsp-primary" />
                            <span>Buka Mode Bengkel</span>
                        </span>
                        <span>→</span>
                    </router-link>
                </div>
            </nav>

            <div class="pt-3 border-t border-dsp-border">
                <button
                    type="button"
                    @click="handleLogout"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-red-600 hover:bg-red-50 transition cursor-pointer"
                >
                    <LogOut class="w-4 h-4" />
                    <span>Keluar ({{ authStore.user?.name || 'Owner' }})</span>
                </button>
            </div>
        </aside>

        <!-- Area Utama -->
        <div class="flex flex-col flex-1 min-w-0 overflow-hidden">
            <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-dsp-border px-4 sm:px-6 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="lg:hidden p-2 rounded-lg text-dsp-muted hover:text-dsp-ink cursor-pointer"
                        @click="sidebarOpen = true"
                    >
                        <Menu class="w-5 h-5" />
                    </button>
                    <span class="text-xs font-bold text-dsp-ink tracking-tight lg:hidden">SIAP-SABLON</span>
                    <span class="hidden lg:inline-block text-xs font-semibold px-3 py-1 rounded-full bg-dsp-card text-dsp-muted">
                        Panel Manajemen • December Screen Printing
                    </span>
                </div>

                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-dsp-primary flex items-center justify-center text-white font-bold text-xs">
                        {{ (authStore.user?.name || 'O').charAt(0).toUpperCase() }}
                    </div>
                    <span class="hidden sm:block text-xs font-semibold text-dsp-ink">{{ authStore.user?.name || 'Owner' }}</span>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 lg:pb-8">
                <div class="max-w-7xl mx-auto">
                    <router-view />
                </div>
            </main>

            <!-- Bottom Navigation Bar Mobile (Gaya Referensi) -->
            <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 h-16 bg-white border-t border-dsp-border grid grid-cols-4">
                <router-link
                    to="/office/dashboard"
                    class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition"
                    :class="route.path === '/office/dashboard' ? 'text-dsp-ink font-bold' : 'text-dsp-muted'"
                >
                    <span v-if="route.path === '/office/dashboard'" class="absolute top-0 w-8 h-0.5 bg-dsp-primary rounded-full"></span>
                    <LayoutDashboard class="w-4 h-4" />
                    <span>Dashboard</span>
                </router-link>
                <router-link
                    to="/office/pesanan"
                    class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition"
                    :class="route.path.includes('/office/pesanan') ? 'text-dsp-ink font-bold' : 'text-dsp-muted'"
                >
                    <span v-if="route.path.includes('/office/pesanan')" class="absolute top-0 w-8 h-0.5 bg-dsp-primary rounded-full"></span>
                    <FileText class="w-4 h-4" />
                    <span>Nota</span>
                </router-link>
                <router-link
                    to="/workshop/spk"
                    class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold text-dsp-muted hover:text-dsp-ink transition"
                >
                    <BarChart2 class="w-4 h-4" />
                    <span>Produksi</span>
                </router-link>
                <router-link
                    to="/office/keuangan"
                    class="relative flex flex-col items-center justify-center gap-1 text-[10px] font-semibold transition"
                    :class="route.path === '/office/keuangan' || route.path === '/office/laporan' ? 'text-dsp-ink font-bold' : 'text-dsp-muted'"
                >
                    <span v-if="route.path === '/office/keuangan' || route.path === '/office/laporan'" class="absolute top-0 w-8 h-0.5 bg-dsp-primary rounded-full"></span>
                    <FileSpreadsheet class="w-4 h-4" />
                    <span>Laporan</span>
                </router-link>
            </nav>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
    Shirt, X, Menu, LayoutDashboard, FileText, Users,
    Package, Wallet, BarChart2, FileSpreadsheet, Wrench, LogOut, Settings2, ClipboardList
} from 'lucide-vue-next';
import { useAuthStore } from '../stores/auth';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const sidebarOpen = ref(false);

const menuOperasional = [
    { to: '/office/dashboard', label: 'Dashboard', icon: LayoutDashboard },
    { to: '/office/pesanan', label: 'Nota & SPK', icon: FileText },
    { to: '/office/spk', label: 'Kontrol SPK', icon: ClipboardList },
    { to: '/office/pelanggan', label: 'Pelanggan & Poin', icon: Users },
    { to: '/office/katalog', label: 'Katalog & Bahan', icon: Package },
    { to: '/office/master-data', label: 'Master Data & Aturan', icon: Settings2 },
];

const menuKeuangan = [
    { to: '/office/keuangan', label: 'Buku Kas & HPP', icon: Wallet },
    { to: '/office/laporan', label: 'HPP Balancing & Laporan', icon: BarChart2 },
];

async function handleLogout() {
    await authStore.logout();
    router.push('/login');
}
</script>