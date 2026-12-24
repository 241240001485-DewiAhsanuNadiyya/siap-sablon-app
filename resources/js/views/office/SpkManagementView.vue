<template>
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-extrabold">SPK & Revisi Desain</h1>
            <p class="text-sm text-slate-500">Riwayat versi, konfirmasi baca, dan revisi spesifikasi per artikel.</p>
        </div>
        <p v-if="errorMsg" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ errorMsg }}</p>
        <p v-if="message" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ message }}</p>
        <div v-if="loading" class="rounded-2xl bg-white p-8 text-sm text-slate-500">Memuat daftar SPK...</div>
        <div v-else class="grid gap-4 lg:grid-cols-2">
            <article v-for="spk in spks" :key="spk.id" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <header class="flex justify-between gap-2">
                    <div><b>{{ spk.nomor_spk }}</b><h2 class="font-bold">{{ spk.detail?.nama_artikel || 'Artikel' }}</h2>
                        <p class="text-xs text-slate-500">{{ spk.pesanan?.kode_nota }} · {{ spk.pesanan?.pelanggan?.nama_pelanggan }}</p>
                    </div>
                    <span class="text-xs font-bold">v{{ spk.versi_spk }}</span>
                </header>
                <div class="text-xs text-slate-600">
                    Dibaca versi terbaru oleh:
                    {{ readers(spk).length ? readers(spk).join(', ') : 'Belum ada staf yang membaca versi terbaru' }}
                </div>
                <div v-if="unreaders(spk).length" class="text-xs text-amber-700">Belum membaca revisi terbaru: {{ unreaders(spk).join(', ') }}</div>
                <details v-if="spk.log_revisi?.length" class="text-xs">
                    <summary class="cursor-pointer font-semibold">Riwayat revisi ({{ spk.log_revisi.length }})</summary>
                    <div v-for="revision in spk.log_revisi" :key="revision.id" class="border-t py-2">
                        v{{ revision.versi_spk }} · {{ revision.user?.name }} · {{ revision.catatan }}
                    </div>
                </details>
                <form v-if="editingId === spk.id" class="grid gap-3 border-t pt-3 sm:grid-cols-2" @submit.prevent="saveRevision(spk)">
                    <label class="text-xs font-semibold sm:col-span-2">Catatan perubahan *
                        <input v-model.trim="draft.catatan" required maxlength="255" class="field mt-1">
                    </label>
                    <label class="text-xs font-semibold">Status desain
                        <select v-model="draft.status_desain" class="field mt-1">
                            <option value="menunggu_desain">Menunggu desain</option><option value="siap_produksi">Siap produksi</option><option value="revisi">Revisi</option>
                        </select>
                    </label>
                    <label class="text-xs font-semibold">Warna kain<input v-model.trim="draft.warna_kain" class="field mt-1"></label>
                    <label class="text-xs font-semibold">Jenis tinta<input v-model.trim="draft.jenis_tinta" class="field mt-1"></label>
                    <label class="text-xs font-semibold">Posisi sablon<input v-model.trim="draft.posisi_sablon" class="field mt-1"></label>
                    <label class="text-xs font-semibold">Jumlah warna/screen<input v-model.trim="draft.jumlah_warna_screen" class="field mt-1"></label>
                    <label class="text-xs font-semibold sm:col-span-2">Instruksi khusus<textarea v-model="draft.instruksi_khusus" rows="2" class="field mt-1"></textarea></label>
                    <label class="text-xs font-semibold sm:col-span-2">URL mockup/file
                        <input v-model.trim="draft.mockup_url" type="url" class="field mt-1" placeholder="https://...">
                    </label>
                    <div class="flex gap-2 sm:col-span-2">
                        <button :disabled="saving" class="rounded-lg bg-slate-800 px-3 py-2 text-xs font-bold text-white">{{ saving ? 'Menyimpan...' : 'Simpan revisi' }}</button>
                        <button type="button" class="rounded-lg border px-3 py-2 text-xs font-bold" @click="editingId = null">Batal</button>
                    </div>
                </form>
                <button v-else class="rounded-lg border px-3 py-2 text-xs font-bold" @click="edit(spk)">Revisi spesifikasi</button>
            </article>
        </div>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../../services/api';

const spks = ref([]);
const staff = ref([]);
const loading = ref(false);
const saving = ref(false);
const editingId = ref(null);
const errorMsg = ref('');
const message = ref('');
const draft = reactive({});
function readers(spk) {
    return (spk.log_baca || [])
        .filter((log) => Number(log.versi_spk) === Number(spk.versi_spk))
        .map((log) => log.user?.name || `Staf #${log.user_id}`);
}
function unreaders(spk) {
    const readIds = new Set((spk.log_baca || [])
        .filter((log) => Number(log.versi_spk) === Number(spk.versi_spk))
        .map((log) => String(log.user_id)));
    return staff.value.filter((user) => !readIds.has(String(user.id))).map((user) => user.name);
}
function edit(spk) {
    editingId.value = spk.id;
    message.value = '';
    Object.assign(draft, {
        catatan: '', status_desain: spk.status_desain || 'menunggu_desain',
        instruksi_khusus: spk.instruksi_khusus || '', warna_kain: spk.warna_kain || '',
        jenis_tinta: spk.jenis_tinta || '', posisi_sablon: spk.posisi_sablon || '',
        jumlah_warna_screen: spk.jumlah_warna_screen || '',
        mockup_url: spk.mockup_url || '',
    });
}
async function fetchSpks() {
    loading.value = true;
    try {
        const [{ data }, { data: users }] = await Promise.all([api.get('/spk'), api.get('/users')]);
        spks.value = data.data || [];
        staff.value = users.data.filter((user) => user.is_active && ['kepala_produksi', 'operator'].includes(user.role));
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Daftar SPK gagal dimuat.';
    } finally {
        loading.value = false;
    }
}
async function saveRevision(spk) {
    saving.value = true;
    errorMsg.value = '';
    message.value = '';
    try {
        await api.patch(`/spk/${spk.id}/revisi`, { ...draft });
        message.value = 'Revisi disimpan dan nomor versi SPK dinaikkan.';
        editingId.value = null;
        await fetchSpks();
    } catch (error) {
        errorMsg.value = Object.values(error.response?.data?.errors || {}).flat().join(' ')
            || error.response?.data?.message || 'Revisi SPK gagal disimpan.';
    } finally {
        saving.value = false;
    }
}
onMounted(fetchSpks);
</script>

<style scoped>
.field { @apply w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:border-slate-700; }
</style>
