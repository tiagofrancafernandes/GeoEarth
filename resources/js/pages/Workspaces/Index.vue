<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import ConfirmModal from '../../Components/ConfirmModal.vue';
import LanguageSwitcher from '../../Components/LanguageSwitcher.vue';
import WorkspaceSwitcher from '../../Components/WorkspaceSwitcher.vue';
import { useI18n } from '../../composables/useI18n';
import { useToast } from '../../composables/useToast';

const props = defineProps({
    workspaces: {
        type: Array,
        default: () => [],
    },
    currentWorkspace: {
        type: Object,
        default: null,
    },
    members: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();
const toast = useToast();
const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const currentRole = computed(() => page.props.auth?.currentWorkspaceRole);
const isOwner = computed(
    () =>
        currentRole.value === 'owner' ||
        (authUser.value?.roles || []).includes('super-admin')
);

const createForm = useForm({
    name: '',
});

function createWorkspace() {
    createForm.post('/workspaces', {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
}

function switchWorkspace(id) {
    router.post(`/workspaces/${id}/switch`, {}, { preserveScroll: true });
}

const copiedState = ref({ id: null, type: null });

async function copyWorkspaceId(ws) {
    try {
        await navigator.clipboard.writeText(String(ws.id));
        copiedState.value = { id: ws.id, type: 'id' };
        toast.success(t('workspaces.copiedIdToast', { id: ws.id }), 2500);
        setTimeout(() => {
            copiedState.value = { id: null, type: null };
        }, 1800);
    } catch {
        // Ignore clipboard errors
    }
}

async function copyWorkspaceHomeUrl(ws) {
    const homeUrl = `${window.location.origin}/?workspace=${encodeURIComponent(ws.slug)}`;
    try {
        await navigator.clipboard.writeText(homeUrl);
        copiedState.value = { id: ws.id, type: 'url' };
        toast.success(t('workspaces.copiedUrlToast'), 2500);
        setTimeout(() => {
            copiedState.value = { id: null, type: null };
        }, 1800);
    } catch {
        // Ignore clipboard errors
    }
}

const inviteForm = useForm({
    email: '',
    role: 'viewer',
});

function inviteMember() {
    if (!props.currentWorkspace) return;
    inviteForm.post(`/workspaces/${props.currentWorkspace.id}/members`, {
        preserveScroll: true,
        onSuccess: () => inviteForm.reset('email'),
    });
}

function updateRole(member, role) {
    if (!props.currentWorkspace) return;
    router.patch(
        `/workspaces/${props.currentWorkspace.id}/members/${member.id}`,
        { role },
        { preserveScroll: true }
    );
}

const confirmState = ref({
    open: false,
    title: '',
    message: '',
    variant: 'danger',
    processing: false,
    onConfirm: null,
});

function removeMember(member) {
    if (!props.currentWorkspace) return;
    confirmState.value = {
        open: true,
        title: t('workspaces.removeMemberTitle'),
        message: t('workspaces.removeMemberMsg', { name: member.name }),
        variant: 'danger',
        processing: false,
        onConfirm: () => {
            confirmState.value.processing = true;
            router.delete(`/workspaces/${props.currentWorkspace.id}/members/${member.id}`, {
                preserveScroll: true,
                onFinish: () => {
                    confirmState.value.processing = false;
                    confirmState.value.open = false;
                },
            });
        },
    };
}

const transferUserId = ref('');

function transferOwnership() {
    if (!props.currentWorkspace || !transferUserId.value) return;
    const target = props.members.find((m) => String(m.id) === String(transferUserId.value));
    confirmState.value = {
        open: true,
        title: t('workspaces.transferConfirmTitle'),
        message: t('workspaces.transferConfirmMsg', {
            ws: props.currentWorkspace.name,
            user: target?.name || '',
        }),
        variant: 'warning',
        processing: false,
        onConfirm: () => {
            confirmState.value.processing = true;
            router.post(
                `/workspaces/${props.currentWorkspace.id}/transfer-ownership`,
                { user_id: Number(transferUserId.value) },
                {
                    preserveScroll: true,
                    onFinish: () => {
                        confirmState.value.processing = false;
                        confirmState.value.open = false;
                        transferUserId.value = '';
                    },
                }
            );
        },
    };
}
</script>

<template>
    <Head :title="t('workspaces.headTitle')" />

    <div class="min-h-screen bg-zinc-950 text-zinc-100">
        <header class="sticky top-0 z-20 border-b border-zinc-800/80 bg-zinc-950/90 backdrop-blur-xl">
            <div class="mx-auto flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-400">
                        <iconify-icon icon="fa7-solid:cubes" class="text-base"></iconify-icon>
                    </div>
                    <div>
                        <h1 class="text-sm font-bold text-white">Workspaces</h1>
                        <p class="text-[11px] text-zinc-400">
                            {{ t('workspaces.subtitle') }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <WorkspaceSwitcher />
                    <LanguageSwitcher />
                    <Link
                        href="/layer-config"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-700 bg-zinc-800 px-3 py-1.5 text-xs font-semibold text-zinc-100 transition hover:bg-zinc-700"
                    >
                        <iconify-icon icon="fa7-solid:folder-tree" class="text-xs text-emerald-400"></iconify-icon>
                        {{ t('workspaces.layerConfig') }}
                    </Link>
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500"
                    >
                        <iconify-icon icon="fa7-solid:earth-americas" class="text-xs"></iconify-icon>
                        {{ t('workspaces.openMap') }}
                    </Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left: Create & List Workspaces -->
                <div class="space-y-6 lg:col-span-5">
                    <section class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 p-5 shadow-xl">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                            {{ t('workspaces.newWorkspace') }}
                        </h2>
                        <form class="mt-3 flex gap-2" @submit.prevent="createWorkspace">
                            <input
                                v-model="createForm.name"
                                type="text"
                                required
                                :placeholder="t('workspaces.namePlaceholder')"
                                class="min-w-0 flex-1 rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-1.5 text-xs text-zinc-100 placeholder-zinc-600 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                            />
                            <button
                                type="submit"
                                :disabled="createForm.processing"
                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500 disabled:opacity-50"
                            >
                                {{ t('workspaces.createBtn') }}
                            </button>
                        </form>
                    </section>

                    <section class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 p-5 shadow-xl">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                            {{ t('workspaces.myWorkspaces') }}
                        </h2>
                        <div class="mt-3 space-y-2">
                            <div
                                v-for="ws in workspaces"
                                :key="ws.id"
                                class="group flex items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-xs transition"
                                :class="[
                                    {
                                        'border-emerald-500/50 bg-emerald-500/10': currentWorkspace?.id === ws.id,
                                        'border-zinc-800 bg-zinc-950/50 hover:border-zinc-700': currentWorkspace?.id !== ws.id,
                                    },
                                ]"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="truncate font-semibold text-white">{{ ws.name }}</span>
                                        <span class="rounded bg-zinc-800 px-1.5 py-0.5 text-[10px] font-bold uppercase text-zinc-300">
                                            {{ ws.pivot?.role }}
                                        </span>
                                    </div>
                                    <div class="mt-0.5 font-mono text-[10px] text-zinc-500">
                                        #{{ ws.id }} • {{ ws.slug }}
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="hidden items-center gap-1 rounded-md border border-zinc-700/80 bg-zinc-800/90 px-1.5 py-0.5 text-[10px] font-semibold text-zinc-200 transition hover:border-emerald-500/50 hover:text-emerald-300 group-hover:inline-flex"
                                        :title="t('workspaces.copyIdTooltip')"
                                        @click="copyWorkspaceId(ws)"
                                    >
                                        <iconify-icon
                                            :icon="
                                                copiedState.id === ws.id && copiedState.type === 'id'
                                                    ? 'fa7-solid:check'
                                                    : 'fa7-solid:hashtag'
                                            "
                                            :class="{
                                                'text-emerald-400':
                                                    copiedState.id === ws.id && copiedState.type === 'id',
                                            }"
                                            class="text-[10px]"
                                        ></iconify-icon>
                                    </button>

                                    <button
                                        type="button"
                                        class="hidden items-center gap-1 rounded-md border border-zinc-700/80 bg-zinc-800/90 px-1.5 py-0.5 text-[10px] font-semibold text-zinc-200 transition hover:border-emerald-500/50 hover:text-emerald-300 group-hover:inline-flex"
                                        :title="t('workspaces.copyUrlTooltip')"
                                        @click="copyWorkspaceHomeUrl(ws)"
                                    >
                                        <iconify-icon
                                            :icon="
                                                copiedState.id === ws.id && copiedState.type === 'url'
                                                    ? 'fa7-solid:check'
                                                    : 'fa7-solid:link'
                                            "
                                            :class="{
                                                'text-emerald-400':
                                                    copiedState.id === ws.id && copiedState.type === 'url',
                                            }"
                                            class="text-[10px]"
                                        ></iconify-icon>
                                    </button>

                                    <button
                                        v-if="currentWorkspace?.id !== ws.id"
                                        type="button"
                                        class="rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1 text-[11px] font-semibold text-zinc-200 hover:border-emerald-500/40 hover:text-emerald-300"
                                        @click="switchWorkspace(ws.id)"
                                    >
                                        {{ t('workspaces.selectBtn') }}
                                    </button>
                                    <span v-else class="text-[11px] font-semibold text-emerald-400">
                                        {{ t('workspaces.activeBadge') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Right: Active Workspace Members, Invite & Transfer Ownership -->
                <div class="space-y-6 lg:col-span-7">
                    <section v-if="currentWorkspace" class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 p-5 shadow-xl">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                                    {{ t('workspaces.membersOf', { name: currentWorkspace.name }) }}
                                </h2>
                                <p class="mt-0.5 text-[11px] text-zinc-400">
                                    {{ t('workspaces.rolesLegend') }}
                                </p>
                            </div>
                        </div>

                        <!-- Invite Form (Owner only) -->
                        <form v-if="isOwner" class="mt-4 flex flex-wrap gap-2" @submit.prevent="inviteMember">
                            <input
                                v-model="inviteForm.email"
                                type="email"
                                required
                                :placeholder="t('workspaces.invitePlaceholder')"
                                class="min-w-0 flex-1 rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-1.5 text-xs text-zinc-100 placeholder-zinc-600 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                            />
                            <select
                                v-model="inviteForm.role"
                                class="rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                            >
                                <option value="viewer">viewer</option>
                                <option value="editor">editor</option>
                                <option value="owner">owner</option>
                            </select>
                            <button
                                type="submit"
                                :disabled="inviteForm.processing"
                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 disabled:opacity-50"
                            >
                                {{ t('workspaces.inviteBtn') }}
                            </button>
                        </form>
                        <p v-if="inviteForm.errors.email" class="mt-1 text-[11px] text-rose-400">{{ inviteForm.errors.email }}</p>

                        <!-- Members Table -->
                        <div class="mt-4 divide-y divide-zinc-800/70 rounded-xl border border-zinc-800/70 bg-zinc-950/40">
                            <div
                                v-for="member in members"
                                :key="member.id"
                                class="flex items-center justify-between gap-3 px-4 py-2.5 text-xs"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="truncate font-semibold text-white">{{ member.name }}</span>
                                        <span
                                            v-if="currentWorkspace.owner_id === member.id"
                                            class="rounded bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-bold uppercase text-amber-300"
                                        >
                                            Owner
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-zinc-500">{{ member.email }}</div>
                                </div>

                                <div v-if="isOwner && currentWorkspace.owner_id !== member.id" class="flex items-center gap-2">
                                    <select
                                        :value="member.pivot?.role"
                                        class="rounded-lg border border-zinc-800 bg-zinc-900 px-2 py-1 text-[11px] text-zinc-200"
                                        @change="updateRole(member, $event.target.value)"
                                    >
                                        <option value="viewer">viewer</option>
                                        <option value="editor">editor</option>
                                        <option value="owner">owner</option>
                                    </select>
                                    <button
                                        type="button"
                                        class="rounded p-1 text-zinc-500 hover:bg-rose-500/10 hover:text-rose-400"
                                        @click="removeMember(member)"
                                    >
                                        <iconify-icon icon="fa7-solid:trash" class="text-xs"></iconify-icon>
                                    </button>
                                </div>
                                <span v-else class="rounded bg-zinc-800 px-2 py-0.5 text-[10px] font-bold uppercase text-zinc-300">
                                    {{ member.pivot?.role }}
                                </span>
                            </div>
                        </div>

                        <!-- Transfer Ownership -->
                        <div
                            v-if="isOwner && members.filter((m) => m.id !== currentWorkspace.owner_id).length > 0"
                            class="mt-5 rounded-xl border border-amber-500/25 bg-amber-500/5 p-4"
                        >
                            <h3 class="text-xs font-bold uppercase tracking-wider text-amber-300">
                                {{ t('workspaces.transferTitle') }}
                            </h3>
                            <p class="mt-1 text-[11px] text-zinc-400">
                                {{ t('workspaces.transferDesc') }}
                            </p>
                            <div class="mt-3 flex gap-2">
                                <select
                                    v-model="transferUserId"
                                    class="min-w-0 flex-1 rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100"
                                >
                                    <option value="">
                                        {{ t('workspaces.transferSelectPlaceholder') }}
                                    </option>
                                    <option
                                        v-for="m in members.filter((x) => x.id !== currentWorkspace.owner_id)"
                                        :key="`transfer-${m.id}`"
                                        :value="String(m.id)"
                                    >
                                        {{ m.name }} ({{ m.email }})
                                    </option>
                                </select>
                                <button
                                    type="button"
                                    :disabled="!transferUserId"
                                    class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500 disabled:opacity-50"
                                    @click="transferOwnership"
                                >
                                    {{ t('workspaces.transferBtn') }}
                                </button>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>

        <ConfirmModal
            :open="confirmState.open"
            :title="confirmState.title"
            :message="confirmState.message"
            :variant="confirmState.variant"
            :processing="confirmState.processing"
            @confirm="confirmState.onConfirm && confirmState.onConfirm()"
            @cancel="confirmState.open = false"
        />
    </div>
</template>
