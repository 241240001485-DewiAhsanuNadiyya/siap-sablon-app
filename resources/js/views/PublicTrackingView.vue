<template>
    <main class="mx-auto min-h-screen max-w-3xl space-y-5 bg-slate-50 px-4 py-10">
        <h1 class="text-2xl font-extrabold">Pelacakan Pesanan</h1>
        <p v-if="loading" class="text-sm text-slate-500">Memuat status pesanan...</p>
        <p v-else-if="errorMsg" class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ errorMsg }}</p>
        <template v-else-if="order">
            <section class="space-y-2 rounded-2xl border bg-white p-5">
                <div class="text-sm text-slate-500">Nota {{ order.kode_nota }}</div>
                <h2 class="text-lg font-bold">{{ order.pelanggan }}</h2>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div>Status produksi <b class="block">{{ order.status_pesanan }}</b></div>
                    <div>Status pembayaran <b class="block">{{ order.status_pembayaran }}</b></div>
                    <div>Total tagihan <b class="block">{{ rupiah(order.total_tagihan) }}</b></div>
                    <div>Sudah dibayar <b class="block">{{ rupiah(order.total_terbayar) }}</b></div>
                    <div>Sisa tagihan <b class="block">{{ rupiah(order.sisa_tagihan) }}</b></div>
                    <div>Poin dari nota ini <b class="block">{{ order.poin_pesanan }} <span v-if="order.poin_kadaluarsa_pada">· berlaku sampai {{ formatDate(order.poin_kadaluarsa_pada) }}</span></b></div>
                    <div class="col-span-2 border-t pt-2">Saldo poin aktif <b>{{ order.saldo_poin_aktif }} poin</b> · nilai potongan {{ rupiah(order.nilai_tukar_saldo_poin) }}</div>
                </div>
            </section>
            <section class="space-y-2 rounded-2xl border bg-white p-5">
                <h2 class="font-bold">Artikel pesanan</h2>
                <div v-for="(item, index) in order.items" :key="index" class="flex justify-between border-t py-2 text-sm">
                    <span>{{ item.nama_artikel || `Artikel ${index + 1}` }}</span>
                    <span>{{ item.qty_bayar }} dibayar + {{ item.qty_free }} bonus = {{ item.qty_produksi }} pcs</span>
                </div>
            </section>
            <section v-for="spk in order.produksi" :key="spk.id" class="space-y-3 rounded-2xl border bg-white p-5">
                <div class="flex justify-between gap-2"><h3 class="font-bold">{{ spk.nomor_spk }} · {{ spk.nama_artikel || 'Artikel' }}</h3><span class="text-xs">{{ spk.progres_persen }}%</span></div>
                <div class="h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-slate-800" :style="{ width: `${spk.progres_persen || 0}%` }"></div></div>
                <ul class="space-y-2 text-sm">
                    <li v-for="(stage, index) in spk.tahapan" :key="index" class="flex justify-between border-t pt-2">
                        <span>{{ stage.label }}</span>
                        <b>{{ stage.status }}</b>
                    </li>
                </ul>
            </section>
        </template>
    </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '../services/api';

const route = useRoute();
const order = ref(null);
const loading = ref(true);
const errorMsg = ref('');
const rupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
const formatDate = (value) => value ? new Date(value).toLocaleDateString('id-ID') : '-';
onMounted(async () => {
    try {
        const { data } = await api.get(`/p/${encodeURIComponent(route.params.token)}`);
        order.value = data;
    } catch (error) {
        errorMsg.value = error.response?.data?.message || 'Pesanan tidak dapat ditemukan.';
    } finally {
        loading.value = false;
    }
});
</script>
