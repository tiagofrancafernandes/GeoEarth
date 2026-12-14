<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import LanguageSwitcher from '../../Components/LanguageSwitcher.vue';
import { useI18n } from '../../composables/useI18n';

const { locale } = useI18n();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function fillDemo(email) {
    form.email = email;
    form.password = 'password';
}

function submit() {
    form.post('/login');
}
</script>

<template>
    <Head :title="locale === 'pt-BR' ? 'Entrar' : 'Sign In'" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-zinc-950 px-4 py-8 text-zinc-100">
        <div class="mb-4 flex w-full max-w-md items-center justify-between">
            <Link
                href="/"
                class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-400 hover:text-emerald-300"
            >
                <iconify-icon icon="fa7-solid:arrow-left" class="text-[11px]"></iconify-icon>
                {{ locale === 'pt-BR' ? 'Voltar ao Mapa' : 'Back to Map' }}
            </Link>
            <LanguageSwitcher />
        </div>

        <div
            class="w-full max-w-md rounded-2xl border border-zinc-800/80 bg-zinc-900/80 p-6 shadow-2xl backdrop-blur-xl"
        >
            <div class="flex items-center gap-2.5">
                <div
                    class="flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-400"
                >
                    <iconify-icon icon="fa7-solid:earth-americas" class="text-lg"></iconify-icon>
                </div>
                <div>
                    <h1 class="text-sm font-bold text-white">GeoEarth</h1>
                    <p class="text-[11px] text-zinc-400">
                        {{
                            locale === 'pt-BR'
                                ? 'Acesse seu workspace para gerenciar camadas'
                                : 'Sign in to manage your workspace layers'
                        }}
                    </p>
                </div>
            </div>

            <!-- Demo Users Quick-Fill Box -->
            <div class="mt-5 rounded-xl border border-emerald-500/25 bg-emerald-500/5 p-3.5">
                <div class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-emerald-300">
                    <iconify-icon icon="fa7-solid:flask" class="text-xs"></iconify-icon>
                    {{ locale === 'pt-BR' ? 'Acessos Demo (preenchimento rápido)' : 'Demo Accounts (quick fill)' }}
                </div>
                <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <button
                        type="button"
                        class="flex flex-col items-start rounded-lg border border-zinc-800 bg-zinc-950/80 px-3 py-2 text-left transition hover:border-emerald-500/50 hover:bg-zinc-900"
                        @click="fillDemo('user1@demo.com')"
                    >
                        <span class="text-xs font-semibold text-white">user1@demo.com</span>
                        <span class="mt-0.5 text-[10px] text-zinc-400">Owner: demo01 • Editor: demo02</span>
                    </button>
                    <button
                        type="button"
                        class="flex flex-col items-start rounded-lg border border-zinc-800 bg-zinc-950/80 px-3 py-2 text-left transition hover:border-emerald-500/50 hover:bg-zinc-900"
                        @click="fillDemo('user2@demo.com')"
                    >
                        <span class="text-xs font-semibold text-white">user2@demo.com</span>
                        <span class="mt-0.5 text-[10px] text-zinc-400">Owner: demo02 • Viewer: demo01</span>
                    </button>
                </div>
            </div>

            <form class="mt-5 space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-[11px] font-medium text-zinc-400">E-mail</label>
                    <input
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="email"
                        class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-[11px] text-rose-400">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                        {{ locale === 'pt-BR' ? 'Senha' : 'Password' }}
                    </label>
                    <input
                        v-model="form.password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                    />
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-xs text-zinc-400">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="h-3.5 w-3.5 rounded border-zinc-700 bg-zinc-900 text-emerald-500 focus:ring-emerald-500/50"
                    />
                    {{ locale === 'pt-BR' ? 'Manter conectado' : 'Remember me' }}
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-500 disabled:opacity-50"
                >
                    {{ locale === 'pt-BR' ? 'Entrar' : 'Sign In' }}
                </button>
            </form>

            <p class="mt-5 text-center text-xs text-zinc-400">
                {{ locale === 'pt-BR' ? 'Não tem conta?' : "Don't have an account?" }}
                <Link href="/register" class="font-semibold text-emerald-400 hover:text-emerald-300">
                    {{ locale === 'pt-BR' ? 'Criar conta' : 'Register' }}
                </Link>
            </p>
        </div>
    </div>
</template>
