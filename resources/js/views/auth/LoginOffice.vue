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

            <div class="space-y-4">
                <div id="google-signin-button" class="flex justify-center min-h-10"></div>
                <p v-if="loading" class="text-center text-xs text-slate-500">Memverifikasi akun Google...</p>
                <div v-if="errorMsg" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-600">
                    {{ errorMsg }}
                </div>
            </div>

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
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { Shirt, KeyRound } from 'lucide-vue-next';
import { useAuthStore } from '../../stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const loading = ref(false);
const errorMsg = ref('');

function loadGoogleIdentity() {
    if (window.google?.accounts?.id) return Promise.resolve();

    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://accounts.google.com/gsi/client';
        script.async = true;
        script.defer = true;
        script.onload = resolve;
        script.onerror = () => reject(new Error('Google Sign-In gagal dimuat.'));
        document.head.appendChild(script);
    });
}

onMounted(async () => {
    const clientId = import.meta.env.VITE_GOOGLE_CLIENT_ID;
    if (!clientId) {
        errorMsg.value = 'Google Sign-In belum dikonfigurasi. Isi GOOGLE_CLIENT_ID pada file .env.';
        return;
    }

    loading.value = true;
    try {
        await loadGoogleIdentity();
        window.google.accounts.id.initialize({
            client_id: clientId,
            callback: handleGoogleCredential,
        });
        window.google.accounts.id.renderButton(
            document.getElementById('google-signin-button'),
            { theme: 'outline', size: 'large', width: 320 }
        );
    } catch (error) {
        errorMsg.value = error.message || 'Google Sign-In tidak dapat dimuat.';
    } finally {
        loading.value = false;
    }
});

async function handleGoogleCredential(response) {
    if (!response.credential) {
        errorMsg.value = 'Google tidak mengembalikan token identitas.';
        return;
    }

    loading.value = true;
    errorMsg.value = '';
    try {
        await authStore.loginOffice(response.credential);
        router.push('/office/dashboard');
    } catch (err) {
        errorMsg.value = err.response?.data?.message || 'Login Google gagal.';
    } finally {
        loading.value = false;
    }
}
</script>