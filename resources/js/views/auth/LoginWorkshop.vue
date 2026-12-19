<template>
    <div class="min-h-screen flex items-center justify-center bg-dsp-bg px-4 py-8">
        <div class="w-full max-w-sm bg-white border border-dsp-border rounded-2xl p-6 shadow-xs">
            <div class="text-center mb-6">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-dsp-card text-dsp-primary flex items-center justify-center mb-3">
                    <Wrench class="w-6 h-6" />
                </div>
                <h1 class="text-lg font-extrabold text-dsp-ink">Mode Bengkel DSP</h1>
                <p class="text-xs text-dsp-muted mt-1">Pilih nama staf & masukkan PIN akses</p>
            </div>

            <form @submit.prevent="handlePinLogin" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-dsp-ink mb-1.5">
                        Nama Staf Produksi
                    </label>
                    <select
                        v-model="selectedUserId"
                        required
                        class="w-full px-3.5 py-3 rounded-xl bg-white border border-dsp-border text-sm text-dsp-ink focus:outline-none focus:border-dsp-primary"
                    >
                        <option value="" disabled>-- Pilih Nama Anda --</option>
                        <option v-for="staf in staffList" :key="staf.id" :value="staf.id">
                            {{ staf.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-dsp-ink mb-1.5">
                        PIN Akses
                    </label>
                    <input
                        v-model="pin"
                        type="password"
                        inputmode="numeric"
                        maxlength="4"
                        pattern="[0-9]{4}"
                        required
                        placeholder="••••"
                        class="w-full px-4 py-3 rounded-xl bg-white border border-dsp-border text-center tracking-[0.5em] text-lg font-bold text-dsp-ink focus:outline-none focus:border-dsp-primary"
                    />
                </div>

                <div v-if="errorMsg" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-600">
                    {{ errorMsg }}
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full py-3 rounded-xl bg-dsp-primary hover:bg-dsp-primaryHover text-white font-bold text-sm transition cursor-pointer disabled:opacity-60"
                >
                    {{ loading ? 'Membuka Antrean...' : 'Masuk Workshop' }}
                </button>
            </form>

            <div class="mt-5 text-center">
                <router-link to="/login" class="text-xs text-dsp-muted hover:text-dsp-ink transition">
                    ← Kembali ke Login Kantor
                </router-link>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { Wrench } from 'lucide-vue-next';
import api from '../../services/api';
import { useAuthStore } from '../../stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const staffList = ref([]);
const selectedUserId = ref('');
const pin = ref('');
const loading = ref(false);
const errorMsg = ref('');

onMounted(async () => {
    try {
        const { data } = await api.get('/auth/staf-produksi');
        staffList.value = data.data || data || [];
    } catch (error) {
        staffList.value = [];
        errorMsg.value = error.response?.data?.message || 'Daftar staf gagal dimuat.';
    }
});

async function handlePinLogin() {
    loading.value = true;
    errorMsg.value = '';
    try {
        await authStore.loginWorkshop(selectedUserId.value, pin.value);
        router.push('/workshop/spk');
    } catch (err) {
        errorMsg.value = err.response?.data?.message || 'PIN salah. Silakan coba lagi.';
    } finally {
        loading.value = false;
    }
}
</script>