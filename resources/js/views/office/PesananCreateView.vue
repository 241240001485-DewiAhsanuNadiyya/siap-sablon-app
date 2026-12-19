<template>
    <div class="max-w-4xl">
        <!-- Header & Tombol Kembali -->
        <div class="flex items-center gap-3 mb-6">
            <router-link
                to="/office/pesanan"
                class="p-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-[#18202C] transition"
            >
                <ArrowLeft class="w-4 h-4" />
            </router-link>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#18202C]">Buat Nota & SPK</h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Input pesanan baru untuk menghitung harga otomatis dan menerbitkan SPK
                </p>
            </div>
        </div>

        <form @submit.prevent="submitPesanan" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Kolom Kiri: Form Input -->
            <div class="lg:col-span-2 space-y-5">
                <!-- 1. Data Pelanggan & Deadline -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">1. Data Pelanggan</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">Nama Pelanggan *</label>
                            <input
                                v-model="form.nama_pelanggan"
                                type="text"
                                required
                                placeholder="Contoh: Mas Bagus"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">No. WhatsApp</label>
                            <input
                                v-model="form.no_hp"
                                type="text"
                                placeholder="0812xxxxxxxx"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">Tanggal Deadline *</label>
                            <input
                                v-model="form.tanggal_deadline"
                                type="date"
                                :min="hariIni"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            />
                        </div>
                    </div>
                </div>

                <!-- 2. Spesifikasi Layanan & Sablon -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">2. Spesifikasi Pesanan</h2>

                    <!-- Pilih Jenis Layanan -->
                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="form.jenis_layanan = 'full_order'"
                            class="p-3.5 rounded-xl border text-left transition cursor-pointer"
                            :class="form.jenis_layanan === 'full_order' ? 'border-[#1E293B] bg-[#1E293B] text-white' : 'border-slate-200 bg-white text-[#18202C]'"
                        >
                            <div class="text-xs font-bold">Full Order</div>
                            <div class="text-[11px] opacity-75 mt-0.5">Kaos Combed 30s + Sablon</div>
                        </button>
                        <button
                            type="button"
                            @click="form.jenis_layanan = 'maklun'"
                            class="p-3.5 rounded-xl border text-left transition cursor-pointer"
                            :class="form.jenis_layanan === 'maklun' ? 'border-[#1E293B] bg-[#1E293B] text-white' : 'border-slate-200 bg-white text-[#18202C]'"
                        >
                            <div class="text-xs font-bold">Maklun (Sablon Saja)</div>
                            <div class="text-[11px] opacity-75 mt-0.5">Bahan dari pelanggan</div>
                        </button>
                    </div>

                    <!-- Detail Kaos (khusus Full Order) -->
                    <div v-if="form.jenis_layanan === 'full_order'" class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">Model Lengan</label>
                            <select
                                v-model="form.model_lengan"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            >
                                <option value="pendek">Lengan Pendek</option>
                                <option value="panjang">Lengan Panjang</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">Ukuran Utama</label>
                            <select
                                v-model="form.ukuran"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            >
                                <option value="S">S</option>
                                <option value="M">M</option>
                                <option value="L">L</option>
                                <option value="XL">XL</option>
                                <option value="XXL" :disabled="form.model_lengan === 'panjang'">XXL</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">Jumlah (pcs) *</label>
                            <input
                                v-model.number="form.qty"
                                type="number"
                                min="1"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">Jumlah Warna</label>
                            <input
                                v-model.number="form.jumlah_warna"
                                type="number"
                                min="1"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">Jumlah Sisi Cetak</label>
                            <input
                                v-model.number="form.jumlah_sisi"
                                type="number"
                                min="1"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold text-[#18202C] mb-1.5">Jenis Tinta</label>
                            <select
                                v-model="form.jenis_tinta"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                            >
                                <option value="Plastisol">Plastisol</option>
                                <option value="Rubber">Rubber</option>
                                <option value="Discharge">Discharge</option>
                                <option value="Superwhite">Superwhite</option>
                            </select>
                        </div>
                        <label class="flex items-center gap-2.5 pt-4 cursor-pointer">
                            <input
                                v-model="form.efek_khusus"
                                type="checkbox"
                                class="w-4 h-4 rounded accent-[#1E293B]"
                            />
                            <span class="text-xs font-bold text-[#18202C]">Efek Puff / High Density (+Rp 5.000/pcs)</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#18202C] mb-1.5">Catatan Desain / Ukuran Detail</label>
                        <textarea
                            v-model="form.catatan"
                            rows="2"
                            placeholder="Contoh: Warna kaos hitam, rincian size M:10 L:15 XL:5"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                        ></textarea>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Ringkasan Harga & Pembayaran -->
            <div class="space-y-5">
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 sticky top-20">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Ringkasan Nota</h2>

                    <div class="space-y-2 text-xs border-b border-slate-100 pb-3">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Harga Dasar ({{ form.qty }} × {{ formatRupiah(hargaDasar) }})</span>
                            <span class="font-semibold">{{ formatRupiah(subtotalDasar) }}</span>
                        </div>
                        <div v-if="biayaEkstraWarna > 0" class="flex justify-between">
                            <span class="text-slate-500">Ekstra Warna ({{ Math.max(0, form.jumlah_warna - 2) }})</span>
                            <span class="font-semibold">{{ formatRupiah(biayaEkstraWarna) }}</span>
                        </div>
                        <div v-if="biayaEkstraSisi > 0" class="flex justify-between">
                            <span class="text-slate-500">Ekstra Sisi ({{ Math.max(0, form.jumlah_sisi - 1) }})</span>
                            <span class="font-semibold">{{ formatRupiah(biayaEkstraSisi) }}</span>
                        </div>
                        <div v-if="biayaEfekKhusus > 0" class="flex justify-between">
                            <span class="text-slate-500">Efek Puff / HD</span>
                            <span class="font-semibold">{{ formatRupiah(biayaEfekKhusus) }}</span>
                        </div>
                    </div>

                    <div class="flex justify-between items-center">
                        <span class="text-xs font-bold text-slate-500">Total Tagihan</span>
                        <span class="text-lg font-extrabold text-[#18202C]">{{ formatRupiah(grandTotal) }}</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#18202C] mb-1.5">Nominal DP / Bayar Awal</label>
                        <input
                            v-model.number="form.nominal_dp"
                            type="number"
                            min="0"
                            :max="grandTotal"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs font-bold focus:outline-none focus:border-[#1E293B]"
                        />
                        <div class="flex justify-between text-[11px] text-slate-500 mt-1.5">
                            <span>Sisa Tagihan</span>
                            <span class="font-bold text-[#18202C]">{{ formatRupiah(Math.max(0, grandTotal - (form.nominal_dp || 0))) }}</span>
                        </div>
                    </div>

                    <div v-if="(form.nominal_dp || 0) > 0">
                        <label class="block text-xs font-bold text-[#18202C] mb-1.5">Metode Pembayaran Awal</label>
                        <select
                            v-model="form.metode_bayar"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs focus:outline-none focus:border-[#1E293B]"
                        >
                            <option value="tunai">Tunai</option>
                            <option value="transfer_bca">Transfer BCA</option>
                            <option value="transfer_bri">Transfer BRI</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>

                    <p v-if="formError" class="text-xs text-red-600">{{ formError }}</p>
                    <button
                        type="submit"
                        :disabled="submitting || loadingCatalog || !selectedKatalog"
                        class="w-full py-3 rounded-xl bg-[#1E293B] hover:bg-[#0F172A] text-white text-xs font-bold transition cursor-pointer disabled:opacity-60"
                    >
                        {{ submitting ? 'Menyimpan...' : loadingCatalog ? 'Memuat katalog...' : 'Simpan Nota & Terbitkan SPK' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowLeft } from 'lucide-vue-next';
import api from '../../services/api';

const router = useRouter();
const submitting = ref(false);
const hariIni = new Date().toISOString().slice(0, 10);
const loadingCatalog = ref(true);
const formError = ref('');
const katalogList = ref([]);
const tarifList = ref([]);

const form = ref({
    nama_pelanggan: '',
    no_hp: '',
    tanggal_deadline: hariIni,
    jenis_layanan: 'full_order',
    model_lengan: 'pendek',
    ukuran: 'L',
    qty: 12,
    jumlah_warna: 2,
    jumlah_sisi: 1,
    jenis_tinta: 'Plastisol',
    efek_khusus: false,
    catatan: '',
    nominal_dp: 0,
    metode_bayar: 'tunai',
});

const formatRupiah = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

const selectedKatalog = computed(() => {
    if (form.value.jenis_layanan === 'maklun') {
        return katalogList.value.find((item) => item.kategori?.butuh_kain_ukuran === false) || null;
    }

    return katalogList.value.find((item) =>
        item.kategori?.butuh_kain_ukuran
        && item.model_lengan === form.value.model_lengan
        && item.ukuran === form.value.ukuran
    ) || null;
});

const hargaDasar = computed(() => {
    return Number(selectedKatalog.value?.harga_jual || 0);
});

const subtotalDasar = computed(() => hargaDasar.value * (form.value.qty || 0));
const biayaEkstraWarna = computed(() => {
    const aturan = tarifList.value.find((item) => item.tipe_aturan === 'melebihi_batas' && /warna/i.test(item.nama_aturan));
    return aturan ? Math.max(0, form.value.jumlah_warna - aturan.batas_gratis) * Number(aturan.tarif_per_pcs) * form.value.qty : 0;
});
const biayaEkstraSisi = computed(() => {
    const aturan = tarifList.value.find((item) => item.tipe_aturan === 'melebihi_batas' && /sisi/i.test(item.nama_aturan));
    return aturan ? Math.max(0, form.value.jumlah_sisi - aturan.batas_gratis) * Number(aturan.tarif_per_pcs) * form.value.qty : 0;
});
const biayaEfekKhusus = computed(() => {
    const aturan = tarifList.value.find((item) => item.tipe_aturan === 'pilihan_opsional');
    return form.value.efek_khusus && aturan ? Number(aturan.tarif_per_pcs) * form.value.qty : 0;
});
const grandTotal = computed(() => subtotalDasar.value + biayaEkstraWarna.value + biayaEkstraSisi.value + biayaEfekKhusus.value);

onMounted(async () => {
    try {
        const { data } = await api.get('/katalog');
        katalogList.value = data.data?.harga || [];
        tarifList.value = data.data?.tarif_tambahan || [];
        if (!selectedKatalog.value) {
            formError.value = 'Produk yang dipilih tidak tersedia di katalog.';
        }
    } catch (error) {
        formError.value = error.response?.data?.message || 'Katalog gagal dimuat.';
    } finally {
        loadingCatalog.value = false;
    }
});

async function pastikanPelangganId() {
    const namaDicari = form.value.nama_pelanggan.trim();
    const { data: pelangganResponse } = await api.get('/pelanggan');
    const list = pelangganResponse?.data || [];
    const existing = list.find(
        (pelanggan) => pelanggan.nama_pelanggan.trim().toLowerCase() === namaDicari.toLowerCase()
    );
    if (existing?.id) return existing.id;

    const { data } = await api.post('/pelanggan', {
        nama_pelanggan: namaDicari,
        no_whatsapp: form.value.no_hp.trim() || null,
    });
    return data.data.id;
}

async function submitPesanan() {
    submitting.value = true;
    formError.value = '';
    try {
        const pelangganId = await pastikanPelangganId();
        if (!selectedKatalog.value) throw new Error('Produk yang dipilih tidak tersedia di katalog.');

        await api.post('/pesanan', {
            pelanggan_id: pelangganId,
            tanggal_masuk: hariIni,
            deadline_selesai: form.value.tanggal_deadline,
            catatan_order: form.value.catatan || null,
            nominal_dp: form.value.nominal_dp || 0,
            metode_bayar: form.value.metode_bayar,
            items: [
                {
                    katalog_id: selectedKatalog.value.id,
                    qty: form.value.qty,
                    jumlah_warna: form.value.jumlah_warna,
                    jumlah_sisi: form.value.jumlah_sisi,
                    efek_khusus: form.value.efek_khusus,
                    catatan_sablon: `${form.value.jenis_tinta}. ${form.value.catatan || ''}`.trim(),
                },
            ],
        });

        router.push('/office/pesanan');
    } catch (err) {
        const errors = err?.response?.data?.errors;
        formError.value = errors
            ? Object.values(errors).flat().join(' ')
            : err?.response?.data?.message || err.message || 'Gagal menyimpan pesanan.';
    } finally {
        submitting.value = false;
    }
}
</script>