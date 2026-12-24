<template>
    <div class="min-h-screen flex flex-col bg-[#F8FAFC] text-[#18202C]">
        <!-- Top Header Workshop -->
        <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#1E293B] text-white flex items-center justify-center shrink-0">
                    <Wrench class="w-4 h-4" />
                </div>
                <div>
                    <div class="text-sm font-extrabold tracking-tight leading-none">SIAP-SABLON</div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mt-1">
                        Mode Bengkel • Produksi
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <router-link
                    v-if="isOfficeUser"
                    to="/office/dashboard"
                    class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-[#18202C] text-xs font-bold flex items-center gap-1.5 transition"
                >
                    <LayoutDashboard class="w-3.5 h-3.5" />
                    <span class="hidden sm:inline">Kantor</span>
                </router-link>
                <router-link
                    v-if="authStore.user?.role === 'kepala_produksi'"
                    to="/workshop/klaim"
                    class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-[#18202C] text-xs font-bold"
                >
                    Klaim belanja
                </router-link>
                <router-link
                    to="/workshop/spk"
                    class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-[#18202C] text-xs font-bold"
                >
                    Antrean SPK
                </router-link>

                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 text-xs font-semibold text-[#18202C]">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>{{ authStore.user?.name || 'Staf Produksi' }}</span>
                </div>

                <button
                    type="button"
                    @click="handleLogout"
                    class="p-2 sm:px-3 sm:py-2 rounded-xl border border-slate-200 hover:bg-red-50 hover:border-red-200 text-red-600 text-xs font-bold flex items-center gap-1.5 transition cursor-pointer"
                    title="Keluar"
                >
                    <LogOut class="w-4 h-4" />
                    <span class="hidden sm:inline">Keluar</span>
                </button>
            </div>
        </header>

        <!-- Konten Utama -->
        <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-6">
            <router-view />
        </main>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { Wrench, LayoutDashboard, LogOut } from 'lucide-vue-next';
import { useAuthStore } from '../stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const isOfficeUser = computed(() => {
    const role = authStore.user?.role;
    return role === 'owner' || role === 'admin';
});

async function handleLogout() {
    await authStore.logout();
    router.push('/workshop/login');
}
</script>