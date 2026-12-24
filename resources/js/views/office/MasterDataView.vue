<template>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">Master Data & Aturan</h1>
            <p class="text-sm text-slate-500">Kelola katalog, tarif, HPP, tahapan, whitelist, dan loyalty.</p>
        </div>
        <nav class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <a v-for="card in masterCards" :key="card.id" :href="`#${card.id}`" class="rounded-xl border border-slate-200 bg-white p-3 text-xs font-semibold hover:border-slate-400">
                <span class="block text-slate-500">{{ card.label }}</span><b class="mt-1 block text-lg">{{ card.count }}</b>
            </a>
        </nav>
        <p v-if="message" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{{ message }}</p>
        <p v-if="errorMsg" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ errorMsg }}</p>

        <section class="grid gap-5 lg:grid-cols-2">
            <article id="kategori" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Kategori Produk</h2>
                <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="saveCategory">
                    <input v-model.trim="categoryForm.nama_kategori" required placeholder="Nama kategori" class="field">
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="categoryForm.butuh_kain_ukuran" type="checkbox">
                        Memakai kain dan ukuran
                    </label>
                    <div class="flex gap-2 sm:col-span-2"><button class="action">{{ categoryForm.id ? 'Simpan kategori' : 'Tambah kategori' }}</button><button v-if="categoryForm.id" type="button" class="secondary" @click="resetCategory">Batal</button></div>
                </form>
                <ul class="divide-y text-sm">
                    <li v-for="category in data.kategori_produk" :key="category.id" class="flex justify-between py-2">
                        <span>{{ category.nama_kategori }} <small class="text-slate-400">{{ category.butuh_kain_ukuran ? 'Full Order' : 'Maklun' }}</small></span>
                        <div class="flex gap-2"><button class="text-blue-700" @click="editCategory(category)">Edit</button><button class="text-red-600" @click="deactivate('kategori-produk', category.id)">Nonaktifkan</button></div>
                    </li>
                </ul>
            </article>

            <article id="katalog" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Katalog & Harga</h2>
                <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="saveCatalog">
                    <select v-model.number="catalogForm.kategori_id" required class="field sm:col-span-2">
                        <option value="" disabled>Pilih kategori</option>
                        <option v-for="category in activeCategories" :key="category.id" :value="category.id">{{ category.nama_kategori }}</option>
                    </select>
                    <input v-model.trim="catalogForm.nama_paket" placeholder="Nama paket (opsional)" class="field sm:col-span-2">
                    <template v-if="selectedCategoryNeedsGarment">
                        <input v-model.trim="catalogForm.jenis_kain" required placeholder="Jenis kain" class="field">
                        <input v-model.trim="catalogForm.model_lengan" required placeholder="Model lengan" class="field">
                        <input v-model.trim="catalogForm.ukuran" required placeholder="Ukuran" class="field">
                    </template>
                    <input v-model.number="catalogForm.harga_jual" required type="number" min="0" placeholder="Harga jual" class="field">
                    <input v-if="selectedCategoryNeedsGarment" v-model.number="catalogForm.hpp_kain" type="number" min="0" placeholder="HPP kain" class="field">
                    <div class="flex gap-2 sm:col-span-2">
                        <button class="action">{{ catalogForm.id ? 'Simpan perubahan' : 'Tambah katalog' }}</button>
                        <button v-if="catalogForm.id" type="button" class="secondary" @click="resetCatalog">Batal</button>
                    </div>
                </form>
                <div class="max-h-60 divide-y overflow-auto text-sm">
                    <div v-for="item in data.katalog_harga" :key="item.id" class="flex items-center justify-between gap-2 py-2">
                        <div>
                            <strong>{{ item.nama_paket || [item.jenis_kain, item.model_lengan, item.ukuran].filter(Boolean).join(' · ') }}</strong>
                            <div class="text-xs text-slate-500">{{ item.kategori?.nama_kategori }} · {{ rupiah(item.harga_jual) }} · HPP {{ rupiah(item.hpp_kain) }}</div>
                        </div>
                        <div class="flex gap-2">
                            <button class="text-blue-700" @click="editCatalog(item)">Edit</button>
                            <button class="text-red-600" @click="deactivate('katalog-harga', item.id)">Nonaktifkan</button>
                        </div>
                    </div>
                </div>
                <form class="flex flex-wrap items-end gap-2 border-t pt-3" @submit.prevent="bulkHpp">
                    <label class="min-w-40 flex-1 text-xs">Kategori (opsional)
                        <select v-model="bulkHppCategory" class="field mt-1">
                            <option value="">Semua kategori kain</option>
                            <option v-for="category in activeCategories.filter((row) => row.butuh_kain_ukuran)" :key="category.id" :value="String(category.id)">{{ category.nama_kategori }}</option>
                        </select>
                    </label>
                    <label class="min-w-36 flex-1 text-xs">Jenis kain (opsional)
                        <input v-model.trim="bulkHppFabric" class="field mt-1" placeholder="Semua jenis">
                    </label>
                    <label class="min-w-36 flex-1 text-xs">HPP kain baru
                        <input v-model.number="bulkHppValue" required type="number" min="0" class="field mt-1">
                    </label>
                    <button class="secondary">Terapkan HPP</button>
                </form>
                <form class="space-y-2 border-t pt-3" @submit.prevent="generateMatrix">
                    <h3 class="text-sm font-bold">Generator matriks harga</h3>
                    <select v-model.number="matrixForm.kategori_id" required class="field">
                        <option value="" disabled>Pilih kategori kain</option>
                        <option v-for="category in activeCategories.filter((row) => row.butuh_kain_ukuran)" :key="category.id" :value="category.id">{{ category.nama_kategori }}</option>
                    </select>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <input v-model.trim="matrixForm.jenis_kain" required class="field" placeholder="Jenis kain">
                        <input v-model.trim="matrixForm.model_lengan" required class="field" placeholder="Model lengan">
                        <input v-model.trim="matrixForm.ukuran" required class="field" placeholder="Daftar ukuran, pisahkan koma">
                        <input v-model.number="matrixForm.harga_jual" required type="number" min="0" class="field" placeholder="Harga jual tiap varian">
                    </div>
                    <input v-model.number="matrixForm.hpp_kain" required type="number" min="0" class="field" placeholder="HPP kain tiap varian">
                    <button class="secondary">Buat/perbarui matriks</button>
                </form>
            </article>
        </section>

        <section class="grid gap-5 lg:grid-cols-2">
            <article id="tarif" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Tarif Tambahan</h2>
                <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="saveTariff">
                    <input v-model.trim="tariffForm.nama_aturan" required placeholder="Nama tarif" class="field">
                    <select v-model="tariffForm.tipe_aturan" class="field">
                        <option value="melebihi_batas">Melebihi batas</option>
                        <option value="pilihan_opsional">Pilihan opsional</option>
                    </select>
                    <input v-model.number="tariffForm.batas_gratis" type="number" min="0" placeholder="Batas gratis" class="field">
                    <input v-model.number="tariffForm.tarif_per_pcs" required type="number" min="0" placeholder="Tarif per pcs" class="field">
                    <div class="flex gap-2 sm:col-span-2"><button class="action">{{ tariffForm.id ? 'Simpan tarif' : 'Tambah tarif' }}</button><button v-if="tariffForm.id" type="button" class="secondary" @click="resetTariff">Batal</button></div>
                </form>
                <div v-for="item in data.aturan_tarif_tambahan" :key="item.id" class="flex justify-between border-t py-2 text-sm">
                    <span>{{ item.nama_aturan }} · {{ rupiah(item.tarif_per_pcs) }}/pcs</span>
                    <div class="flex gap-2"><button class="text-blue-700" @click="editTariff(item)">Edit</button><button class="text-red-600" @click="deactivate('tarif-tambahan', item.id)">Nonaktifkan</button></div>
                </div>
            </article>
            <article id="komponen" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Komponen HPP</h2>
                <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="saveComponent">
                    <input v-model.trim="componentForm.nama_komponen" required placeholder="Nama komponen" class="field sm:col-span-2">
                    <select v-model="componentForm.kelompok_biaya" class="field"><option value="produksi">Produksi</option><option value="opex">Opex</option></select>
                    <select v-model="componentForm.satuan_hitung" class="field">
                        <option value="per_pcs">Per pcs</option><option value="per_artikel">Per artikel</option>
                        <option value="per_order">Per order</option><option value="persentase_omzet">Persentase omzet</option>
                    </select>
                    <input v-model.number="componentForm.nilai_biaya" required type="number" min="0" placeholder="Nilai" class="field">
                    <label class="flex items-center gap-2 text-sm"><input v-model="componentForm.berlaku_maklun" type="checkbox"> Berlaku untuk maklun</label>
                    <div class="flex gap-2 sm:col-span-2"><button class="action">{{ componentForm.id ? 'Simpan komponen' : 'Tambah komponen' }}</button><button v-if="componentForm.id" type="button" class="secondary" @click="resetComponent">Batal</button></div>
                </form>
                <div v-for="item in data.komponen_hpp" :key="item.id" class="flex justify-between border-t py-2 text-sm">
                    <span>{{ item.nama_komponen }} · {{ item.satuan_hitung }} · {{ item.nilai_biaya }}</span>
                    <div class="flex gap-2"><button class="text-blue-700" @click="editComponent(item)">Edit</button><button class="text-red-600" @click="deactivate('komponen-hpp', item.id)">Nonaktifkan</button></div>
                </div>
            </article>
        </section>

        <section class="grid gap-5 lg:grid-cols-2">
            <article id="tahapan" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Tahapan Produksi (total bobot harus 100%)</h2>
                <div v-for="(stage, index) in stages" :key="stage.id || index" class="grid grid-cols-[1fr_5rem_auto] gap-2">
                    <input v-model.trim="stage.nama_tahapan" required class="field" placeholder="Nama tahap">
                    <input v-model.number="stage.bobot_persen" required type="number" min="0" max="100" class="field" aria-label="Bobot tahap">
                    <button class="text-red-600" @click="stages.splice(index, 1)">Hapus</button>
                </div>
                <p class="text-xs text-slate-500">Total saat ini: {{ stages.reduce((sum, stage) => sum + Number(stage.bobot_persen || 0), 0) }}%</p>
                <div class="flex gap-2">
                    <button class="secondary" @click="addStage">Tambah tahap</button>
                    <button class="action" @click="saveStages">Simpan tahapan</button>
                </div>
            </article>
            <article id="loyalty" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Aturan Loyalty <span class="text-xs font-normal text-slate-500">(nonaktif sampai lengkap)</span></h2>
                <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="saveLoyalty">
                    <label class="text-xs">Qty minimal<input v-model.number="loyalty.syarat_minimal_qty" type="number" min="0" class="field mt-1"></label>
                    <label class="text-xs">Nominal untuk 1 poin<input v-model.number="loyalty.nominal_per_poin" type="number" min="0" class="field mt-1"></label>
                    <label class="text-xs">Nilai tukar per poin<input v-model.number="loyalty.nilai_tukar_per_poin" type="number" min="0" class="field mt-1"></label>
                    <label class="text-xs">Masa berlaku (hari)<input v-model.number="loyalty.masa_berlaku_hari" type="number" min="0" class="field mt-1"></label>
                    <label class="flex items-center gap-2 text-sm"><input v-model="loyalty.is_active" type="checkbox"> Aktifkan setelah lengkap</label>
                    <button class="action">Simpan aturan</button>
                </form>
                <p class="text-xs text-slate-500">Saldo dan penukaran poin dicatat sebagai ledger; reward diberikan setelah pesanan selesai dan lunas.</p>
            </article>
        </section>

        <section class="grid gap-5 lg:grid-cols-2">
            <article id="users" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Whitelist Owner/Admin</h2>
                <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="createUser">
                    <input v-model.trim="userForm.name" required placeholder="Nama" class="field">
                    <input v-if="['owner', 'admin'].includes(userForm.role)" v-model.trim="userForm.email" required type="email" placeholder="Email Google" class="field">
                    <select v-model="userForm.role" class="field">
                        <option value="admin">Admin</option><option value="owner">Owner</option>
                        <option value="kepala_produksi">Kepala Produksi</option><option value="operator">Operator</option>
                    </select>
                    <input v-if="['kepala_produksi', 'operator'].includes(userForm.role)" v-model="userForm.pin" required inputmode="numeric" maxlength="4" pattern="[0-9]{4}" placeholder="PIN 4 digit" class="field">
                    <button class="action">Tambah whitelist</button>
                </form>
                <div v-for="user in users" :key="user.id" class="flex justify-between border-t py-2 text-sm">
                    <span>{{ user.name }} · {{ user.email }} · {{ user.role }} {{ user.is_active ? '' : '(nonaktif)' }}</span>
                    <div class="flex gap-2">
                        <button v-if="['kepala_produksi', 'operator'].includes(user.role)" class="text-blue-700" @click="resetPin(user)">Reset PIN</button>
                        <button class="text-blue-700" @click="toggleUser(user)">{{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </div>
                </div>
            </article>
            <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold">Instruksi Harian</h2>
                <form class="grid gap-2" @submit.prevent="createInstruction">
                    <input v-model="instructionForm.judul" required placeholder="Judul" class="field">
                    <textarea v-model="instructionForm.instruksi" required rows="3" placeholder="Instruksi" class="field"></textarea>
                    <div class="flex gap-2">
                        <input v-model="instructionForm.tanggal" required type="date" class="field">
                        <select v-model="instructionForm.prioritas" class="field"><option value="normal">Normal</option><option value="tinggi">Tinggi</option><option value="rendah">Rendah</option></select>
                        <button class="action">Terbitkan</button>
                    </div>
                </form>
                <p class="text-xs text-slate-500">Instruksi aktif hari ini akan tampil untuk staf di antrean bengkel.</p>
            </article>
        </section>

        <article class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Simulasi Kalkulator HPP</h2>
            <form class="flex flex-wrap gap-2" @submit.prevent="simulateHpp">
                <input v-model.number="simulation.qty" required type="number" min="1" class="field w-32" placeholder="Qty">
                <select v-model.number="simulation.katalog_id" class="field min-w-52">
                    <option value="">Harga manual</option>
                    <option v-for="item in data.katalog_harga.filter((row) => row.is_active)" :key="item.id" :value="item.id">{{ item.nama_paket || item.jenis_kain || item.kategori?.nama_kategori }} · {{ rupiah(item.harga_jual) }}</option>
                </select>
                <input v-model.number="simulation.harga_jual_per_pcs" type="number" min="0" class="field w-48" placeholder="Harga jual/pcs (manual)" :required="!simulation.katalog_id">
                <select v-model="simulation.is_maklun" class="field"><option :value="false">Full Order</option><option :value="true">Maklun</option></select>
                <button class="action">Hitung HPP</button>
            </form>
            <div v-if="simulationResult" class="grid gap-2 text-sm sm:grid-cols-3">
                <span>Modal: <b>{{ rupiah(simulationResult.total_modal) }}</b></span>
                <span>Laba bersih: <b>{{ rupiah(simulationResult.laba_bersih) }}</b></span>
                <span>Margin: <b>{{ simulationResult.margin_persen }}%</b></span>
            </div>
        </article>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '../../services/api';

const data = ref({
    kategori_produk: [], katalog_harga: [], aturan_tarif_tambahan: [], komponen_hpp: [],
    master_tahapan_produksi: [], aturan_loyalty: null,
});
const users = ref([]);
const stages = ref([]);
const errorMsg = ref('');
const message = ref('');
const bulkHppValue = ref(0);
const bulkHppCategory = ref('');
const bulkHppFabric = ref('');
const simulationResult = ref(null);
const activeCategories = computed(() => data.value.kategori_produk.filter((category) => category.is_active));
const masterCards = computed(() => [
    { id: 'kategori', label: 'Kategori produk', count: data.value.kategori_produk.length },
    { id: 'katalog', label: 'Katalog harga', count: data.value.katalog_harga.length },
    { id: 'tarif', label: 'Tarif tambahan', count: data.value.aturan_tarif_tambahan.length },
    { id: 'komponen', label: 'Komponen HPP', count: data.value.komponen_hpp.length },
    { id: 'tahapan', label: 'Tahapan produksi', count: data.value.master_tahapan_produksi.length },
    { id: 'loyalty', label: 'Aturan loyalty', count: data.value.aturan_loyalty ? 1 : 0 },
    { id: 'users', label: 'Pengguna/whitelist', count: users.value.length },
]);
const selectedCategoryNeedsGarment = computed(() => activeCategories.value
    .find((category) => Number(category.id) === Number(catalogForm.kategori_id))?.butuh_kain_ukuran);
const categoryForm = reactive({ id: null, nama_kategori: '', butuh_kain_ukuran: true });
const catalogForm = reactive({ id: null, kategori_id: '', nama_paket: '', jenis_kain: '', model_lengan: '', ukuran: '', harga_jual: '', hpp_kain: 0 });
const tariffForm = reactive({ id: null, nama_aturan: '', tipe_aturan: 'melebihi_batas', batas_gratis: 0, tarif_per_pcs: 0 });
const componentForm = reactive({ id: null, nama_komponen: '', kelompok_biaya: 'produksi', satuan_hitung: 'per_pcs', nilai_biaya: 0, berlaku_maklun: false });
const matrixForm = reactive({ kategori_id: '', jenis_kain: '', model_lengan: '', ukuran: 'S, M, L, XL', harga_jual: 0, hpp_kain: 0 });
const loyalty = reactive({ syarat_minimal_qty: 0, nominal_per_poin: 0, nilai_tukar_per_poin: 0, masa_berlaku_hari: 0, is_active: false });
const userForm = reactive({ name: '', email: '', role: 'admin', pin: '' });
const instructionForm = reactive({ judul: '', instruksi: '', tanggal: new Date().toISOString().slice(0, 10), prioritas: 'normal' });
const simulation = reactive({ qty: 1, katalog_id: '', harga_jual_per_pcs: 0, is_maklun: false });
const rupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

async function refresh() {
    const [{ data: master }, { data: userResponse }] = await Promise.all([api.get('/master-data'), api.get('/users')]);
    data.value = master.data;
    users.value = userResponse.data;
    stages.value = master.data.master_tahapan_produksi.filter((stage) => stage.is_active).map((stage) => ({ ...stage }));
    Object.assign(loyalty, master.data.aturan_loyalty || {});
}
async function run(action, successMessage) {
    errorMsg.value = '';
    message.value = '';
    try {
        await action();
        message.value = successMessage;
        await refresh();
        return true;
    } catch (error) {
        errorMsg.value = error.response?.data?.message || Object.values(error.response?.data?.errors || {}).flat().join(' ') || 'Permintaan gagal.';
        return false;
    }
}
async function saveCategory() {
    const { id, ...body } = categoryForm;
    if (await run(() => id ? api.patch(`/master-data/kategori-produk/${id}`, body) : api.post('/master-data/kategori-produk', body), 'Kategori tersimpan.')) {
        resetCategory();
    }
}
function resetCategory() { Object.assign(categoryForm, { id: null, nama_kategori: '', butuh_kain_ukuran: true }); }
function editCategory(category) { Object.assign(categoryForm, { id: category.id, nama_kategori: category.nama_kategori, butuh_kain_ukuran: category.butuh_kain_ukuran }); }
function resetCatalog() {
    Object.assign(catalogForm, { id: null, kategori_id: '', nama_paket: '', jenis_kain: '', model_lengan: '', ukuran: '', harga_jual: '', hpp_kain: 0 });
}
function editCatalog(item) {
    Object.assign(catalogForm, {
        id: item.id, kategori_id: item.kategori_id, nama_paket: item.nama_paket || '',
        jenis_kain: item.jenis_kain || '', model_lengan: item.model_lengan || '',
        ukuran: item.ukuran || '', harga_jual: Number(item.harga_jual), hpp_kain: Number(item.hpp_kain),
    });
}
async function saveCatalog() {
    const { id, ...body } = catalogForm;
    if (await run(() => id ? api.patch(`/master-data/katalog-harga/${id}`, body) : api.post('/master-data/katalog-harga', body), 'Katalog tersimpan.')) {
        resetCatalog();
    }
}
async function deactivate(resource, id) {
    await run(() => api.delete(`/master-data/${resource}/${id}`), 'Data dinonaktifkan.');
}
async function bulkHpp() {
    const body = { hpp_kain: bulkHppValue.value };
    if (bulkHppCategory.value) body.kategori_id = Number(bulkHppCategory.value);
    if (bulkHppFabric.value) body.jenis_kain = bulkHppFabric.value;
    await run(() => api.patch('/master-data/katalog-harga/bulk-hpp', body), 'HPP kain diperbarui.');
}
async function generateMatrix() {
    const sizes = matrixForm.ukuran.split(',').map((size) => size.trim()).filter(Boolean);
    if (!sizes.length) {
        errorMsg.value = 'Masukkan setidaknya satu ukuran.';
        return;
    }
    const items = sizes.map((ukuran) => {
        const existing = data.value.katalog_harga.find((row) =>
            Number(row.kategori_id) === Number(matrixForm.kategori_id)
            && row.jenis_kain === matrixForm.jenis_kain
            && row.model_lengan === matrixForm.model_lengan
            && row.ukuran === ukuran
        );
        return {
            ...(existing ? { id: existing.id } : {}),
            jenis_kain: matrixForm.jenis_kain,
            model_lengan: matrixForm.model_lengan,
            ukuran,
            harga_jual: matrixForm.harga_jual,
            hpp_kain: matrixForm.hpp_kain,
        };
    });
    await run(() => api.post('/master-data/katalog-harga/matrix', {
        kategori_id: matrixForm.kategori_id, items,
    }), `${items.length} varian matriks tersimpan.`);
}
async function saveTariff() {
    const { id, ...body } = tariffForm;
    if (await run(() => id ? api.patch(`/master-data/tarif-tambahan/${id}`, body) : api.post('/master-data/tarif-tambahan', body), 'Tarif tersimpan.')) {
        resetTariff();
    }
}
function resetTariff() { Object.assign(tariffForm, { id: null, nama_aturan: '', tipe_aturan: 'melebihi_batas', batas_gratis: 0, tarif_per_pcs: 0 }); }
function editTariff(item) { Object.assign(tariffForm, { id: item.id, nama_aturan: item.nama_aturan, tipe_aturan: item.tipe_aturan, batas_gratis: item.batas_gratis, tarif_per_pcs: Number(item.tarif_per_pcs) }); }
async function saveComponent() {
    const { id, ...body } = componentForm;
    if (await run(() => id ? api.patch(`/master-data/komponen-hpp/${id}`, body) : api.post('/master-data/komponen-hpp', body), 'Komponen HPP tersimpan.')) {
        resetComponent();
    }
}
function resetComponent() { Object.assign(componentForm, { id: null, nama_komponen: '', kelompok_biaya: 'produksi', satuan_hitung: 'per_pcs', nilai_biaya: 0, berlaku_maklun: false }); }
function editComponent(item) { Object.assign(componentForm, { id: item.id, nama_komponen: item.nama_komponen, kelompok_biaya: item.kelompok_biaya, satuan_hitung: item.satuan_hitung, nilai_biaya: Number(item.nilai_biaya), berlaku_maklun: item.berlaku_maklun }); }
function addStage() {
    stages.value.push({ urutan: stages.value.length + 1, nama_tahapan: '', bobot_persen: 0, berlaku_maklun: true, status_publik_label: '' });
}
async function saveStages() {
    await run(() => api.put('/master-data/tahapan-produksi', { tahapan: stages.value.map((stage, index) => ({
        ...stage, urutan: index + 1, status_publik_label: stage.status_publik_label || stage.nama_tahapan,
    })) }), 'Tahapan produksi tersimpan.');
}
async function saveLoyalty() {
    await run(() => api.post('/master-data/aturan-loyalty', loyalty), 'Aturan loyalty tersimpan.');
}
async function createUser() {
    await run(() => api.post('/users', userForm), 'Whitelist diperbarui.');
    if (message.value) Object.assign(userForm, { name: '', email: '', role: 'admin', pin: '' });
}
async function toggleUser(user) {
    await run(() => api.patch(`/users/${user.id}`, { is_active: !user.is_active }), 'Status whitelist diperbarui.');
}
async function resetPin(user) {
    const pin = window.prompt(`PIN baru untuk ${user.name} (4 digit):`);
    if (!pin) return;
    await run(() => api.post(`/users/${user.id}/reset-pin`, { pin }), 'PIN berhasil diatur ulang.');
}
async function createInstruction() {
    if (await run(() => api.post('/instruksi-harian', instructionForm), 'Instruksi harian diterbitkan.')) {
        instructionForm.judul = '';
        instructionForm.instruksi = '';
    }
}
async function simulateHpp() {
    await run(async () => {
        const { data: response } = await api.post('/kalkulator-hpp/simulasi', simulation);
        simulationResult.value = response.data;
    }, 'Simulasi HPP selesai.');
}
onMounted(() => refresh().catch((error) => {
    errorMsg.value = error.response?.data?.message || 'Master data gagal dimuat.';
}));
</script>

<style scoped>
.field { @apply w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm; }
.action { @apply rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white; }
.secondary { @apply rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold; }
</style>
