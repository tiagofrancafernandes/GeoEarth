<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import { useI18n } from '../../composables/useI18n';

const props = defineProps({
    users: {
        type: Array,
        default: () => [],
    },
    roles: {
        type: Array,
        default: () => [],
    },
    permissions: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();

const createForm = useForm({
    name: '',
    email: '',
    password: '',
    roles: ['member'],
    permissions: [],
});

function createUser() {
    createForm.post('/users', {
        preserveScroll: true,
        onSuccess: () => createForm.reset('name', 'email', 'password'),
    });
}

const editingUser = ref(null);
const permForm = useForm({
    roles: [],
    permissions: [],
});

function openEdit(user) {
    editingUser.value = user;
    permForm.roles = [...(user.roles || [])];
    permForm.permissions = [...(user.permissions || [])];
}

function savePermissions() {
    if (!editingUser.value) return;
    permForm.patch(`/users/${editingUser.value.id}/permissions`, {
        preserveScroll: true,
        onSuccess: () => {
            editingUser.value = null;
        },
    });
}

function toggleArrayItem(arr, item) {
    const idx = arr.indexOf(item);
    if (idx === -1) {
        arr.push(item);
    } else {
        arr.splice(idx, 1);
    }
}
</script>

<template>
    <Head :title="t('admin.users.headTitle')" />

    <AdminLayout
        :title="t('admin.users.title')"
        :subtitle="t('admin.users.subtitle')"
        icon="fa7-solid:users-gear"
    >
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left: Create User -->
                <section class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 p-5 shadow-xl lg:col-span-5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                        {{ t('admin.users.createTitle') }}
                    </h2>

                    <form class="mt-4 space-y-3" @submit.prevent="createUser">
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                {{ t('admin.users.nameLabel') }}
                            </label>
                            <input
                                v-model="createForm.name"
                                type="text"
                                required
                                class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-zinc-400">E-mail</label>
                            <input
                                v-model="createForm.email"
                                type="email"
                                required
                                class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100"
                            />
                            <p v-if="createForm.errors.email" class="mt-1 text-[11px] text-rose-400">
                                {{ createForm.errors.email }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                {{ t('admin.users.passwordLabel') }}
                            </label>
                            <input
                                v-model="createForm.password"
                                type="password"
                                required
                                class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                {{ t('admin.users.rolesLabel') }}
                            </label>
                            <div class="flex flex-wrap gap-2">
                                <label
                                    v-for="role in roles"
                                    :key="`create-role-${role}`"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1 text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="createForm.roles.includes(role)"
                                        @change="toggleArrayItem(createForm.roles, role)"
                                    />
                                    {{ role }}
                                </label>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="w-full rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 disabled:opacity-50"
                        >
                            {{ t('admin.users.createBtn') }}
                        </button>
                    </form>
                </section>

                <!-- Right: Users List -->
                <section class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 shadow-xl lg:col-span-7">
                    <div class="border-b border-zinc-800/80 px-5 py-4">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                            {{ t('admin.users.registeredTitle', { count: users.length }) }}
                        </h2>
                    </div>

                    <div class="divide-y divide-zinc-800/70">
                        <div
                            v-for="u in users"
                            :key="u.id"
                            class="flex items-center justify-between gap-3 px-5 py-3.5 text-xs"
                        >
                            <div class="min-w-0">
                                <div class="font-semibold text-white">{{ u.name }}</div>
                                <div class="text-[11px] text-zinc-400">{{ u.email }}</div>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <span
                                        v-for="r in u.roles"
                                        :key="`${u.id}-r-${r}`"
                                        class="rounded bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-300"
                                    >
                                        {{ r }}
                                    </span>
                                    <span
                                        v-for="p in u.permissions"
                                        :key="`${u.id}-p-${p}`"
                                        class="rounded bg-zinc-800 px-1.5 py-0.5 text-[10px] text-zinc-300"
                                    >
                                        {{ p }}
                                    </span>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1 text-[11px] font-semibold text-zinc-200 hover:border-emerald-500/40 hover:text-emerald-300"
                                @click="openEdit(u)"
                            >
                                {{ t('admin.users.permissionsBtn') }}
                            </button>
                        </div>
                    </div>
                </section>
            </div>

        <!-- Edit Permissions Modal -->
        <div
            v-if="editingUser"
            class="fixed inset-0 z-40 flex items-center justify-center bg-zinc-950/80 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-lg rounded-2xl border border-zinc-800 bg-zinc-900 p-5 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">
                        {{ editingUser.name }} —
                        {{ t('admin.users.rolesAndPermissions') }}
                    </h3>
                    <button type="button" class="text-zinc-400 hover:text-zinc-200" @click="editingUser = null">
                        <iconify-icon icon="fa7-solid:xmark" class="text-sm"></iconify-icon>
                    </button>
                </div>

                <form class="mt-4 space-y-4" @submit.prevent="savePermissions">
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold uppercase text-zinc-400">Roles</label>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="role in roles"
                                :key="`edit-role-${role}`"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1 text-xs"
                            >
                                <input
                                    type="checkbox"
                                    :checked="permForm.roles.includes(role)"
                                    @change="toggleArrayItem(permForm.roles, role)"
                                />
                                {{ role }}
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold uppercase text-zinc-400">
                            {{ t('admin.users.directPermissions') }}
                        </label>
                        <div class="grid max-h-56 grid-cols-1 gap-1.5 overflow-y-auto sm:grid-cols-2">
                            <label
                                v-for="perm in permissions"
                                :key="`edit-perm-${perm}`"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1 text-[11px]"
                            >
                                <input
                                    type="checkbox"
                                    :checked="permForm.permissions.includes(perm)"
                                    @change="toggleArrayItem(permForm.permissions, perm)"
                                />
                                {{ perm }}
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="rounded-lg border border-zinc-700 px-3 py-1.5 text-xs font-semibold text-zinc-300 hover:bg-zinc-800"
                            @click="editingUser = null"
                        >
                            {{ t('admin.users.cancel') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="permForm.processing"
                            class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                        >
                            {{ t('admin.users.save') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
