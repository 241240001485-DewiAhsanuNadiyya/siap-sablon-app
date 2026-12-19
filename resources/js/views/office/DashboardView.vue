<template>
    <div>
        <!-- Sapaan Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-extrabold text-dsp-ink tracking-tight">
                    Halo, {{ authStore.user?.name?.split(' ')[0] || 'Owner' }}
                </h1>
                <p class="text-xs sm:text-sm text-dsp-muted">
                    Ringkasan workshop December Screen Printing Anda
                </p>
            </div>
            <router-link
                to="/office/pesanan/buat"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-dsp-primary hover:bg-dsp-primaryHover text-white font-semibold text-xs shadow-xs transition"
            >
                <Plus class="w-4 h-4" />
                <span>Buat Nota & SPK</span>
            </router-link>
        </div>

        <div class="text-[11px] font-bold uppercase tracking-wider text-dsp-muted mb-3">
            Overview • Bulan Ini
        </div>

        <!-- 3 Kartu Metrik Utama -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white border border-dsp-border rounded-2xl p-5">
                <div class="text-xs font-medium text-dsp-muted mb-1.5">Omzet Bulan Ini</div>
                <div class="text-2xl font-extrabold text-dsp-ink">{{ formatRupiah(summary.omzet) }}</div>
                <div class="text-[11px] text-dsp-muted mt-1.5">Pemasukan pesanan aktif</div>
            </div>

            <div v-if="errorMsg" class="bg-red-50 border border-red-200 rounded-2xl p-4 text-sm text-red-700 mb-6">
                {{ errorMsg }}
            </div>

            <div class="bg-white border border-dsp-border rounded-2xl p-5">
                <div class="text-xs font-medium text-dsp-muted mb-1.5">Pesanan Aktif</div>
                <div class="text-2xl font-extrabold text-dsp-ink">{{ summary.spkAktif }}</div>
                <div class="text-[11px] text-dsp-muted mt-1.5">Sedang dalam antrean produksi</div>
            </div>

            <div class="bg-white border border-dsp-border rounded-2xl p-5">
                <div class="text-xs font-medium text-dsp-muted mb-1.5">Estimasi Laba Bersih</div>
                <div class="text-2xl font-extrabold text-dsp-ink">{{ formatRupiah(summary.labaBersih) }}</div>
                <div class="text-[11px] text-dsp-muted mt-1.5">Selisih omzet terhadap realisasi HPP</div>
            </div>
        </div>

        <!-- Akses Cepat (Seperti Referensi) -->
        <div class="mb-6">
            <div class="text-[11px] font-bold uppercase tracking-wider text-dsp-muted mb-3">Akses Cepat</div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <router-link
                    to="/office/pesanan/buat"
                    class="bg-white border border-dsp-border hover:border-dsp-primary rounded-2xl p-4 flex items-center gap-2.5 text-xs font-bold text-dsp-ink transition"
                >
                    <span class="w-2 h-2 rounded-full bg-dsp-primary"></span>
                    <span>Buat Nota</span>
                </router-link>
                <router-link
                    to="/office/keuangan"
                    class="bg-white border border-dsp-border hover:border-dsp-primary rounded-2xl p-4 flex items-center gap-2.5 text-xs font-bold text-dsp-ink transition"
                >
                    <Calculator class="w-4 h-4 text-dsp-muted" />
                    <span>Kalkulator HPP</span>
                </router-link>
                <router-link
                    to="/office/laporan"
                    class="bg-white border border-dsp-border hover:border-dsp-primary rounded-2xl p-4 flex items-center gap-2.5 text-xs font-bold text-dsp-ink transition"
                >
                    <Scale class="w-4 h-4 text-dsp-muted" />
                    <span>HPP Balancing</span>
                </router-link>
                <router-link
                    to="/workshop/spk"
                    class="bg-white border border-dsp-border hover:border-dsp-primary rounded-2xl p-4 flex items-center gap-2.5 text-xs font-bold text-dsp-ink transition"
                >
                    <Wrench class="w-4 h-4 text-dsp-muted" />
                    <span>Antrean Bengkel</span>
                </router-link>
            </div>
        </div>

        <!-- Daftar Pesanan Terbaru & Mutasi Kas -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 bg-white border border-dsp-border rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-dsp-border flex items-center justify-between">
                    <h2 class="font-bold text-sm text-dsp-ink">Pesanan & SPK Terbaru</h2>
                    <router-link to="/office/pesanan" class="text-xs font-semibold text-dsp-muted hover:text-dsp-ink">
                        Lihat Semua →
                    </router-link>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="bg-dsp-bg text-[11px] font-bold uppercase text-dsp-muted border-b border-dsp-border">
                                <th class="py-3 px-4">No. SPK</th>
                                <th class="py-3 px-4">Pelanggan</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dsp-border">
                            <tr v-if="!orders.length">
                                <td colspan="4" class="py-8 text-center text-xs text-dsp-muted">
                                    Belum ada data pesanan aktif.
                                </td>
                            </tr>
                            <tr v-for="o in orders" :key="o.id" class="hover:bg-dsp-bg/60">
                                <td class="py-3 px-4 font-bold text-dsp-ink text-xs">{{ o.kode_nota || `#SB-${o.id}` }}</td>
                                <td class="py-3 px-4 font-medium text-dsp-ink">{{ o.pelanggan?.nama_pelanggan || 'Pelanggan' }}</td>
                                <td class="py-3 px-4">
                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-md bg-dsp-card text-dsp-ink uppercase">
                                        {{ o.status_pesanan || 'diproses' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-dsp-ink">{{ formatRupiah(o.total_tagihan) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-4 bg-white border border-dsp-border rounded-2xl p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-sm text-dsp-ink">Mutasi Kas Terakhir</h2>
                    <router-link to="/office/keuangan" class="text-xs font-semibold text-dsp-muted hover:text-dsp-ink">
                        Detail
                    </router-link>
                </div>
                <div v-if="!cashflows.length" class="py-8 text-center text-xs text-dsp-muted">
                    Belum ada mutasi kas tercatat.
                </div>
                <ul v-else class="space-y-3">
                    <li
                        v-for="c in cashflows"
                        :key="c.id"
                        class="flex items-center justify-between gap-2 text-xs py-2 border-b border-dsp-border last:border-none"
                    >
                        <span class="truncate font-medium text-dsp-ink">{{ c.keterangan }}</span>
                        <span
                            class="px-2 py-0.5 rounded font-bold shrink-0"
                            :class="c.jenis_kas === 'masuk' ? 'bg-dsp-card text-dsp-ink' : 'bg-dsp-primary text-white'"
                        >
                            {{ c.jenis_kas === 'masuk' ? '+' : '-' }}{{ formatRupiah(c.nominal) }}
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Plus, Calculator, Scale, Wrench } from 'lucide-vue-next';
import api from '../../services/api';
import { useAuthStore } from '../../stores/auth';

const authStore = useAuthStore();
const summary = ref({ omzet: 0, spkAktif: 0, labaBersih: 0 });
const orders = ref([]);
const cashflows = ref([]);
const errorMsg = ref('');

const formatRupiah = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(n || 0));

onMounted(async () => {
    const [dRes, oRes] = await Promise.allSettled([api.get('/dashboard'), api.get('/pesanan')]);
    if (dRes.status === 'rejected' || oRes.status === 'rejected') {
        errorMsg.value = 'Sebagian ringkasan dashboard gagal dimuat. Coba muat ulang halaman.';
    }
    if (dRes.status === 'fulfilled') {
        const d = dRes.value.data?.data || dRes.value.data || {};
        summary.value = {
            omzet: d.omzet_bulan_ini ?? d.total_pemasukan ?? 0,
            spkAktif: d.spk_aktif ?? d.pesanan_aktif ?? 0,
            labaBersih: d.laba_bersih ?? d.saldo_kas ?? 0,
        };
        cashflows.value = d.mutasi_terbaru || [];
    }
    if (oRes.status === 'fulfilled') {
        const list = oRes.value.data?.data || oRes.value.data || [];
        orders.value = Array.isArray(list) ? list.slice(0, 6) : [];
    }
});
</script>