<template>
    <div class="mx-auto max-w-2xl space-y-5">
        <div>
            <h1 class="text-2xl font-extrabold">Klaim Belanja</h1>
            <p class="text-sm text-slate-500">Klaim menunggu verifikasi Owner/Admin dan belum dihitung sebagai pengeluaran.</p>
        </div>
        <div v-if="message" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ message }}</div>
        <div v-if="errorMsg" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ errorMsg }}</div>
        <form class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5" @submit.prevent="submitClaim">
            <label class="block text-xs font-bold">PIN konfirmasi 4 digit
                <input v-model="form.pin" required inputmode="numeric" maxlength="4" pattern="[0-9]{4}" type="password" class="field mt-1">
            </label>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="text-xs font-bold">Nominal
                    <input v-model.number="form.nominal" required type="number" min="1" class="field mt-1">
                </label>
                <label class="text-xs font-bold">Tanggal transaksi
                    <input v-model="form.tanggal_transaksi" required type="date" class="field mt-1">
                </label>
            </div>
            <label class="block text-xs font-bold">Terkait nota (opsional)
                <select v-model="form.pesanan_id" class="field mt-1">
                    <option value="">Tidak terkait nota tertentu</option>
                    <option v-for="order in orders" :key="order.id" :value="order.id">{{ order.kode_nota }} · {{ order.pelanggan?.nama_pelanggan }}</option>
                </select>
            </label>
            <label class="block text-xs font-bold">Keterangan
                <textarea v-model.trim="form.keterangan" required maxlength="255" rows="3" class="field mt-1"></textarea>
            </label>
            <label class="block text-xs font-bold">Foto bukti/nota
                <input type="file" accept="image/*" class="field mt-1" @change="form.bukti = $event.target.files?.[0] || null">
            </label>
            <button :disabled="submitting" class="w-full rounded-xl bg-slate-800 px-4 py-3 text-sm font-bold text-white disabled:opacity-50">
                {{ submitting ? 'Mengirim...' : 'Kirim klaim untuk verifikasi' }}
            </button>
        </form>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../../services/api';

const form = reactive({
    pin: '', nominal: '', tanggal_transaksi: new Date().toISOString().slice(0, 10),
    pesanan_id: '', keterangan: '', bukti: null,
});
const orders = ref([]);
const submitting = ref(false);
const errorMsg = ref('');
const message = ref('');
onMounted(async () => {
    try {
        const { data } = await api.get('/spk');
        const unique = new Map();
        for (const spk of data.data || []) {
            if (spk.pesanan) unique.set(spk.pesanan.id, spk.pesanan);
        }
        orders.value = [...unique.values()];
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Daftar pesanan tidak dapat dimuat.';
    }
});
async function submitClaim() {
    submitting.value = true;
    errorMsg.value = '';
    message.value = '';
    try {
        const body = new FormData();
        Object.entries(form).forEach(([key, value]) => {
            if (key !== 'bukti') body.append(key, value ?? '');
        });
        if (form.bukti) body.append('bukti', form.bukti);
        await api.post('/klaim-belanja', body, { headers: { 'Content-Type': 'multipart/form-data' } });
        message.value = 'Klaim tercatat dan menunggu verifikasi Owner/Admin.';
        Object.assign(form, { pin: '', nominal: '', pesanan_id: '', keterangan: '', bukti: null });
    } catch (error) {
        errorMsg.value = Object.values(error.response?.data?.errors || {}).flat().join(' ')
            || error.response?.data?.message || 'Klaim gagal dikirim.';
    } finally {
        submitting.value = false;
    }
}
</script>

<style scoped>
.field { @apply w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:border-slate-700; }
</style>
