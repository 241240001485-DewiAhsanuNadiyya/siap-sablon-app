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
                @click="cetakLaporan"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#1E293B] hover:bg-[#0F172A] text-white text-xs font-bold transition cursor-pointer shrink-0"
            >
                <Printer class="w-4 h-4" />
                <span>Cetak Laporan</span>
            </button>
        </div>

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

function cetakLaporan() {
    window.print();
}

onMounted(fetchLaporan);
</script>