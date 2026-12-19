<template>
    <div>
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">Pelanggan & Poin</h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Data pelanggan tetap dan saldo poin loyalitas December Screen Printing
                </p>
            </div>
            <div class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-600">
                1 Poin / Rp 100.000 • Min. 12 pcs • Tukar Rp 2.500/poin
            </div>
        </div>

        <!-- Pencarian -->
        <div class="relative mb-5 max-w-md">
            <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input
                v-model="search"
                type="text"
                placeholder="Cari nama pelanggan atau nomor WhatsApp..."
                class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-white border border-slate-200 text-xs text-[#18202C] placeholder-slate-400 focus:outline-none focus:border-[#1E293B]"
            />
        </div>

        <!-- State Loading / Kosong -->
        <div v-if="loading" class="bg-white border border-slate-200 rounded-2xl p-10 text-center text-xs text-slate-400">
            Memuat data pelanggan...
        </div>

        <div v-else-if="errorMsg" class="bg-red-50 border border-red-200 rounded-2xl p-5 text-sm text-red-700">
            {{ errorMsg }}
        </div>

        <div v-else-if="!filteredPelanggan.length" class="bg-white border border-slate-200 rounded-2xl p-10 text-center">
            <Users class="w-8 h-8 text-slate-300 mx-auto mb-2" />
            <p class="text-sm font-bold text-[#18202C]">Belum ada data pelanggan</p>
            <p class="text-xs text-slate-400 mt-1">
                Data pelanggan akan otomatis tercatat saat kamu membuat Nota & SPK baru.
            </p>
        </div>

        <!-- Tabel Desktop & Kartu Mobile -->
        <div v-else class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3.5 px-5 font-bold">Nama Pelanggan</th>
                            <th class="py-3.5 px-4 font-bold">No. WhatsApp</th>
                            <th class="py-3.5 px-4 font-bold text-center">Saldo Poin</th>
                            <th class="py-3.5 px-4 font-bold">Nilai Tukar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="item in filteredPelanggan"
                            :key="item.id"
                            class="hover:bg-slate-50/70 transition"
                        >
                            <td class="py-3.5 px-5 font-bold text-[#18202C]">{{ item.nama_pelanggan }}</td>
                            <td class="py-3.5 px-4 text-slate-600">{{ item.no_whatsapp || '-' }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-lg bg-[#1E293B] text-white text-[11px] font-bold">
                                    {{ item.saldo_poin || 0 }} Poin
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-[#18202C]">
                                {{ formatRupiah((item.saldo_poin || 0) * 2500) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-slate-100">
                <div v-for="item in filteredPelanggan" :key="item.id" class="p-4 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-bold text-[#18202C]">{{ item.nama_pelanggan }}</div>
                        <div class="text-xs text-slate-400">{{ item.no_whatsapp || '-' }}</div>
                    </div>
                    <div class="text-right">
                        <span class="px-2.5 py-1 rounded-lg bg-[#1E293B] text-white text-[11px] font-bold">
                            {{ item.saldo_poin || 0 }} Poin
                        </span>
                        <div class="text-[11px] text-slate-500 mt-1">
                            {{ formatRupiah((item.saldo_poin || 0) * 2500) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Search, Users } from 'lucide-vue-next';
import api from '../../services/api';

const pelangganList = ref([]);
const loading = ref(false);
const search = ref('');
const errorMsg = ref('');

const formatRupiah = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

const filteredPelanggan = computed(() => {
    if (!search.value.trim()) return pelangganList.value;
    const q = search.value.toLowerCase();
    return pelangganList.value.filter((p) => {
        const nama = String(p.nama_pelanggan || '').toLowerCase();
        const hp = String(p.no_whatsapp || '').toLowerCase();
        return nama.includes(q) || hp.includes(q);
    });
});

async function fetchPelanggan() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const { data } = await api.get('/pelanggan');
        pelangganList.value = data?.data || [];
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Data pelanggan gagal dimuat.';
    } finally {
        loading.value = false;
    }
}

onMounted(fetchPelanggan);
</script>