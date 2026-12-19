<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">Katalog & Bahan</h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Daftar harga dasar kaos, jasa maklun, tarif tambahan, dan komponen estimasi HPP
            </p>
        </div>

        <div v-if="errorMsg" class="bg-red-50 border border-red-200 rounded-2xl p-4 text-sm text-red-700">
            {{ errorMsg }}
        </div>

        <div v-if="loading" class="bg-white border border-slate-200 rounded-2xl p-6 text-sm text-slate-500">
            Memuat katalog...
        </div>

        <!-- 1. Katalog Harga Dasar -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Katalog Harga Dasar</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3 px-5 font-bold">Item / Paket</th>
                            <th class="py-3 px-4 font-bold">Ukuran</th>
                            <th class="py-3 px-4 font-bold">Harga Jual</th>
                            <th class="py-3 px-4 font-bold">HPP Kain</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(row, i) in katalog" :key="i">
                            <td class="py-3 px-5 font-bold text-[#18202C]">{{ row.nama }}</td>
                            <td class="py-3 px-4 text-slate-500">{{ row.ukuran }}</td>
                            <td class="py-3 px-4 font-bold text-[#18202C]">{{ formatRupiah(row.harga) }}</td>
                            <td class="py-3 px-4 text-slate-600">{{ formatRupiah(row.hpp) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. Tarif Tambahan & Komponen HPP -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Aturan Tarif Tambahan</h2>
                <ul class="divide-y divide-slate-100 text-xs">
                    <li v-for="(item, i) in tarifTambahan" :key="i" class="py-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-[#18202C]">{{ item.nama }}</div>
                            <div class="text-[11px] text-slate-400">{{ item.ket }}</div>
                        </div>
                        <span class="font-extrabold text-[#18202C] shrink-0">{{ item.tarif }}</span>
                    </li>
                </ul>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Komponen Estimasi HPP</h2>
                <ul class="divide-y divide-slate-100 text-xs">
                    <li v-for="(item, i) in komponenHpp" :key="i" class="py-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-[#18202C]">{{ item.nama }}</div>
                            <div class="text-[11px] text-slate-400">{{ item.ket }}</div>
                        </div>
                        <span class="font-extrabold text-[#18202C] shrink-0">{{ item.nilai }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../../services/api';

const formatRupiah = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

const katalog = ref([]);
const tarifTambahan = ref([]);
const komponenHpp = ref([]);
const loading = ref(true);
const errorMsg = ref('');

onMounted(async () => {
    try {
        const { data } = await api.get('/katalog');
        const catalogData = data.data;
        katalog.value = catalogData.harga.map((item) => ({
            nama: item.nama_paket || [
                item.kategori?.nama_kategori,
                item.jenis_kain,
                item.model_lengan ? `Lengan ${item.model_lengan}` : null,
            ].filter(Boolean).join(' — '),
            ukuran: item.ukuran || 'Semua Ukuran',
            harga: item.harga_jual,
            hpp: item.hpp_kain,
        }));
        tarifTambahan.value = catalogData.tarif_tambahan.map((item) => ({
            nama: item.nama_aturan,
            ket: item.tipe_aturan === 'melebihi_batas'
                ? `Berlaku setelah batas gratis ${item.batas_gratis}.`
                : 'Pilihan opsional.',
            tarif: `+${formatRupiah(item.tarif_per_pcs)}/pcs`,
        }));
        komponenHpp.value = catalogData.komponen_hpp.map((item) => ({
            nama: item.nama_komponen,
            ket: `${item.satuan_hitung} • ${item.berlaku_maklun ? 'Berlaku Maklun' : 'Full Order'}`,
            nilai: item.satuan_hitung === 'persentase_omzet'
                ? `${Number(item.nilai_biaya)}%`
                : formatRupiah(item.nilai_biaya),
        }));
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Katalog gagal dimuat.';
    } finally {
        loading.value = false;
    }
});
</script>