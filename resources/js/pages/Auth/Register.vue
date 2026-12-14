<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import LanguageSwitcher from '../../Components/LanguageSwitcher.vue';
import { useI18n } from '../../composables/useI18n';

const { locale } = useI18n();

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    extra_workspace_name: '',
});

function submit() {
    form.post('/register');
}
</script>

<template>
    <Head :title="locale === 'pt-BR' ? 'Criar Conta' : 'Register'" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-zinc-950 px-4 py-8 text-zinc-100">
        <div class="mb-4 flex w-full max-w-md items-center justify-between">
            <Link
                href="/login"
                class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-400 hover:text-emerald-300"
            >
                <iconify-icon icon="fa7-solid:arrow-left" class="text-[11px]"></iconify-icon>
                {{ locale === 'pt-BR' ? 'Voltar ao Login' : 'Back to Login' }}
            </Link>
            <LanguageSwitcher />
        </div>

        <div
            class="w-full max-w-md rounded-2xl border border-zinc-800/80 bg-zinc-900/80 p-6 shadow-2xl backdrop-blur-xl"
        >
            <h1 class="text-sm font-bold text-white">
                {{ locale === 'pt-BR' ? 'Criar Nova Conta' : 'Create Account' }}
            </h1>
            <p class="mt-1 text-[11px] text-zinc-400">
                {{
                    locale === 'pt-BR'
                        ? 'Um workspace pessoal padrão (slug do seu nome + código aleatório) será criado automaticamente.'
                        : 'A default personal workspace (slug of your name + random suffix) will be created automatically.'
                }}
            </p>

            <form class="mt-5 space-y-3.5" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                        {{ locale === 'pt-BR' ? 'Nome completo' : 'Full name' }}
                    </label>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-[11px] text-rose-400">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-[11px] font-medium text-zinc-400">E-mail</label>
                    <input
                        v-model="form.email"
                        type="email"
                        required
                        class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-[11px] text-rose-400">{{ form.errors.email }}</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                            {{ locale === 'pt-BR' ? 'Senha' : 'Password' }}
                        </label>
                        <input
                            v-model="form.password"
                            type="password"
                            required
                            class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                            {{ locale === 'pt-BR' ? 'Confirmar senha' : 'Confirm password' }}
                        </label>
                        <input
                            v-model="form.password_confirmation"
                            type="password"
                            required
                            class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                        />
                    </div>
                </div>
                <p v-if="form.errors.password" class="text-[11px] text-rose-400">{{ form.errors.password }}</p>

                <div>
                    <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                        {{ locale === 'pt-BR' ? 'Workspace extra (opcional)' : 'Extra workspace name (optional)' }}
                    </label>
                    <input
                        v-model="form.extra_workspace_name"
                        type="text"
                        :placeholder="locale === 'pt-BR' ? 'Ex: Projeto Sul' : 'e.g. South Project'"
                        class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-zinc-100 placeholder-zinc-600 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-500 disabled:opacity-50"
                >
                    {{ locale === 'pt-BR' ? 'Criar Conta e Entrar' : 'Create Account' }}
                </button>
            </form>
        </div>
    </div>
</template>
