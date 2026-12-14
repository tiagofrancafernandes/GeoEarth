<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();
const auth = computed(() => page.props.auth);
const workspaces = computed(() => auth.value?.workspaces || []);
const currentWorkspace = computed(() => auth.value?.currentWorkspace);
const currentRole = computed(() => auth.value?.currentWorkspaceRole);

function onSwitch(event) {
    const id = Number(event.target.value);
    if (!id || id === currentWorkspace.value?.id) return;
    router.post(`/workspaces/${id}/switch`, {}, { preserveScroll: true });
}
</script>

<template>
    <div
        v-if="auth?.user"
        class="inline-flex items-center gap-1.5 rounded-xl border border-zinc-800/80 bg-zinc-900/90 px-2.5 py-1 shadow-xl backdrop-blur-xl"
    >
        <iconify-icon icon="fa7-solid:cubes" class="text-xs text-emerald-400"></iconify-icon>
        <select
            :value="currentWorkspace?.id || ''"
            class="max-w-40 bg-transparent text-xs font-semibold text-zinc-100 focus:outline-none"
            @change="onSwitch"
        >
            <option v-for="ws in workspaces" :key="ws.id" :value="ws.id" class="bg-zinc-900 text-zinc-100">
                {{ ws.name }}
            </option>
        </select>

        <span
            v-if="currentRole"
            class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase"
            :class="[
                {
                    'bg-amber-500/15 text-amber-300': currentRole === 'owner',
                    'bg-sky-500/15 text-sky-300': currentRole === 'editor',
                    'bg-zinc-700/60 text-zinc-300': currentRole === 'viewer',
                },
            ]"
        >
            {{ currentRole }}
        </span>

        <Link
            href="/workspaces"
            class="ml-0.5 rounded p-1 text-zinc-400 transition hover:bg-zinc-800 hover:text-emerald-300"
            title="Workspaces"
        >
            <iconify-icon icon="fa7-solid:gear" class="text-[11px]"></iconify-icon>
        </Link>
    </div>
</template>
