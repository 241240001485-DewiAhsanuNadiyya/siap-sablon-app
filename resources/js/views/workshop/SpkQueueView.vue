<template>
    <div class="space-y-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold">Antrean SPK</h1>
                <p class="text-sm text-slate-500">Progres per artikel dan konfirmasi baca tiap versi SPK.</p>
            </div>
            <div class="flex gap-2">
                <input v-model="search" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs" placeholder="Cari SPK/pelanggan">
                <button class="rounded-xl border bg-white px-3 text-xs font-bold" @click="fetchSpk">Muat ulang</button>
            </div>
        </header>

        <section v-if="instructions.length" class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
            <h2 class="mb-2 text-xs font-bold uppercase text-amber-800">Instruksi hari ini</h2>
            <article v-for="instruction in instructions" :key="instruction.id" class="border-t border-amber-200 py-2 first:border-0">
                <b class="text-sm">{{ instruction.judul }}</b>
                <span class="ml-2 text-[10px] uppercase">{{ instruction.prioritas }}</span>
                <p class="whitespace-pre-line text-xs">{{ instruction.instruksi }}</p>
            </article>
        </section>

        <div class="flex gap-2 overflow-auto">
            <button v-for="tab in tabs" :key="tab.value" class="rounded-xl px-4 py-2 text-xs font-bold"
                :class="activeTab === tab.value ? 'bg-slate-800 text-white' : 'border bg-white'"
                @click="activeTab = tab.value">{{ tab.label }}</button>
        </div>
        <p v-if="errorMsg" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ errorMsg }}</p>
        <div v-if="loading && !spkList.length" class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500">Memuat antrean SPK...</div>
        <div v-else-if="!filteredSpk.length" class="rounded-2xl bg-white p-10 text-center text-sm text-slate-500">Tidak ada SPK ditemukan.</div>

        <div v-else class="grid gap-4 md:grid-cols-2">
            <article v-for="spk in filteredSpk" :key="spk.id" v-read-on-view="() => canRead && !isRead(spk) && markRead(spk)" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <header class="flex items-start justify-between gap-2">
                    <div>
                        <b class="text-sm">{{ spk.nomor_spk }}</b>
                        <h2 class="font-bold">{{ spk.pesanan?.pelanggan?.nama_pelanggan || 'Pelanggan' }}</h2>
                        <p class="text-xs text-slate-500">{{ spk.detail?.nama_artikel || 'Artikel' }} · {{ isMaklun(spk) ? 'Maklun' : 'Full Order' }}</p>
                    </div>
                    <span class="rounded-lg bg-slate-100 px-2 py-1 text-[10px] font-bold uppercase">{{ spk.status_spk }}</span>
                </header>
                <div class="flex flex-wrap justify-between gap-2 text-xs text-slate-500">
                    <span>{{ spk.detail?.qty_produksi || spk.detail?.qty || 0 }} pcs · Deadline {{ formatDate(spk.pesanan?.deadline_selesai) }}</span>
                    <span>Versi {{ spk.versi_spk }}</span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-slate-800" :style="{ width: `${spk.progres_persen || 0}%` }"></div>
                </div>
                <div class="text-xs text-slate-600">
                    {{ spk.detail?.warna_kain || spk.warna_kain || 'Warna kain belum ditentukan' }}
                    · {{ spk.detail?.jenis_tinta || spk.jenis_tinta || 'Tinta belum ditentukan' }}
                    · {{ spk.detail?.posisi_sablon || spk.posisi_sablon || 'Posisi belum ditentukan' }}
                </div>
                <a v-if="spk.mockup_url" :href="mockupHref(spk.mockup_url)" target="_blank" rel="noreferrer" class="text-xs font-semibold text-blue-700 underline">Lihat mockup</a>

                <ul class="space-y-2 border-t pt-3">
                    <li v-for="stage in spk.tahapans" :key="stage.id" class="flex items-center justify-between gap-2 text-xs">
                        <span :class="stage.status === 'selesai' ? 'text-slate-400 line-through' : 'font-semibold'">
                            {{ stage.nama_tahapan }} · {{ stage.status }}
                        </span>
                        <button v-if="canUpdate && stage.status !== 'selesai'" :disabled="updatingId === stage.id"
                            class="rounded-lg bg-slate-800 px-2.5 py-1 text-[10px] font-bold text-white disabled:opacity-50"
                            @click="selesaikanTahap(spk, stage)">
                            {{ updatingId === stage.id ? '...' : 'Selesai' }}
                        </button>
                    </li>
                </ul>
                <div v-if="canRead" class="flex justify-end border-t pt-3">
                    <button v-if="!isRead(spk)" class="rounded-lg border px-3 py-1.5 text-[10px] font-bold" @click="markRead(spk)">Tandai dibaca</button>
                    <span v-else class="text-[10px] font-bold text-emerald-700">SPK versi ini sudah dibaca</span>
                </div>
            </article>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../services/api';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
const spkList = ref([]);
const instructions = ref([]);
const loading = ref(false);
const updatingId = ref(null);
const search = ref('');
const activeTab = ref('aktif');
const errorMsg = ref('');
const canUpdate = computed(() => auth.user?.role === 'kepala_produksi');
const canRead = computed(() => ['kepala_produksi', 'operator'].includes(auth.user?.role));
const tabs = [
    { value: 'semua', label: 'Semua SPK' },
    { value: 'aktif', label: 'Dalam proses' },
    { value: 'selesai', label: 'Selesai' },
];
const formatDate = (value) => value ? new Date(value).toLocaleDateString('id-ID') : '-';
const isMaklun = (spk) => spk.detail?.katalog?.kategori?.butuh_kain_ukuran === false;
const isRead = (spk) => (spk.log_baca || []).some((log) =>
    String(log.user_id) === String(auth.user?.id) && Number(log.versi_spk) === Number(spk.versi_spk)
);
const mockupHref = (url) => /^https?:\/\//i.test(url) ? url : `/storage/${String(url).replace(/^\/+/, '')}`;
const vReadOnView = {
    mounted(element, binding) {
        if (typeof IntersectionObserver === 'undefined') {
            binding.value();
            return;
        }
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                binding.value();
                observer.disconnect();
            }
        }, { threshold: 0.5 });
        observer.observe(element);
        element._readObserver = observer;
    },
    unmounted(element) {
        element._readObserver?.disconnect();
    },
};
const filteredSpk = computed(() => spkList.value.filter((spk) => {
    const done = spk.status_spk === 'selesai';
    if (activeTab.value === 'aktif' && done) return false;
    if (activeTab.value === 'selesai' && !done) return false;
    const query = search.value.trim().toLowerCase();
    return !query || `${spk.nomor_spk} ${spk.pesanan?.pelanggan?.nama_pelanggan || ''}`.toLowerCase().includes(query);
}));

async function fetchSpk() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const [{ data: spkResponse }, { data: instructionResponse }] = await Promise.all([
            api.get('/spk'), api.get('/instruksi-harian'),
        ]);
        instructions.value = instructionResponse.data || [];
        spkList.value = (spkResponse.data || []).map((spk) => ({
            ...spk,
            tahapans: (spk.tahapan_log || []).map((log) => ({
                id: log.id, tahapan_id: log.tahapan_id, status: log.status,
                nama_tahapan: log.tahapan?.nama_tahapan || 'Tahapan produksi',
            })),
        }));
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Antrean SPK gagal dimuat.';
    } finally {
        loading.value = false;
    }
}

async function markRead(spk) {
    try {
        await api.post(`/spk/${spk.id}/dibaca`);
        spk.log_baca = [...(spk.log_baca || []), { user_id: auth.user?.id, versi_spk: spk.versi_spk }];
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Konfirmasi baca SPK gagal disimpan.';
    }
}

async function selesaikanTahap(spk, stage) {
    updatingId.value = stage.id;
    try {
        const { data } = await api.post(`/spk/${spk.id}/tahapan`, { tahapan_id: stage.tahapan_id, status: 'selesai' });
        stage.status = 'selesai';
        spk.status_spk = data.data.status_spk;
        spk.progres_persen = data.data.progres_persen;
        if (spk.status_spk === 'selesai') await fetchSpk();
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Gagal memperbarui tahapan SPK.';
    } finally {
        updatingId.value = null;
    }
}
onMounted(fetchSpk);
</script>
