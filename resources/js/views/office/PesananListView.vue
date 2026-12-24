<template>
    <div>
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">Nota & SPK</h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Kelola seluruh pesanan masuk, status pembayaran, dan antrean SPK
                </p>
            </div>
            <router-link
                to="/office/pesanan/buat"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#1E293B] hover:bg-[#0F172A] text-white text-xs font-bold transition shrink-0"
            >
                <Plus class="w-4 h-4" />
                <span>Buat Nota & SPK</span>
            </router-link>
        </div>

        <div v-if="actionMessage" class="mb-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ actionMessage }}</div>
        <div v-if="actionError" class="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ actionError }}</div>

        <!-- Bar Pencarian & Filter -->
        <div class="flex flex-col sm:flex-row gap-3 mb-5">
            <div class="relative flex-1">
                <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Cari nomor nota, SPK, atau nama pelanggan..."
                    class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-white border border-slate-200 text-xs text-[#18202C] placeholder-slate-400 focus:outline-none focus:border-[#1E293B]"
                />
            </div>
            <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0">
                <button
                    v-for="tab in tabs"
                    :key="tab.value"
                    type="button"
                    @click="activeTab = tab.value"
                    class="px-3.5 py-2.5 rounded-xl text-xs font-bold whitespace-nowrap transition cursor-pointer"
                    :class="activeTab === tab.value ? 'bg-[#1E293B] text-white' : 'bg-white border border-slate-200 text-slate-500 hover:text-[#18202C]'"
                >
                    {{ tab.label }}
                </button>
            </div>
        </div>

        <!-- State Loading / Kosong -->
        <div v-if="loading" class="bg-white border border-slate-200 rounded-2xl p-10 text-center text-xs text-slate-400">
            Memuat daftar pesanan...
        </div>

        <div v-else-if="errorMsg" class="bg-red-50 border border-red-200 rounded-2xl p-5 text-sm text-red-700">
            {{ errorMsg }}
        </div>

        <div v-else-if="!filteredPesanan.length" class="bg-white border border-slate-200 rounded-2xl p-10 text-center">
            <FileText class="w-8 h-8 text-slate-300 mx-auto mb-2" />
            <p class="text-sm font-bold text-[#18202C]">Belum ada pesanan</p>
            <p class="text-xs text-slate-400 mt-1 mb-4">
                Buat nota baru untuk menerbitkan SPK otomatis ke antrean bengkel.
            </p>
            <router-link
                to="/office/pesanan/buat"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#1E293B] text-white text-xs font-bold"
            >
                <Plus class="w-3.5 h-3.5" />
                <span>Buat Nota Pertama</span>
            </router-link>
        </div>

        <!-- Tabel Desktop & Kartu Mobile -->
        <div v-else class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3.5 px-5 font-bold">No. Nota / SPK</th>
                            <th class="py-3.5 px-4 font-bold">Pelanggan</th>
                            <th class="py-3.5 px-4 font-bold">Jenis</th>
                            <th class="py-3.5 px-4 font-bold text-center">Qty</th>
                            <th class="py-3.5 px-4 font-bold">Total</th>
                            <th class="py-3.5 px-4 font-bold">Bayar</th>
                            <th class="py-3.5 px-4 font-bold">Deadline</th>
                            <th class="py-3.5 px-5 font-bold">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="item in filteredPesanan"
                            :key="item.id"
                            class="hover:bg-slate-50/70 transition"
                        >
                            <td class="py-3.5 px-5 font-bold text-[#18202C]">
                                {{ item.kode_nota || `#SB-${item.id}` }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-[#18202C]">{{ item.pelanggan?.nama_pelanggan || '-' }}</div>
                                <div class="text-[11px] text-slate-400">{{ item.pelanggan?.no_whatsapp || '' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold uppercase text-slate-600">
                                    {{ isMaklun(item) ? 'Maklun' : 'Full Order' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold">{{ totalQty(item) }} pcs</td>
                            <td class="py-3.5 px-4 font-bold text-[#18202C]">{{ formatRupiah(item.total_tagihan) }}</td>
                            <td class="py-3.5 px-4">
                                <span
                                    class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                    :class="statusBayarClass(item.status_pembayaran)"
                                >
                                    {{ item.status_pembayaran || 'belum_lunas' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">{{ formatDate(item.deadline_selesai) }}</td>
                            <td class="py-3.5 px-5">
                                <div class="flex gap-2">
                                    <button v-if="Number(item.sisa_tagihan) > 0" class="text-blue-700" @click="openPayment(item)">Bayar</button>
                                    <button v-if="item.status_pesanan === 'siap_diambil'" class="text-emerald-700" @click="markCompleted(item)">Selesaikan</button>
                                    <a :href="`/p/${item.token_lacak}`" target="_blank" class="text-slate-500 underline">Lacak</a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Mobile -->
            <div class="md:hidden divide-y divide-slate-100">
                <div v-for="item in filteredPesanan" :key="item.id" class="p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-xs font-extrabold text-[#18202C]">{{ item.kode_nota || `#SB-${item.id}` }}</div>
                            <div class="text-sm font-bold text-[#18202C]">{{ item.pelanggan?.nama_pelanggan || '-' }}</div>
                        </div>
                        <span
                            class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                            :class="statusBayarClass(item.status_pembayaran)"
                        >
                            {{ item.status_pembayaran || 'belum_lunas' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>{{ isMaklun(item) ? 'Maklun' : 'Full Order' }} • {{ totalQty(item) }} pcs</span>
                        <span class="font-bold text-[#18202C]">{{ formatRupiah(item.total_tagihan) }}</span>
                    </div>
                    <div class="flex gap-3 text-xs">
                        <button v-if="Number(item.sisa_tagihan) > 0" class="font-bold text-blue-700" @click="openPayment(item)">Catat pembayaran</button>
                        <button v-if="item.status_pesanan === 'siap_diambil'" class="font-bold text-emerald-700" @click="markCompleted(item)">Tandai selesai/diambil</button>
                        <a :href="`/p/${item.token_lacak}`" target="_blank" class="text-slate-500 underline">Lacak</a>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="paymentOrder" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" @click.self="paymentOrder = null">
            <form class="w-full max-w-md space-y-4 rounded-2xl bg-white p-5" @submit.prevent="submitPayment">
                <h2 class="font-bold">Pembayaran {{ paymentOrder.kode_nota }}</h2>
                <p class="text-xs text-slate-500">Sisa tagihan {{ formatRupiah(paymentOrder.sisa_tagihan) }}</p>
                <label class="block text-xs font-semibold">Jenis pembayaran
                    <select v-model="paymentForm.jenis_bayar" class="field mt-1">
                        <option value="dp">DP</option><option value="cicilan">Cicilan</option><option value="pelunasan">Pelunasan</option>
                    </select>
                </label>
                <label class="block text-xs font-semibold">Nominal
                    <input v-model.number="paymentForm.nominal" required type="number" min="1" :max="paymentOrder.sisa_tagihan" class="field mt-1">
                </label>
                <label class="block text-xs font-semibold">Metode
                    <select v-model="paymentForm.metode_bayar" class="field mt-1">
                        <option value="tunai">Tunai</option><option value="transfer_bca">Transfer BCA</option>
                        <option value="transfer_bri">Transfer BRI</option><option value="qris">QRIS</option>
                    </select>
                </label>
                <div class="flex gap-2">
                    <button :disabled="submittingPayment" class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white">Simpan pembayaran</button>
                    <button type="button" class="rounded-xl border px-4 py-2 text-xs font-bold" @click="paymentOrder = null">Batal</button>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Plus, Search, FileText } from 'lucide-vue-next';
import api from '../../services/api';

const pesananList = ref([]);
const loading = ref(false);
const search = ref('');
const activeTab = ref('semua');
const errorMsg = ref('');
const actionMessage = ref('');
const actionError = ref('');
const paymentOrder = ref(null);
const submittingPayment = ref(false);
const paymentForm = ref({ jenis_bayar: 'pelunasan', metode_bayar: 'tunai', nominal: 0 });

const tabs = [
    { value: 'semua', label: 'Semua' },
    { value: 'dp', label: 'DP' },
    { value: 'lunas', label: 'Lunas' },
];

const formatRupiah = (num) => {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
};

const formatDate = (val) => {
    if (!val) return '-';
    return new Date(val).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

const statusBayarClass = (status) => {
    if (status === 'lunas') return 'bg-[#1E293B] text-white';
    if (status === 'dp') return 'bg-slate-200 text-[#18202C]';
    return 'bg-slate-100 text-slate-500';
};

const totalQty = (item) => (item.detail || []).reduce((total, detail) => total + Number(detail.qty || 0), 0);
const isMaklun = (item) => item.detail?.length
    ? item.detail.every((detail) => detail.katalog?.kategori?.butuh_kain_ukuran === false)
    : false;

const filteredPesanan = computed(() => {
    return pesananList.value.filter((item) => {
        if (activeTab.value !== 'semua' && item.status_pembayaran !== activeTab.value) return false;
        if (!search.value.trim()) return true;
        const q = search.value.toLowerCase();
        const no = String(item.kode_nota || '').toLowerCase();
        const nama = String(item.pelanggan?.nama_pelanggan || '').toLowerCase();
        return no.includes(q) || nama.includes(q);
    });
});

async function fetchPesanan() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const { data } = await api.get('/pesanan');
        pesananList.value = data?.data || [];
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Daftar pesanan gagal dimuat.';
    } finally {
        loading.value = false;
    }
}

function openPayment(order) {
    actionError.value = '';
    actionMessage.value = '';
    paymentOrder.value = order;
    paymentForm.value = { jenis_bayar: 'pelunasan', metode_bayar: 'tunai', nominal: Number(order.sisa_tagihan) };
}
async function submitPayment() {
    submittingPayment.value = true;
    actionError.value = '';
    try {
        await api.post(`/pesanan/${paymentOrder.value.id}/pembayaran`, paymentForm.value);
        paymentOrder.value = null;
        actionMessage.value = 'Pembayaran berhasil dicatat.';
        await fetchPesanan();
    } catch (error) {
        actionError.value = Object.values(error.response?.data?.errors || {}).flat().join(' ')
            || error.response?.data?.message || 'Pembayaran gagal dicatat.';
    } finally {
        submittingPayment.value = false;
    }
}
async function markCompleted(order) {
    actionError.value = '';
    actionMessage.value = '';
    try {
        await api.post(`/pesanan/${order.id}/selesai`);
        actionMessage.value = 'Pesanan ditandai selesai/diambil.';
        await fetchPesanan();
    } catch (error) {
        actionError.value = error.response?.data?.message || 'Pesanan belum dapat diselesaikan.';
    }
}

onMounted(fetchPesanan);
</script>

<style scoped>
.field { @apply w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:border-slate-700; }
</style>