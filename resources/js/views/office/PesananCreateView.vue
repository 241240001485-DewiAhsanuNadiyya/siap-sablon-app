<template>
    <div class="max-w-5xl space-y-5">
        <div class="flex items-center gap-3">
            <router-link to="/office/pesanan" class="rounded-xl border border-slate-200 bg-white p-2"><ArrowLeft class="h-4 w-4" /></router-link>
            <div>
                <h1 class="text-2xl font-extrabold">Buat Nota & SPK</h1>
                <p class="text-sm text-slate-500">Satu nota dapat memuat beberapa artikel. Qty bonus dicatat terpisah.</p>
            </div>
        </div>

        <form class="grid gap-5 lg:grid-cols-[1fr_20rem]" @submit.prevent="submitPesanan">
            <div class="space-y-5">
                <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:grid-cols-2">
                    <label class="text-xs font-semibold">Nama pelanggan *
                        <input v-model.trim="form.nama_pelanggan" required class="field mt-1" placeholder="Nama pelanggan">
                    </label>
                    <label class="text-xs font-semibold">No. WhatsApp
                        <input v-model.trim="form.no_hp" class="field mt-1" placeholder="08xxxxxxxxxx">
                    </label>
                    <label class="text-xs font-semibold">Tanggal masuk
                        <input v-model="form.tanggal_masuk" required type="date" class="field mt-1">
                    </label>
                    <label class="text-xs font-semibold">Deadline selesai
                        <input v-model="form.deadline_selesai" required type="date" :min="form.tanggal_masuk" class="field mt-1">
                    </label>
                    <label class="text-xs font-semibold sm:col-span-2">Catatan nota
                        <textarea v-model="form.catatan_order" rows="2" class="field mt-1" placeholder="Catatan umum untuk pesanan"></textarea>
                    </label>
                </section>

                <section class="space-y-4">
                    <article v-for="(item, index) in form.items" :key="item.key" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="font-bold">Artikel {{ index + 1 }}</h2>
                            <button v-if="form.items.length > 1" type="button" class="text-sm text-red-600" @click="form.items.splice(index, 1)">Hapus</button>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="text-xs font-semibold sm:col-span-2">Katalog *
                                <select v-model.number="item.katalog_id" required class="field mt-1">
                                    <option value="" disabled>Pilih produk/paket</option>
                                    <option v-for="catalog in catalogs" :key="catalog.id" :value="catalog.id">
                                        {{ catalogTitle(catalog) }} — {{ rupiah(catalog.harga_jual) }}
                                    </option>
                                </select>
                            </label>
                            <label class="text-xs font-semibold">Nama artikel
                                <input v-model.trim="item.nama_artikel" class="field mt-1" placeholder="Opsional">
                            </label>
                            <label class="text-xs font-semibold">Warna kain
                                <input v-model.trim="item.warna_kain" class="field mt-1" placeholder="Contoh: hitam">
                            </label>
                            <label class="text-xs font-semibold">Qty dibayar *
                                <input v-model.number="item.qty_bayar" required type="number" min="1" class="field mt-1">
                            </label>
                            <label class="text-xs font-semibold">Qty bonus (manual)
                                <input v-model.number="item.qty_free" type="number" min="0" class="field mt-1">
                            </label>
                            <label class="text-xs font-semibold">Jumlah warna
                                <input v-model.number="item.jumlah_warna" type="number" min="1" class="field mt-1">
                            </label>
                            <label class="text-xs font-semibold">Jumlah sisi cetak
                                <input v-model.number="item.jumlah_sisi" type="number" min="1" class="field mt-1">
                            </label>
                            <label class="text-xs font-semibold">Jumlah screen
                                <input v-model.number="item.jumlah_screen" type="number" min="0" class="field mt-1">
                            </label>
                            <label class="text-xs font-semibold">Diskon per pcs
                                <input v-model.number="item.diskon_per_pcs" type="number" min="0" class="field mt-1">
                            </label>
                            <label class="text-xs font-semibold">Jenis tinta
                                <input v-model.trim="item.jenis_tinta" class="field mt-1" placeholder="Jenis tinta">
                            </label>
                            <label class="text-xs font-semibold">Posisi sablon
                                <input v-model.trim="item.posisi_sablon" class="field mt-1" placeholder="Dada, punggung, lengan...">
                            </label>
                            <label class="text-xs font-semibold">Mockup desain
                                <input type="file" accept="image/*" class="field mt-1" @change="item.mockup = $event.target.files?.[0] || null">
                            </label>
                        </div>
                        <div v-if="optionalTariffs.length" class="flex flex-wrap gap-x-4 gap-y-2 border-t pt-3">
                            <label v-for="tariff in optionalTariffs" :key="tariff.id" class="flex items-center gap-2 text-xs">
                                <input v-model="item.tarif_opsional_ids" type="checkbox" :value="tariff.id">
                                {{ tariff.nama_aturan }} ({{ rupiah(tariff.tarif_per_pcs) }}/pcs)
                            </label>
                        </div>
                        <p class="text-xs text-slate-500">
                            Produksi {{ Number(item.qty_bayar || 0) + Number(item.qty_free || 0) }} pcs
                            · Estimasi artikel {{ rupiah(lineTotals(item).total) }}
                        </p>
                    </article>
                    <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold" @click="addItem">+ Tambah artikel</button>
                </section>

                <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:grid-cols-2">
                    <label class="text-xs font-semibold">Diskon nota
                        <input v-model.number="form.nilai_diskon_nota" type="number" min="0" class="field mt-1">
                    </label>
                    <label class="text-xs font-semibold">Tipe diskon
                        <select v-model="form.tipe_diskon_nota" class="field mt-1">
                            <option value="nominal">Nominal (Rp)</option><option value="persentase">Persentase (%)</option>
                        </select>
                    </label>
                    <label class="text-xs font-semibold">Tukar poin
                        <input v-model.number="form.poin_ditukar" type="number" min="0" :max="availablePoints" :disabled="!loyalty?.is_active" class="field mt-1">
                    </label>
                    <label class="text-xs font-semibold">No. WhatsApp referral
                        <input v-model.trim="form.referral_no_whatsapp" class="field mt-1">
                    </label>
                    <p class="text-xs text-slate-500 sm:col-span-2">
                        Poin tersedia: {{ availablePoints }}. Loyalty {{ loyalty?.is_active ? 'aktif' : 'belum aktif/terkonfigurasi' }}.
                    </p>
                </section>
            </div>

            <aside class="h-fit space-y-4 rounded-2xl border border-slate-200 bg-white p-5 lg:sticky lg:top-20">
                <h2 class="font-bold">Ringkasan Nota</h2>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span>Subtotal</span><b>{{ rupiah(subtotal) }}</b></div>
                    <div class="flex justify-between"><span>Diskon nota</span><b>-{{ rupiah(orderDiscount) }}</b></div>
                    <div class="flex justify-between"><span>Potongan poin</span><b>-{{ rupiah(pointDiscount) }}</b></div>
                    <div class="flex justify-between border-t pt-2 text-base"><span>Total tagihan</span><b>{{ rupiah(total) }}</b></div>
                    <div class="flex justify-between text-xs text-slate-500"><span>Qty bayar / bonus / produksi</span><span>{{ qtyBayar }} / {{ qtyFree }} / {{ qtyProduksi }}</span></div>
                </div>
                <label class="block text-xs font-semibold">DP / pembayaran awal
                    <input v-model.number="form.nominal_dp" type="number" min="0" :max="total" class="field mt-1">
                </label>
                <label v-if="form.nominal_dp > 0" class="block text-xs font-semibold">Metode pembayaran
                    <select v-model="form.metode_bayar" class="field mt-1">
                        <option value="tunai">Tunai</option><option value="transfer_bca">Transfer BCA</option>
                        <option value="transfer_bri">Transfer BRI</option><option value="qris">QRIS</option>
                    </select>
                </label>
                <p v-if="formError" class="text-xs text-red-600">{{ formError }}</p>
                <button type="submit" :disabled="submitting || loading" class="w-full rounded-xl bg-slate-800 px-4 py-3 text-sm font-bold text-white disabled:opacity-50">
                    {{ submitting ? 'Menyimpan...' : 'Simpan Nota & Terbitkan SPK' }}
                </button>
            </aside>
        </form>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowLeft } from 'lucide-vue-next';
import api from '../../services/api';

const router = useRouter();
const today = new Date().toISOString().slice(0, 10);
const loading = ref(true);
const submitting = ref(false);
const formError = ref('');
const catalogs = ref([]);
const tariffs = ref([]);
const loyalty = ref(null);
const customers = ref([]);
let nextKey = 1;
const newItem = () => ({
    key: nextKey++, katalog_id: '', nama_artikel: '', warna_kain: '', qty_bayar: 1, qty_free: 0,
    jumlah_warna: 1, jumlah_sisi: 1, jumlah_screen: 0, diskon_per_pcs: 0, jenis_tinta: '',
    posisi_sablon: '', tarif_opsional_ids: [], mockup: null,
});
const form = reactive({
    nama_pelanggan: '', no_hp: '', tanggal_masuk: today, deadline_selesai: today,
    catatan_order: '', nilai_diskon_nota: 0, tipe_diskon_nota: 'nominal', poin_ditukar: 0,
    referral_no_whatsapp: '', nominal_dp: 0, metode_bayar: 'tunai', items: [newItem()],
});
const optionalTariffs = computed(() => tariffs.value.filter((tariff) => tariff.tipe_aturan === 'pilihan_opsional'));
const selectedCustomer = computed(() => customers.value.find((customer) =>
    customer.nama_pelanggan.trim().toLowerCase() === form.nama_pelanggan.trim().toLowerCase()
));
const pointHolder = computed(() => {
    const referral = form.referral_no_whatsapp.replace(/\D/g, '');
    if (!referral) return selectedCustomer.value;
    return customers.value.find((customer) => String(customer.no_whatsapp || '').replace(/\D/g, '') === referral);
});
const availablePoints = computed(() => Number(pointHolder.value?.saldo_poin || 0));
function lineTotals(item) {
    const catalog = catalogs.value.find((row) => Number(row.id) === Number(item.katalog_id));
    const paid = Number(item.qty_bayar || 0);
    const gross = Number(catalog?.harga_jual || 0) * paid;
    const thresholdExtra = tariffs.value.filter((tariff) => tariff.tipe_aturan === 'melebihi_batas')
        .reduce((sum, tariff) => {
            const name = tariff.nama_aturan.toLowerCase();
            const count = name.includes('warna') ? Math.max(0, Number(item.jumlah_warna || 0) - tariff.batas_gratis)
                : name.includes('sisi') ? Math.max(0, Number(item.jumlah_sisi || 0) - tariff.batas_gratis) : 0;
            return sum + count * paid * Number(tariff.tarif_per_pcs);
        }, 0);
    const optionalExtra = optionalTariffs.value.filter((tariff) => item.tarif_opsional_ids.includes(tariff.id))
        .reduce((sum, tariff) => sum + paid * Number(tariff.tarif_per_pcs), 0);
    const discount = paid * Number(item.diskon_per_pcs || 0);
    return { total: Math.max(0, gross + thresholdExtra + optionalExtra - discount), gross: gross + thresholdExtra + optionalExtra, discount };
}
const subtotal = computed(() => form.items.reduce((sum, item) => sum + lineTotals(item).total, 0));
const orderDiscount = computed(() => Math.min(subtotal.value, form.tipe_diskon_nota === 'persentase'
    ? subtotal.value * Number(form.nilai_diskon_nota || 0) / 100 : Number(form.nilai_diskon_nota || 0)));
const pointDiscount = computed(() => Math.min(Math.max(0, subtotal.value - orderDiscount.value),
    loyalty.value?.is_active ? Number(form.poin_ditukar || 0) * Number(loyalty.value?.nilai_tukar_per_poin || 0) : 0));
const total = computed(() => Math.max(0, subtotal.value - orderDiscount.value - pointDiscount.value));
const qtyBayar = computed(() => form.items.reduce((sum, item) => sum + Number(item.qty_bayar || 0), 0));
const qtyFree = computed(() => form.items.reduce((sum, item) => sum + Number(item.qty_free || 0), 0));
const qtyProduksi = computed(() => qtyBayar.value + qtyFree.value);
const rupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
const catalogTitle = (catalog) => catalog.nama_paket || [
    catalog.kategori?.nama_kategori, catalog.jenis_kain, catalog.model_lengan, catalog.ukuran,
].filter(Boolean).join(' · ');

onMounted(async () => {
    try {
        const [{ data: catalogResponse }, { data: customerResponse }, { data: masterResponse }] = await Promise.all([
            api.get('/katalog'), api.get('/pelanggan'), api.get('/master-data'),
        ]);
        catalogs.value = catalogResponse.data.harga;
        tariffs.value = catalogResponse.data.tarif_tambahan;
        customers.value = customerResponse.data;
        loyalty.value = masterResponse.data.aturan_loyalty;
    } catch (error) {
        formError.value = error.response?.data?.message || 'Katalog dan master data gagal dimuat.';
    } finally {
        loading.value = false;
    }
});

function addItem() {
    form.items.push(newItem());
}

async function submitPesanan() {
    submitting.value = true;
    formError.value = '';
    try {
        if (form.tipe_diskon_nota === 'persentase' && Number(form.nilai_diskon_nota) > 100) {
            throw new Error('Diskon persentase maksimal 100%.');
        }
        let customerId = selectedCustomer.value?.id;
        if (!customerId) {
            const { data } = await api.post('/pelanggan', {
                nama_pelanggan: form.nama_pelanggan, no_whatsapp: form.no_hp || null,
            });
            customerId = data.data.id;
        }
        const body = new FormData();
        const fields = {
            pelanggan_id: customerId, tanggal_masuk: form.tanggal_masuk,
            deadline_selesai: form.deadline_selesai, catatan_order: form.catatan_order,
            nilai_diskon_nota: form.nilai_diskon_nota, tipe_diskon_nota: form.tipe_diskon_nota,
            poin_ditukar: form.poin_ditukar, referral_no_whatsapp: form.referral_no_whatsapp,
            nominal_dp: form.nominal_dp, metode_bayar: form.metode_bayar,
        };
        Object.entries(fields).forEach(([key, value]) => body.append(key, value ?? ''));
        form.items.forEach((item, index) => {
            const values = { ...item, key: undefined, mockup: undefined };
            Object.entries(values).forEach(([key, value]) => {
                if (key === 'tarif_opsional_ids') {
                    value.forEach((id, idIndex) => body.append(`items[${index}][${key}][${idIndex}]`, id));
                } else if (Array.isArray(value)) {
                    value.forEach((entry, entryIndex) => body.append(`items[${index}][${key}][${entryIndex}]`, entry));
                } else {
                    body.append(`items[${index}][${key}]`, value ?? '');
                }
            });
            if (item.mockup) body.append(`items[${index}][mockup]`, item.mockup);
        });
        await api.post('/pesanan', body, { headers: { 'Content-Type': 'multipart/form-data' } });
        router.push('/office/pesanan');
    } catch (error) {
        formError.value = Object.values(error.response?.data?.errors || {}).flat().join(' ')
            || error.response?.data?.message || error.message || 'Gagal menyimpan pesanan.';
    } finally {
        submitting.value = false;
    }
}
</script>

<style scoped>
.field { @apply w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:border-slate-700; }
</style>
