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
                                <option value="XXL">XXL (+Rp 5.000)</option>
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

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full py-3 rounded-xl bg-[#1E293B] hover:bg-[#0F172A] text-white text-xs font-bold transition cursor-pointer disabled:opacity-60"
                    >
                        {{ submitting ? 'Menyimpan...' : 'Simpan Nota & Terbitkan SPK' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { ArrowLeft } from 'lucide-vue-next';
import api from '../../services/api';

const router = useRouter();
const submitting = ref(false);

const form = ref({
    nama_pelanggan: '',
    no_hp: '',
    tanggal_deadline: '',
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
});

const formatRupiah = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

const hargaDasar = computed(() => {
    if (form.value.jenis_layanan === 'maklun') return 25000;
    if (form.value.model_lengan === 'panjang') return 72000;
    return form.value.ukuran === 'XXL' ? 70000 : 65000;
});

const subtotalDasar = computed(() => hargaDasar.value * (form.value.qty || 0));
const biayaEkstraWarna = computed(() => Math.max(0, (form.value.jumlah_warna || 0) - 2) * 3000 * (form.value.qty || 0));
const biayaEkstraSisi = computed(() => Math.max(0, (form.value.jumlah_sisi || 0) - 1) * 5000 * (form.value.qty || 0));
const biayaEfekKhusus = computed(() => (form.value.efek_khusus ? 5000 * (form.value.qty || 0) : 0));
const grandTotal = computed(() => subtotalDasar.value + biayaEkstraWarna.value + biayaEkstraSisi.value + biayaEfekKhusus.value);

async function submitPesanan() {
    submitting.value = true;
    try {
        await api.post('/pesanan', {
            ...form.value,
            is_maklun: form.value.jenis_layanan === 'maklun',
            total_qty: form.value.qty,
            grand_total: grandTotal.value,
            status_pembayaran: form.value.nominal_dp >= grandTotal.value
                ? 'lunas'
                : form.value.nominal_dp > 0
                    ? 'dp'
                    : 'belum_lunas',
        });
        router.push('/office/pesanan');
    } catch (err) {
        alert(err?.response?.data?.message || 'Gagal menyimpan pesanan. Periksa kembali isian form atau validasi backend.');
    } finally {
        submitting.value = false;
    }
}
</script>