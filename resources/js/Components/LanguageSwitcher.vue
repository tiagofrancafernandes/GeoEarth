<script setup>
import { useI18n } from '../composables/useI18n';

const { locale, switchLocale } = useI18n();

const options = [
    { code: 'pt-BR', label: 'PT-BR' },
    { code: 'en', label: 'EN' },
];
</script>

<template>
    <div
        class="inline-flex items-center rounded-xl border border-zinc-800/80 bg-zinc-900/90 p-0.5 shadow-xl backdrop-blur-xl"
        role="group"
        aria-label="Language selector"
    >
        <iconify-icon icon="fa7-solid:language" class="mx-1.5 text-xs text-zinc-400"></iconify-icon>
        <button
            v-for="opt in options"
            :key="opt.code"
            type="button"
            class="rounded-lg px-2 py-1 text-[11px] font-semibold transition-all duration-150"
            :class="[
                {
                    'bg-emerald-600 text-white shadow-xs': locale === opt.code,
                    'text-zinc-400 hover:bg-zinc-800 hover:text-zinc-200': locale !== opt.code,
                },
            ]"
            @click="switchLocale(opt.code)"
        >
            {{ opt.label }}
        </button>
    </div>
</template>
