<template>
    <div>
        <!-- Header & Pencarian -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">Antrean SPK</h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Kelola progres 5 tahapan produksi workshop December Screen Printing
                </p>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative flex-1 sm:w-64">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari No. SPK atau nama..."
                        class="w-full pl-9 pr-3 py-2.5 rounded-xl bg-white border border-slate-200 text-xs text-[#18202C] placeholder-slate-400 focus:outline-none focus:border-[#1E293B]"
                    />
                </div>
                <button
                    type="button"
                    @click="fetchSpk"
                    class="p-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-[#18202C] transition cursor-pointer"
                    title="Muat Ulang"
                >
                    <RefreshCw class="w-4 h-4" :class="loading ? 'animate-spin' : ''" />
                </button>
            </div>
        </div>

        <!-- Filter Tab -->
        <div class="flex items-center gap-2 mb-5 overflow-x-auto pb-1">
            <button
                v-for="tab in tabs"
                :key="tab.value"
                type="button"
                @click="activeTab = tab.value"
                class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition cursor-pointer"
                :class="activeTab === tab.value ? 'bg-[#1E293B] text-white' : 'bg-white border border-slate-200 text-slate-500 hover:text-[#18202C]'"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- State Loading / Error -->
        <div v-if="loading && !spkList.length" class="bg-white border border-slate-200 rounded-2xl p-10 text-center text-xs text-slate-400">
            Memuat antrean SPK...
        </div>

        <div v-else-if="errorMsg" class="bg-red-50 border border-red-200 rounded-2xl p-5 text-sm text-red-700">
            {{ errorMsg }}
        </div>

        <div v-else-if="!filteredSpk.length" class="bg-white border border-slate-200 rounded-2xl p-10 text-center">
            <ClipboardList class="w-8 h-8 text-slate-300 mx-auto mb-2" />
            <p class="text-sm font-bold text-[#18202C]">Tidak ada SPK ditemukan</p>
            <p class="text-xs text-slate-400 mt-1">
                Pesanan baru yang sudah dibuat di panel kantor akan otomatis muncul di sini.
            </p>
        </div>

        <!-- Daftar Kartu SPK -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="spk in filteredSpk"
                :key="spk.id"
                class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between gap-4"
            >
                <div>
                    <!-- Header Kartu -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-extrabold text-[#18202C]">
                                    {{ spk.nomor_spk || spk.pesanan?.kode_nota || `#SPK-${spk.id}` }}
                                </span>
                                <span
                                    v-if="isMaklun(spk)"
                                    class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600 uppercase"
                                >
                                    Maklun
                                </span>
                            </div>
                            <h2 class="text-base font-bold text-[#18202C] mt-0.5">
                                {{ spk.pesanan?.pelanggan?.nama || spk.nama_pelanggan || 'Pelanggan' }}
                            </h2>
                        </div>
                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-slate-100 text-[#18202C] uppercase shrink-0">
                            {{ spk.status_spk || spk.status || 'Proses' }}
                        </span>
                    </div>

                    <!-- Ringkasan Order & Deadline -->
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 mb-4">
                        <span class="flex items-center gap-1">
                            <Shirt class="w-3.5 h-3.5" />
                            <span>{{ spk.total_qty || spk.pesanan?.total_qty || 0 }} pcs</span>
                        </span>
                        <span class="flex items-center gap-1">
                            <Calendar class="w-3.5 h-3.5" />
                            <span>Deadline: {{ formatDate(spk.deadline || spk.pesanan?.deadline_selesai) }}</span>
                        </span>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between text-[11px] font-bold mb-1.5">
                            <span class="text-slate-500">Progres Produksi</span>
                            <span class="text-[#18202C]">{{ spk.progres_persen ?? calcProgress(spk) }}%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div
                                class="h-full bg-[#1E293B] rounded-full transition-all duration-300"
                                :style="{ width: `${spk.progres_persen ?? calcProgress(spk)}%` }"
                            ></div>
                        </div>
                    </div>

                    <!-- Daftar Tahapan -->
                    <ul v-if="spk.tahapans?.length" class="space-y-2 border-t border-slate-100 pt-3">
                        <li
                            v-for="tahap in spk.tahapans"
                            :key="tahap.id"
                            class="flex items-center justify-between gap-2 text-xs"
                        >
                            <div class="flex items-center gap-2 min-w-0">
                                <CheckCircle2
                                    v-if="tahap.status === 'selesai'"
                                    class="w-4 h-4 text-[#1E293B] shrink-0"
                                />
                                <Circle
                                    v-else
                                    class="w-4 h-4 text-slate-300 shrink-0"
                                />
                                <span
                                    class="truncate"
                                    :class="tahap.status === 'selesai' ? 'line-through text-slate-400' : 'font-semibold text-[#18202C]'"
                                >
                                    {{ tahap.nama_tahapan || tahap.master_tahapan?.nama_tahapan }}
                                </span>
                            </div>
                            <button
                                v-if="tahap.status !== 'selesai'"
                                type="button"
                                @click="selesaikanTahap(spk, tahap)"
                                :disabled="updatingId === tahap.id"
                                class="px-2.5 py-1 rounded-lg bg-[#1E293B] hover:bg-[#0F172A] text-white text-[10px] font-bold shrink-0 transition cursor-pointer disabled:opacity-50"
                            >
                                {{ updatingId === tahap.id ? '...' : 'Selesai' }}
                            </button>
                            <span v-else class="text-[10px] font-bold text-slate-400 shrink-0">OK</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import {
    Search, RefreshCw, ClipboardList, Shirt,
    Calendar, CheckCircle2, Circle
} from 'lucide-vue-next';
import api from '../../services/api';

const spkList = ref([]);
const loading = ref(false);
const updatingId = ref(null);
const search = ref('');
const activeTab = ref('aktif');
const errorMsg = ref('');

const tabs = [
    { value: 'semua', label: 'Semua SPK' },
    { value: 'aktif', label: 'Dalam Proses' },
    { value: 'selesai', label: 'Selesai' },
];

const formatDate = (val) => {
    if (!val) return '-';
    return new Date(val).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

const calcProgress = (spk) => {
    const list = spk.tahapans || [];
    if (!list.length) return 0;
    const totalBobot = list.reduce((sum, t) => sum + Number(t.bobot_persen || t.master_tahapan?.bobot_persen || 20), 0);
    const doneBobot = list
        .filter((t) => t.status === 'selesai')
        .reduce((sum, t) => sum + Number(t.bobot_persen || t.master_tahapan?.bobot_persen || 20), 0);
    return totalBobot ? Math.round((doneBobot / totalBobot) * 100) : 0;
};

const isMaklun = (spk) => spk.pesanan?.detail?.length
    ? spk.pesanan.detail.every((item) => item.katalog?.kategori?.butuh_kain_ukuran === false)
    : false;

const filteredSpk = computed(() => {
    return spkList.value.filter((item) => {
        const isDone = (item.progres_persen ?? calcProgress(item)) >= 100 || item.status_spk === 'selesai';
        if (activeTab.value === 'aktif' && isDone) return false;
        if (activeTab.value === 'selesai' && !isDone) return false;

        if (!search.value.trim()) return true;
        const q = search.value.toLowerCase();
        const no = String(item.nomor_spk || item.pesanan?.kode_nota || '').toLowerCase();
        const nama = String(item.pesanan?.pelanggan?.nama || item.nama_pelanggan || '').toLowerCase();
        return no.includes(q) || nama.includes(q);
    });
});

async function fetchSpk() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const { data } = await api.get('/spk');
        spkList.value = (data?.data || []).map((spk) => ({
            ...spk,
            deadline: spk.pesanan?.deadline_selesai,
            total_qty: (spk.pesanan?.detail || []).reduce((total, item) => total + Number(item.qty || 0), 0),
            tahapans: (spk.tahapan_log || []).map((log) => ({
                id: log.id,
                tahapan_id: log.tahapan_id,
                status: log.status,
                nama_tahapan: log.tahapan?.nama_tahapan || 'Tahapan produksi',
                bobot_persen: log.tahapan?.bobot_persen || 0,
            })),
        }));
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Antrean SPK gagal dimuat.';
    } finally {
        loading.value = false;
    }
}

async function selesaikanTahap(spk, tahap) {
    updatingId.value = tahap.id;
    try {
        const { data } = await api.post(`/spk/${spk.id}/tahapan`, {
            tahapan_id: tahap.tahapan_id,
            status: 'selesai',
        });
        tahap.status = 'selesai';
        spk.status_spk = data.data.status_spk;
        spk.progres_persen = data.data.progres_persen;
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Gagal memperbarui tahapan SPK.';
    } finally {
        updatingId.value = null;
    }
}

onMounted(fetchSpk);
</script>