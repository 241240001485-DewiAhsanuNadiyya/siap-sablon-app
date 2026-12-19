<template>
    <button
        type="button"
        @click="toggleTheme"
        class="w-9 h-9 rounded-full flex items-center justify-center bg-slate-100 dark:bg-dsp-card text-slate-600 dark:text-slate-300 hover:text-dsp-cyan border border-slate-200 dark:border-dsp-border transition cursor-pointer"
        title="Ganti Tema Gelap / Terang"
    >
        <Sun v-if="isDark" class="w-4 h-4 text-dsp-cyan" />
        <Moon v-else class="w-4 h-4" />
    </button>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Sun, Moon } from 'lucide-vue-next';

const isDark = ref(true);

onMounted(() => {
    const saved = localStorage.getItem('dsp-theme');
    isDark.value = saved ? saved === 'dark' : true;
    document.documentElement.classList.toggle('dark', isDark.value);
});

function toggleTheme() {
    isDark.value = !isDark.value;
    localStorage.setItem('dsp-theme', isDark.value ? 'dark' : 'light');
    document.documentElement.classList.toggle('dark', isDark.value);
}
</script>