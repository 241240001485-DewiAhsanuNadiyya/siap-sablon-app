<template>
    <div class="min-h-screen flex flex-col justify-between bg-[#F8FAFC] px-4 py-8 text-[#18202C]">
        <div class="text-center pt-2">
            <span class="text-[11px] font-bold tracking-[0.2em] text-slate-400 uppercase">
                Panel Pemilik
            </span>
        </div>

        <div class="w-full max-w-sm mx-auto my-auto">
            <div class="text-center mb-8">
                <div class="w-16 h-16 mx-auto rounded-2xl border-2 border-dashed border-slate-300 bg-white flex items-center justify-center mb-4">
                    <Shirt class="w-7 h-7 text-[#1E293B]" />
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">SIAP-SABLON</h1>
                <p class="text-xs text-slate-500 mt-1">Masuk ke Panel Manajemen Workshop</p>
            </div>

            <form @submit.prevent="handleSubmit" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#18202C] mb-1.5">Username atau email</label>
                    <input
                        v-model.trim="username"
                        type="text"
                        autocomplete="username"
                        placeholder="admin"
                        required
                        class="w-full px-4 py-3 rounded-xl bg-white border border-slate-200 text-sm text-[#18202C] focus:outline-none focus:border-[#1E293B] transition"
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#18202C] mb-1.5">Password</label>
                    <input
                        v-model="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="w-full px-4 py-3 rounded-xl bg-white border border-slate-200 text-sm text-[#18202C] focus:outline-none focus:border-[#1E293B] transition"
                    />
                </div>
                <div v-if="errorMsg" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-600">
                    {{ errorMsg }}
                </div>
                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full py-3.5 rounded-xl bg-[#1E293B] hover:bg-[#0F172A] text-white font-semibold text-sm shadow-sm transition cursor-pointer disabled:opacity-60"
                >
                    {{ loading ? 'Memverifikasi...' : 'Masuk ke Dashboard' }}
                </button>
            </form>

            <div class="mt-6 p-4 rounded-2xl bg-white border border-slate-200">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
                    Akses Tim Produksi
                </div>
                <p class="text-xs text-slate-500 leading-relaxed mb-3">
                    Tim produksi dapat masuk menggunakan PIN staf atau memantau antrean SPK melalui mode bengkel.
                </p>
                <router-link
                    to="/workshop/login"
                    class="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-[#18202C] font-semibold text-xs flex items-center justify-center gap-2 transition"
                >
                    <KeyRound class="w-3.5 h-3.5 text-[#1E293B]" />
                    <span>Masuk Mode Bengkel (PIN Staf)</span>
                </router-link>
            </div>
        </div>

        <div class="text-center pb-2">
            <p class="text-[11px] text-slate-400">SIAP-SABLON • Manajemen Workshop</p>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { Shirt, KeyRound } from 'lucide-vue-next';
import { useAuthStore } from '../../stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const username = ref('');
const password = ref('');
const loading = ref(false);
const errorMsg = ref('');

async function handleSubmit() {
    loading.value = true;
    errorMsg.value = '';
    try {
        await authStore.loginOffice(username.value, password.value);
        router.push('/office/dashboard');
    } catch (err) {
        errorMsg.value = err.response?.data?.message || 'Username atau password salah.';
    } finally {
        loading.value = false;
    }
}
</script>