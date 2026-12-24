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

        <div v-if="errorMsg" class="bg-red-50 border border-red-200 rounded-2xl p-4 text-sm text-red-700">
            {{ errorMsg }}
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
                        v-model="form.tanggal_transaksi"
                        type="date"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                    />
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#18202C] mb-1.5">Jenis</label>
                    <div class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600">
                        Kas Keluar
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#18202C] mb-1.5">Kategori</label>
                    <input v-model.trim="form.kategori" required placeholder="Nama kategori biaya"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <label class="text-xs font-bold">Metode pembayaran
                        <select v-model="form.metode_pembayaran" class="mt-1 w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3 py-2.5 text-xs">
                            <option value="tunai">Tunai</option><option value="transfer_bca">Transfer BCA</option>
                            <option value="transfer_bri">Transfer BRI</option><option value="qris">QRIS</option>
                        </select>
                    </label>
                    <label class="text-xs font-bold">Kelompok biaya
                        <select v-model="form.kelompok_biaya" class="mt-1 w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3 py-2.5 text-xs">
                            <option value="produksi">Produksi</option><option value="opex">Opex</option>
                        </select>
                    </label>
                    <label class="text-xs font-bold">Alokasi ke pesanan (opsional)
                        <select v-model="form.pesanan_ids" multiple class="mt-1 w-full rounded-xl border border-slate-200 bg-[#F8FAFC] px-3 py-2 text-xs">
                            <option v-for="order in orders" :key="order.id" :value="order.id">{{ order.kode_nota }} · {{ order.pelanggan?.nama_pelanggan }}</option>
                        </select>
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#18202C] mb-1.5">Nominal (Rp)</label>
                    <input
                        v-model.number="form.nominal"
                        type="number"
                        min="100"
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

        <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white">
            <div class="border-b border-amber-100 px-5 py-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-amber-700">Klaim Belanja Menunggu Verifikasi</h2>
            </div>
            <div v-if="!claims.length" class="p-5 text-xs text-slate-500">Tidak ada klaim pending.</div>
            <div v-for="claim in claims" :key="claim.id" class="space-y-2 border-b p-4 last:border-0">
                <div class="flex flex-wrap justify-between gap-2 text-xs">
                    <span><b>{{ claim.pencatat?.name || 'Staf' }}</b> · {{ claim.keterangan }} · {{ formatDate(claim.tanggal_transaksi) }}</span>
                    <b>{{ formatRupiah(claim.nominal) }}</b>
                </div>
                <a v-if="claim.bukti_nota" :href="receiptHref(claim.bukti_nota)" target="_blank" rel="noreferrer" class="text-xs font-semibold text-blue-700 underline">Lihat bukti belanja</a>
                <div class="flex flex-wrap items-end gap-2">
                    <label class="text-[11px]">Kategori<input v-model="claim.kategori_kas" class="mt-1 rounded border px-2 py-1"></label>
                    <label class="text-[11px]">Metode
                        <select v-model="claim.metode_pembayaran" class="mt-1 rounded border px-2 py-1">
                            <option value="tunai">Tunai</option><option value="transfer_bca">Transfer BCA</option>
                            <option value="transfer_bri">Transfer BRI</option><option value="qris">QRIS</option>
                        </select>
                    </label>
                    <label class="text-[11px]">Kelompok
                        <select v-model="claim.kelompok_biaya" class="mt-1 rounded border px-2 py-1">
                            <option value="produksi">Produksi</option><option value="opex">Opex</option>
                        </select>
                    </label>
                    <button type="button" @click="verifyClaim(claim, 'approved')" class="rounded bg-slate-800 px-3 py-1.5 text-xs font-bold text-white">Setujui</button>
                    <button type="button" @click="verifyClaim(claim, 'rejected')" class="rounded border px-3 py-1.5 text-xs font-bold text-red-700">Tolak</button>
                </div>
            </div>
        </section>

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
                            <td class="py-3 px-5 text-slate-500">{{ formatDate(item.tanggal_transaksi) }}</td>
                            <td class="py-3 px-4">
                                <span
                                    class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                    :class="item.jenis_kas === 'masuk' ? 'bg-[#1E293B] text-white' : 'bg-slate-100 text-slate-600'"
                                >
                                    {{ item.jenis_kas }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-semibold text-[#18202C]">{{ item.kategori_kas || '-' }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ item.keterangan || '-' }}</td>
                            <td class="py-3 px-5 font-bold text-right text-[#18202C]">
                                {{ item.jenis_kas === 'masuk' ? '+' : '-' }}{{ formatRupiah(item.nominal) }}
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
const claims = ref([]);
const orders = ref([]);
const loading = ref(false);
const submitting = ref(false);
const showForm = ref(false);
const errorMsg = ref('');

const form = ref({
    tanggal_transaksi: new Date().toISOString().slice(0, 10),
    kategori: '',
    nominal: '',
    keterangan: '',
    metode_pembayaran: 'tunai',
    kelompok_biaya: 'produksi',
    pesanan_ids: [],
});

const formatRupiah = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');
const formatDate = (val) => {
    if (!val) return '-';
    return new Date(val).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};
const receiptHref = (path) => /^https?:\/\//i.test(path) ? path : `/storage/${String(path).replace(/^\/+/, '')}`;

const totalMasuk = computed(() =>
    transaksiList.value.filter((t) => t.jenis_kas === 'masuk').reduce((s, t) => s + Number(t.nominal || 0), 0)
);
const totalKeluar = computed(() =>
    transaksiList.value.filter((t) => t.jenis_kas === 'keluar').reduce((s, t) => s + Number(t.nominal || 0), 0)
);
const saldoBersih = computed(() => totalMasuk.value - totalKeluar.value);

async function fetchKas() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const [{ data }, { data: claimsData }, { data: ordersData }] = await Promise.all([
            api.get('/laporan/keuangan'), api.get('/klaim-belanja'), api.get('/pesanan'),
        ]);
        transaksiList.value = data.riwayat_kas || [];
        claims.value = (claimsData.data || []).map((claim) => ({
            ...claim, kategori_kas: claim.kategori_kas || '', metode_pembayaran: claim.metode_pembayaran || 'tunai',
            kelompok_biaya: 'produksi',
        }));
        orders.value = ordersData.data || [];
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Data buku kas gagal dimuat.';
    } finally {
        loading.value = false;
    }
}

async function simpanTransaksi() {
    submitting.value = true;
    try {
        await api.post('/laporan/pengeluaran', {
            kategori: form.value.kategori,
            nominal: form.value.nominal,
            tanggal_transaksi: form.value.tanggal_transaksi,
            keterangan: form.value.keterangan,
            metode_pembayaran: form.value.metode_pembayaran,
            kelompok_biaya: form.value.kelompok_biaya,
            pesanan_ids: form.value.pesanan_ids,
        });
        showForm.value = false;
        form.value.nominal = '';
        form.value.keterangan = '';
        await fetchKas();
    } catch (err) {
        errorMsg.value = err?.response?.data?.message || 'Gagal menyimpan transaksi kas.';
    } finally {
        submitting.value = false;
    }
}

async function verifyClaim(claim, status_verifikasi) {
    errorMsg.value = '';
    try {
        await api.post(`/klaim-belanja/${claim.id}/verifikasi`, {
            status_verifikasi,
            kategori_kas: claim.kategori_kas,
            metode_pembayaran: claim.metode_pembayaran,
            kelompok_biaya: claim.kelompok_biaya,
        });
        await fetchKas();
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Klaim gagal diverifikasi.';
    }
}

onMounted(fetchKas);
</script>