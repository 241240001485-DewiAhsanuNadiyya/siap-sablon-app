<template>
    <div class="space-y-6">
        <!-- Header & Cetak -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 print:hidden">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">Laporan Laba Rugi</h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Ringkasan performa finansial December Screen Printing
                </p>
            </div>
            <button
                type="button"
                @click="fetchAnnual"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-[#18202C] text-xs font-bold"
            >
                Muat Laporan Tahunan
            </button>
            <input v-model.number="tahun" type="number" min="2000" max="2100" class="rounded-xl border border-slate-200 px-3 text-sm" aria-label="Tahun laporan">
            <button v-if="annualReport" type="button" @click="exportAnnualCsv" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold">
                Ekspor Excel (CSV)
            </button>
            <button
                type="button"
                @click="cetakLaporan"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#1E293B] hover:bg-[#0F172A] text-white text-xs font-bold transition cursor-pointer shrink-0"
            >
                <Printer class="w-4 h-4" />
                <span>Cetak Laporan</span>
            </button>
        </div>

        <section v-if="annualReport" class="space-y-4">
            <h2 class="text-lg font-extrabold">Laporan Tahunan {{ annualReport.tahun }}</h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">Qty bayar / bonus / produksi
                    <div class="mt-1 font-bold">{{ annualReport.ringkasan.qty_bayar }} / {{ annualReport.ringkasan.qty_free }} / {{ annualReport.ringkasan.qty_produksi }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">On-time delivery
                    <div class="mt-1 font-bold">{{ annualReport.ringkasan.on_time_delivery_persen }}%</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">Pertumbuhan YoY
                    <div class="mt-1 font-bold">{{ annualReport.ringkasan.pertumbuhan_yoy_persen ?? 'N/A' }}{{ annualReport.ringkasan.pertumbuhan_yoy_persen === null ? '' : '%' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">Deadline dalam 2 hari
                    <div class="mt-1 font-bold">{{ annualReport.ringkasan.pesanan_deadline_h2 }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">Kepatuhan baca SPK terbaru
                    <div class="mt-1 font-bold">{{ annualReport.ringkasan.spk_baca_kepatuhan_persen }}% · {{ annualReport.ringkasan.spk_dengan_revisi_belum_dibaca }} SPK belum lengkap</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">Subsidi promo
                    <div class="mt-1 font-bold">{{ formatRupiah(annualReport.ringkasan.subsidi_promo) }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">Peak / low season
                    <div class="mt-1 font-bold">{{ annualReport.ringkasan.peak_season?.bulan || '-' }} / {{ annualReport.ringkasan.low_season?.bulan || '-' }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">Saldo tunai / transfer
                    <div class="mt-1 font-bold">{{ formatRupiah(annualReport.ringkasan.saldo_tunai) }} / {{ formatRupiah(annualReport.ringkasan.saldo_transfer) }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">HPP estimasi / selisih
                    <div class="mt-1 font-bold">{{ formatRupiah(annualReport.ringkasan.hpp_estimasi) }} / {{ formatRupiah(annualReport.ringkasan.selisih_hpp) }}</div>
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div v-for="(segment, key) in annualReport.segmen" :key="key" class="rounded-2xl border border-slate-200 bg-white p-4 text-xs">
                    <b>{{ key === 'maklun' ? 'Maklun' : 'Full Order' }}</b>
                    <div class="mt-2">Qty bayar / bonus / produksi: {{ segment.qty_bayar }} / {{ segment.qty_free }} / {{ segment.qty_produksi }}</div>
                    <div>Omzet {{ formatRupiah(segment.omzet_bersih) }} · laba {{ formatRupiah(segment.laba_bersih) }} · margin {{ segment.margin_bersih_persen }}%</div>
                </div>
            </div>
            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500"><tr>
                        <th class="p-3">Bulan</th><th class="p-3">Nota</th><th class="p-3">Qty bayar/bonus/produksi</th>
                        <th class="p-3">Omzet kotor</th><th class="p-3">Diskon</th><th class="p-3">Subsidi promo</th><th class="p-3">Omzet bersih</th>
                        <th class="p-3">Kas masuk</th><th class="p-3">Kas keluar</th><th class="p-3">HPP</th>
                        <th class="p-3">OPEX</th><th class="p-3">HPP estimasi/selisih</th><th class="p-3">Saldo awal/akhir</th><th class="p-3">Laba bersih</th><th class="p-3">Margin</th>
                    </tr></thead>
                    <tbody class="divide-y">
                        <tr v-for="month in annualReport.bulanan" :key="month.bulan">
                            <td class="p-3">{{ month.bulan }}</td><td class="p-3">{{ month.jumlah_nota }}</td>
                            <td class="p-3">{{ month.qty_bayar }}/{{ month.qty_free }}/{{ month.qty_produksi }}</td>
                            <td class="p-3">{{ formatRupiah(month.omzet_kotor) }}</td>
                            <td class="p-3">{{ formatRupiah(month.total_diskon) }}</td>
                            <td class="p-3">{{ formatRupiah(month.subsidi_promo) }}</td>
                            <td class="p-3">{{ formatRupiah(month.omzet_bersih) }}</td>
                            <td class="p-3">{{ formatRupiah(month.kas_masuk) }}</td>
                            <td class="p-3">{{ formatRupiah(month.kas_keluar) }}</td>
                            <td class="p-3">{{ formatRupiah(month.hpp_produksi_realisasi) }}</td>
                            <td class="p-3">{{ formatRupiah(month.opex_realisasi) }}</td>
                            <td class="p-3">{{ formatRupiah(month.hpp_estimasi) }} / {{ formatRupiah(month.selisih_hpp) }}</td>
                            <td class="p-3">{{ formatRupiah(month.saldo_awal) }} / {{ formatRupiah(month.saldo_akhir) }}</td>
                            <td class="p-3 font-bold">{{ formatRupiah(month.laba_bersih) }}</td>
                            <td class="p-3">{{ month.margin_bersih_persen }}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <details class="rounded-2xl border border-slate-200 bg-white p-4">
                <summary class="cursor-pointer text-sm font-bold">Perbandingan HPP per pesanan ({{ annualReport.hpp_per_pesanan.length }})</summary>
                <div class="mt-3 max-h-80 overflow-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50"><tr><th class="p-2">Nota</th><th class="p-2">Pelanggan</th><th class="p-2">Estimasi</th><th class="p-2">Realisasi</th><th class="p-2">Selisih</th><th class="p-2">%</th></tr></thead>
                        <tbody class="divide-y">
                            <tr v-for="order in annualReport.hpp_per_pesanan" :key="order.kode_nota">
                                <td class="p-2">{{ order.kode_nota }}</td><td class="p-2">{{ order.pelanggan }}</td>
                                <td class="p-2">{{ formatRupiah(order.estimasi) }}</td><td class="p-2">{{ formatRupiah(order.realisasi) }}</td>
                                <td class="p-2">{{ formatRupiah(order.selisih) }}</td><td class="p-2">{{ order.selisih_persen ?? 'N/A' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </details>
            <div v-if="annualReport.piutang?.length" class="space-y-2 rounded-2xl border border-slate-200 bg-white p-4">
                <h3 class="font-bold">Piutang / sisa tagihan</h3>
                <div v-for="debt in annualReport.piutang" :key="debt.id" class="flex justify-between border-t py-2 text-xs">
                    <span>{{ debt.kode_nota }} · {{ debt.pelanggan?.nama_pelanggan }} · deadline {{ debt.deadline_selesai }}</span>
                    <b>{{ formatRupiah(debt.sisa_tagihan) }}</b>
                </div>
            </div>
            <div v-if="annualReport.klaim_pending?.length" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs">
                {{ annualReport.klaim_pending.length }} klaim belanja menunggu verifikasi di Buku Kas.
            </div>
        </section>

        <div v-if="errorMsg" class="bg-red-50 border border-red-200 rounded-2xl p-4 text-sm text-red-700 print:hidden">
            {{ errorMsg }}
        </div>

        <!-- Kartu Utama Laba Rugi -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pendapatan</div>
                <div class="text-xl font-extrabold text-[#18202C] mt-1">{{ formatRupiah(laporan.omzet) }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total HPP</div>
                <div class="text-xl font-extrabold text-[#18202C] mt-1">{{ formatRupiah(laporan.hpp) }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Biaya Operasional</div>
                <div class="text-xl font-extrabold text-[#18202C] mt-1">{{ formatRupiah(laporan.opex) }}</div>
            </div>
            <div class="bg-[#1E293B] text-white rounded-2xl p-5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-300">Laba Bersih</div>
                <div class="text-xl font-extrabold mt-1">{{ formatRupiah(labaBersih) }}</div>
                <div class="text-[11px] text-slate-300 mt-1">Margin: {{ marginPersen }}%</div>
            </div>
        </div>

        <!-- Rincian Perhitungan -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Rincian Laba Rugi</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <div class="px-5 py-3.5 flex justify-between items-center">
                    <span class="font-semibold text-[#18202C]">Pendapatan Penjualan (Full Order & Maklun)</span>
                    <span class="font-bold text-[#18202C]">{{ formatRupiah(laporan.omzet) }}</span>
                </div>
                <div class="px-5 py-3.5 flex justify-between items-center">
                    <span class="text-slate-600">Harga Pokok Produksi (Kain, Tinta, Jahit, Film)</span>
                    <span class="font-semibold text-slate-700">-{{ formatRupiah(laporan.hpp) }}</span>
                </div>
                <div class="px-5 py-3.5 flex justify-between items-center bg-slate-50">
                    <span class="font-bold text-[#18202C]">Laba Kotor</span>
                    <span class="font-extrabold text-[#18202C]">{{ formatRupiah(laporan.omzet - laporan.hpp) }}</span>
                </div>
                <div class="px-5 py-3.5 flex justify-between items-center">
                    <span class="text-slate-600">Biaya Operasional Workshop (Listrik & Opex)</span>
                    <span class="font-semibold text-slate-700">-{{ formatRupiah(laporan.opex) }}</span>
                </div>
                <div class="px-5 py-4 flex justify-between items-center bg-[#1E293B] text-white">
                    <span class="font-bold">Laba Bersih Periode Ini</span>
                    <span class="text-base font-extrabold">{{ formatRupiah(labaBersih) }}</span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Printer } from 'lucide-vue-next';
import api from '../../services/api';

const laporan = ref({
    omzet: 0,
    hpp: 0,
    opex: 0,
});
const errorMsg = ref('');
const tahun = ref(new Date().getFullYear());
const annualReport = ref(null);

const formatRupiah = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

const labaBersih = computed(() => laporan.value.omzet - laporan.value.hpp - laporan.value.opex);
const marginPersen = computed(() => {
    if (!laporan.value.omzet) return 0;
    return Math.round((labaBersih.value / laporan.value.omzet) * 100);
});

async function fetchLaporan() {
    try {
        const { data } = await api.get('/laporan/keuangan');
        const res = data.ringkasan || {};
        laporan.value = {
            omzet: Number(res.total_omzet_pesanan || 0),
            hpp: Number(res.total_hpp_aktual || 0),
            opex: Number(res.total_opex_aktual || 0),
        };
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Laporan gagal dimuat.';
    }
}

async function fetchAnnual() {
    errorMsg.value = '';
    try {
        const { data } = await api.get('/laporan/tahunan', { params: { tahun: tahun.value } });
        annualReport.value = data;
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Laporan tahunan gagal dimuat.';
    }
}

function cetakLaporan() {
    window.print();
}

function exportAnnualCsv() {
    const header = ['Bulan', 'Jumlah Nota', 'Qty Bayar', 'Qty Bonus', 'Qty Produksi', 'Omzet Kotor', 'Diskon', 'Subsidi Promo', 'Omzet Bersih', 'Kas Masuk', 'Kas Keluar', 'HPP Produksi', 'OPEX', 'HPP Estimasi', 'Selisih HPP', 'Saldo Awal', 'Saldo Akhir', 'Laba Bersih', 'Margin %'];
    const rows = annualReport.value.bulanan.map((month) => [
        month.bulan, month.jumlah_nota, month.qty_bayar, month.qty_free, month.qty_produksi,
        month.omzet_kotor, month.total_diskon, month.subsidi_promo, month.omzet_bersih, month.kas_masuk, month.kas_keluar,
        month.hpp_produksi_realisasi, month.opex_realisasi, month.hpp_estimasi, month.selisih_hpp, month.saldo_awal, month.saldo_akhir,
        month.laba_bersih, month.margin_bersih_persen,
    ]);
    const orderRows = annualReport.value.hpp_per_pesanan.map((order) => [
        order.kode_nota, order.pelanggan, order.estimasi, order.realisasi, order.selisih, order.selisih_persen,
    ]);
    const csv = [
        header, ...rows, [], ['Perbandingan HPP per pesanan'],
        ['Nota', 'Pelanggan', 'Estimasi', 'Realisasi', 'Selisih', 'Selisih %'], ...orderRows,
    ].map((row) => row.map((cell) => `"${String(cell ?? '').replaceAll('"', '""')}"`).join(';')).join('\r\n');
    const url = URL.createObjectURL(new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = `laporan-siap-sablon-${annualReport.value.tahun}.csv`;
    link.click();
    URL.revokeObjectURL(url);
}

onMounted(() => {
    fetchLaporan();
    fetchAnnual();
});
</script>