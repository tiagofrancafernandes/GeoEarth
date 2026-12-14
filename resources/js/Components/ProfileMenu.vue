<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from '../composables/useI18n';

const { t } = useI18n();
const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const canManageUsers = computed(() =>
    (authUser.value?.roles || []).includes('super-admin')
);

const isProfileOpen = ref(false);
const isPasswordModalOpen = ref(false);
const profileDropdownRef = ref(null);

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function openPasswordModal() {
    isProfileOpen.value = false;
    passwordForm.reset();
    passwordForm.clearErrors();
    isPasswordModalOpen.value = true;
}

function submitPassword() {
    passwordForm.patch('/profile/password', {
        preserveScroll: true,
        onSuccess: () => {
            isPasswordModalOpen.value = false;
            passwordForm.reset();
        },
    });
}

function logout() {
    isProfileOpen.value = false;
    router.post('/logout');
}

function onClickOutside(event) {
    if (profileDropdownRef.value && !profileDropdownRef.value.contains(event.target)) {
        isProfileOpen.value = false;
    }
}

onMounted(() => {
    window.addEventListener('click', onClickOutside);
});

onBeforeUnmount(() => {
    window.removeEventListener('click', onClickOutside);
});
</script>

<template>
    <div v-if="authUser" ref="profileDropdownRef" class="relative">
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-xl border border-zinc-800/80 bg-zinc-900/90 px-2.5 py-1.5 text-xs font-semibold text-zinc-100 shadow-xl backdrop-blur-xl transition hover:border-zinc-700 hover:bg-zinc-800"
            @click="isProfileOpen = !isProfileOpen"
        >
            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-500/20 text-[10px] font-bold text-emerald-300">
                {{ authUser.name.charAt(0).toUpperCase() }}
            </span>
            <span class="hidden max-w-28 truncate sm:inline">{{ authUser.name }}</span>
            <iconify-icon icon="fa7-solid:chevron-down" class="text-[10px] text-zinc-400"></iconify-icon>
        </button>

        <div
            v-if="isProfileOpen"
            class="absolute right-0 top-full z-40 mt-1.5 w-56 overflow-hidden rounded-xl border border-zinc-800 bg-zinc-900/95 shadow-2xl backdrop-blur-xl"
        >
            <div class="border-b border-zinc-800/80 px-3.5 py-2.5">
                <div class="truncate text-xs font-semibold text-white">{{ authUser.name }}</div>
                <div class="truncate text-[11px] text-zinc-400">{{ authUser.email }}</div>
            </div>

            <div class="p-1">
                <Link
                    href="/layer-config"
                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-zinc-200 transition hover:bg-zinc-800"
                    @click="isProfileOpen = false"
                >
                    <iconify-icon icon="fa7-solid:folder-tree" class="text-xs text-emerald-400"></iconify-icon>
                    {{ t('workspaces.layerConfig') }}
                </Link>

                <Link
                    href="/workspaces"
                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-zinc-200 transition hover:bg-zinc-800"
                    @click="isProfileOpen = false"
                >
                    <iconify-icon icon="fa7-solid:cubes" class="text-xs text-sky-400"></iconify-icon>
                    Workspaces
                </Link>

                <Link
                    v-if="canManageUsers"
                    href="/users"
                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-zinc-200 transition hover:bg-zinc-800"
                    @click="isProfileOpen = false"
                >
                    <iconify-icon icon="fa7-solid:users-gear" class="text-xs text-amber-400"></iconify-icon>
                    {{ t('profile.navUsers') }}
                </Link>

                <button
                    type="button"
                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-zinc-200 transition hover:bg-zinc-800"
                    @click="openPasswordModal"
                >
                    <iconify-icon icon="fa7-solid:key" class="text-xs text-emerald-400"></iconify-icon>
                    {{ t('profile.changePassword') }}
                </button>

                <button
                    type="button"
                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium text-rose-300 transition hover:bg-rose-500/10"
                    @click="logout"
                >
                    <iconify-icon icon="fa7-solid:right-from-bracket" class="text-xs"></iconify-icon>
                    {{ t('profile.logout') }}
                </button>
            </div>
        </div>

        <Teleport to="body">
            <div
                v-if="isPasswordModalOpen"
                class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/80 p-4 backdrop-blur-sm"
                @click.self="isPasswordModalOpen = false"
            >
                <div class="w-full max-w-sm rounded-2xl border border-zinc-800 bg-zinc-900 p-5 shadow-2xl">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-white">
                            {{ t('profile.modalTitle') }}
                        </h3>
                        <button type="button" class="text-zinc-400 hover:text-zinc-200" @click="isPasswordModalOpen = false">
                            <iconify-icon icon="fa7-solid:xmark" class="text-sm"></iconify-icon>
                        </button>
                    </div>

                    <form class="mt-4 space-y-3" @submit.prevent="submitPassword">
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                {{ t('profile.currentPassword') }}
                            </label>
                            <input
                                v-model="passwordForm.current_password"
                                type="password"
                                required
                                class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                            />
                            <p v-if="passwordForm.errors.current_password" class="mt-1 text-[11px] text-rose-400">
                                {{ passwordForm.errors.current_password }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                {{ t('profile.newPassword') }}
                            </label>
                            <input
                                v-model="passwordForm.password"
                                type="password"
                                required
                                class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                            />
                            <p v-if="passwordForm.errors.password" class="mt-1 text-[11px] text-rose-400">
                                {{ passwordForm.errors.password }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                {{ t('profile.confirmPassword') }}
                            </label>
                            <input
                                v-model="passwordForm.password_confirmation"
                                type="password"
                                required
                                class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                            />
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                class="rounded-lg border border-zinc-700 px-3 py-1.5 text-xs font-semibold text-zinc-300 hover:bg-zinc-800"
                                @click="isPasswordModalOpen = false"
                            >
                                {{ t('layers.cancel') }}
                            </button>
                            <button
                                type="submit"
                                :disabled="passwordForm.processing"
                                class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 disabled:opacity-50"
                            >
                                {{ t('profile.savePassword') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
