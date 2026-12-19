<template>
    <div class="space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">Kas & Realisasi HPP</h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Catat pemasukan DP/pelunasan serta pengeluaran bahan baku & operasional workshop
                </p>
            </div>
            <button
                type="button"
                @click="showForm = !showForm"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#1E293B] hover:bg-[#0F172A] text-white text-xs font-bold transition cursor-pointer shrink-0"
            >
                <Plus class="w-4 h-4" />
                <span>{{ showForm ? 'Tutup Form' : 'Catat Transaksi' }}</span>
            </button>
        </div>

        <!-- Ringkasan Kartu Kas -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kas Masuk</div>
                <div class="text-xl font-extrabold text-[#18202C] mt-1">{{ formatRupiah(totalMasuk) }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kas Keluar (HPP & Opex)</div>
                <div class="text-xl font-extrabold text-[#18202C] mt-1">{{ formatRupiah(totalKeluar) }}</div>
            </div>
            <div class="bg-[#1E293B] text-white rounded-2xl p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-300">Saldo Kas Bersih</div>
                <div class="text-xl font-extrabold mt-1">{{ formatRupiah(saldoBersih) }}</div>
            </div>
        </div>

        <!-- Form Catat Transaksi Cepat -->
        <form
            v-if="showForm"
            @submit.prevent="simpanTransaksi"
            class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4"
        >
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Tambah Transaksi Kas</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-[#18202C] mb-1.5">Tanggal</label>
                    <input
                        v-model="form.tanggal"
                        type="date"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                    />
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#18202C] mb-1.5">Jenis</label>
                    <select
                        v-model="form.jenis"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                    >
                        <option value="masuk">Kas Masuk</option>
                        <option value="keluar">Kas Keluar / HPP</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#18202C] mb-1.5">Kategori</label>
                    <select
                        v-model="form.kategori"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                    >
                        <option v-if="form.jenis === 'masuk'" value="Pembayaran Pesanan">Pembayaran Pesanan</option>
                        <option v-if="form.jenis === 'masuk'" value="Lain-lain">Lain-lain</option>
                        <option v-if="form.jenis === 'keluar'" value="Bahan Kain">Bahan Kain</option>
                        <option v-if="form.jenis === 'keluar'" value="Tinta & Obat Afdruk">Tinta & Obat Afdruk</option>
                        <option v-if="form.jenis === 'keluar'" value="Upah Jahit & Obras">Upah Jahit & Obras</option>
                        <option v-if="form.jenis === 'keluar'" value="Operasional Workshop">Operasional Workshop</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#18202C] mb-1.5">Nominal (Rp)</label>
                    <input
                        v-model.number="form.nominal"
                        type="number"
                        min="1"
                        required
                        placeholder="Contoh: 150000"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                    />
                </div>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                <div class="flex-1">
                    <label class="block text-xs font-bold text-[#18202C] mb-1.5">Keterangan</label>
                    <input
                        v-model="form.keterangan"
                        type="text"
                        required
                        placeholder="Contoh: Beli tinta plastisol hitam 1kg"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                    />
                </div>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="px-5 py-2.5 rounded-xl bg-[#1E293B] hover:bg-[#0F172A] text-white text-xs font-bold transition cursor-pointer disabled:opacity-60"
                >
                    {{ submitting ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </div>
        </form>

        <!-- Tabel Riwayat Kas -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Riwayat Arus Kas</h2>
                <button
                    type="button"
                    @click="fetchKas"
                    class="text-xs font-bold text-slate-500 hover:text-[#18202C] flex items-center gap-1 cursor-pointer"
                >
                    <RefreshCw class="w-3.5 h-3.5" :class="loading ? 'animate-spin' : ''" />
                    <span>Muat Ulang</span>
                </button>
            </div>

            <div v-if="loading && !transaksiList.length" class="p-10 text-center text-xs text-slate-400">
                Memuat data buku kas...
            </div>

            <div v-else-if="!transaksiList.length" class="p-10 text-center">
                <Wallet class="w-8 h-8 text-slate-300 mx-auto mb-2" />
                <p class="text-sm font-bold text-[#18202C]">Belum ada catatan kas</p>
                <p class="text-xs text-slate-400 mt-1">Klik tombol Catat Transaksi untuk menambahkan arus kas pertama.</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3 px-5 font-bold">Tanggal</th>
                            <th class="py-3 px-4 font-bold">Jenis</th>
                            <th class="py-3 px-4 font-bold">Kategori</th>
                            <th class="py-3 px-4 font-bold">Keterangan</th>
                            <th class="py-3 px-5 font-bold text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in transaksiList" :key="item.id" class="hover:bg-slate-50/70 transition">
                            <td class="py-3 px-5 text-slate-500">{{ formatDate(item.tanggal) }}</td>
                            <td class="py-3 px-4">
                                <span
                                    class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                    :class="item.jenis === 'masuk' ? 'bg-[#1E293B] text-white' : 'bg-slate-100 text-slate-600'"
                                >
                                    {{ item.jenis }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-semibold text-[#18202C]">{{ item.kategori || '-' }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ item.keterangan || '-' }}</td>
                            <td class="py-3 px-5 font-bold text-right text-[#18202C]">
                                {{ item.jenis === 'masuk' ? '+' : '-' }}{{ formatRupiah(item.nominal) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Plus, RefreshCw, Wallet } from 'lucide-vue-next';
import api from '../../services/api';

const transaksiList = ref([]);
const loading = ref(false);
const submitting = ref(false);
const showForm = ref(false);

const form = ref({
    tanggal: new Date().toISOString().slice(0, 10),
    jenis: 'keluar',
    kategori: 'Tinta & Obat Afdruk',
    nominal: '',
    keterangan: '',
});

const formatRupiah = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');
const formatDate = (val) => {
    if (!val) return '-';
    return new Date(val).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const totalMasuk = computed(() =>
    transaksiList.value.filter((t) => t.jenis === 'masuk').reduce((s, t) => s + Number(t.nominal || 0), 0)
);
const totalKeluar = computed(() =>
    transaksiList.value.filter((t) => t.jenis === 'keluar').reduce((s, t) => s + Number(t.nominal || 0), 0)
);
const saldoBersih = computed(() => totalMasuk.value - totalKeluar.value);

async function fetchKas() {
    loading.value = true;
    try {
        const { data } = await api.get('/keuangan/kas');
        transaksiList.value = data?.data || data || [];
    } catch (_) {
        transaksiList.value = [];
    } finally {
        loading.value = false;
    }
}

async function simpanTransaksi() {
    submitting.value = true;
    try {
        await api.post('/keuangan/kas', form.value);
        showForm.value = false;
        form.value.nominal = '';
        form.value.keterangan = '';
        await fetchKas();
    } catch (err) {
        alert(err?.response?.data?.message || 'Gagal menyimpan transaksi kas. Periksa endpoint /api/keuangan/kas.');
    } finally {
        submitting.value = false;
    }
}

onMounted(fetchKas);
</script>