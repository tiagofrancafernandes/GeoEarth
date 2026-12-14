<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import ConfirmModal from '../../Components/ConfirmModal.vue';
import LanguageSwitcher from '../../Components/LanguageSwitcher.vue';
import LayerTreeNode from '../../Components/LayerTreeNode.vue';
import WorkspaceSwitcher from '../../Components/WorkspaceSwitcher.vue';
import { useDragDropTree } from '../../composables/useDragDropTree';
import { useI18n } from '../../composables/useI18n';
import { useLayerTree } from '../../composables/useLayerTree';

const { locale, t } = useI18n();
const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const currentRole = computed(() => page.props.auth?.currentWorkspaceRole);
const canEdit = computed(
    () =>
        currentRole.value === 'owner' ||
        currentRole.value === 'editor' ||
        (authUser.value?.roles || []).includes('super-admin')
);
const canManageUsers = computed(
    () =>
        (authUser.value?.roles || []).includes('super-admin') ||
        (authUser.value?.permissions || []).includes('users.manage')
);

function logout() {
    router.post('/logout');
}

const props = defineProps({
    folders: {
        type: Array,
        default: () => [],
    },
    layers: {
        type: Array,
        default: () => [],
    },
});

const colorPresets = ['#10b981', '#38bdf8', '#f59e0b', '#f43f5e', '#a855f7', '#ec4899'];

// Folder Form
const folderForm = useForm({
    name: '',
    parent_id: '',
    color: '#10b981',
});

function submitFolder() {
    folderForm
        .transform((data) => ({
            ...data,
            parent_id: data.parent_id ? Number(data.parent_id) : null,
        }))
        .post('/folders', {
            preserveScroll: true,
            onSuccess: () => folderForm.reset('name', 'parent_id'),
        });
}

function toggleFolderHome(folder) {
    router.patch(`/folders/${folder.id}/toggle-home`, {}, { preserveScroll: true });
}

const editingFolder = ref(null);
const editFolderForm = useForm({
    name: '',
    color: '#10b981',
});

function startEditFolder(folder) {
    editingFolder.value = folder;
    editFolderForm.name = folder.name;
    editFolderForm.color = folder.color || '#10b981';
}

function saveEditFolder() {
    if (!editingFolder.value) return;
    editFolderForm.patch(`/folders/${editingFolder.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingFolder.value = null;
        },
    });
}

const confirmState = ref({
    open: false,
    title: '',
    message: '',
    confirmLabel: '',
    variant: 'danger',
    processing: false,
    onConfirm: null,
});

function closeConfirm() {
    if (confirmState.value.processing) return;
    confirmState.value.open = false;
    confirmState.value.onConfirm = null;
}

function executeConfirm() {
    if (typeof confirmState.value.onConfirm === 'function') {
        confirmState.value.onConfirm();
    }
}

function deleteFolder(folder) {
    confirmState.value = {
        open: true,
        title: t('layers.confirmDeleteFolderTitle'),
        message: t('layers.confirmDeleteFolder', { name: folder.name }),
        confirmLabel: t('layers.confirmDeleteBtn'),
        variant: 'danger',
        processing: false,
        onConfirm: () => {
            confirmState.value.processing = true;
            router.delete(`/folders/${folder.id}`, {
                preserveScroll: true,
                onFinish: () => {
                    confirmState.value.processing = false;
                    closeConfirm();
                },
            });
        },
    };
}

// Upload Form
const isDragging = ref(false);
const fileInputRef = ref(null);

const uploadForm = useForm({
    files: [],
    folder_id: '',
    name: '',
    description: '',
    color: '#10b981',
    is_visible: true,
    show_on_home: true,
});

function handleFileSelect(event) {
    const selected = Array.from(event.target.files || []);
    if (selected.length > 0) {
        uploadForm.files = selected;
    }
}

function handleDrop(event) {
    isDragging.value = false;
    const dropped = Array.from(event.dataTransfer?.files || []);
    if (dropped.length > 0) {
        uploadForm.files = dropped;
    }
}

function removeSelectedFile(index) {
    uploadForm.files = uploadForm.files.filter((_, i) => i !== index);
}

function submitUpload() {
    uploadForm
        .transform((data) => ({
            ...data,
            folder_id: data.folder_id ? Number(data.folder_id) : null,
        }))
        .post('/layers', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                uploadForm.reset('files', 'name', 'description');
                if (fileInputRef.value) {
                    fileInputRef.value.value = '';
                }
            },
        });
}

// Layer Filtering & Editing
const filterFolderId = ref('all');
const searchText = ref('');
const editingLayer = ref(null);

const editForm = useForm({
    name: '',
    description: '',
    folder_id: '',
    color: '#10b981',
});

function startEdit(layer) {
    editingLayer.value = layer;
    editForm.name = layer.name;
    editForm.description = layer.description || '';
    editForm.folder_id = layer.folder_id ? String(layer.folder_id) : '';
    editForm.color = layer.color || '#10b981';
}

function saveEdit() {
    if (!editingLayer.value) return;
    editForm
        .transform((data) => ({
            ...data,
            folder_id: data.folder_id ? Number(data.folder_id) : null,
        }))
        .patch(`/layers/${editingLayer.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editingLayer.value = null;
            },
        });
}

function toggleLayer(layer) {
    router.patch(`/layers/${layer.id}/toggle`, {}, { preserveScroll: true });
}

function toggleLayerHome(layer) {
    router.patch(`/layers/${layer.id}/toggle-home`, {}, { preserveScroll: true });
}

function deleteLayer(layer) {
    confirmState.value = {
        open: true,
        title: t('layers.confirmDeleteLayerTitle'),
        message: t('layers.confirmDeleteLayer', { name: layer.name }),
        confirmLabel: t('layers.confirmDeleteBtn'),
        variant: 'danger',
        processing: false,
        onConfirm: () => {
            confirmState.value.processing = true;
            router.delete(`/layers/${layer.id}`, {
                preserveScroll: true,
                onFinish: () => {
                    confirmState.value.processing = false;
                    closeConfirm();
                },
            });
        },
    };
}

const filteredLayers = computed(() => {
    return props.layers.filter((layer) => {
        if (filterFolderId.value === 'none' && layer.folder_id !== null) {
            return false;
        }
        if (
            filterFolderId.value !== 'all' &&
            filterFolderId.value !== 'none' &&
            String(layer.folder_id) !== String(filterFolderId.value)
        ) {
            return false;
        }
        if (searchText.value.trim()) {
            const q = searchText.value.trim().toLowerCase();
            return layer.name.toLowerCase().includes(q) || layer.file_name.toLowerCase().includes(q);
        }
        return true;
    });
});

const foldersRef = computed(() => props.folders);
const layersRef = computed(() => props.layers);

const homeVisibleFolders = computed(() => {
    const folderMap = new Map(props.folders.map((f) => [f.id, f]));
    return props.folders.filter((folder) => {
        let current = folder;
        const visited = new Set();
        while (current) {
            if (!current.show_on_home || visited.has(current.id)) {
                return false;
            }
            visited.add(current.id);
            current = current.parent_id ? folderMap.get(current.parent_id) : null;
        }
        return true;
    });
});

const homeVisibleFolderIds = computed(() => new Set(homeVisibleFolders.value.map((f) => f.id)));

const homeVisibleLayers = computed(() =>
    props.layers.filter(
        (layer) => layer.show_on_home && (!layer.folder_id || homeVisibleFolderIds.value.has(layer.folder_id))
    )
);

const treeFilterQuery = ref('');
const treeFilterFolderId = ref('all');

const { folderTree, rootLayers } = useLayerTree(homeVisibleFolders, homeVisibleLayers, {
    query: treeFilterQuery,
    folderId: treeFilterFolderId,
});
const { dragItem, startDrag, endDrag, dropIntoFolder, dropOnFolderEdge, dropOnLayer, dropToRoot } = useDragDropTree(
    foldersRef,
    layersRef
);

const visibleLayerIdsSet = computed(() => new Set(props.layers.filter((l) => l.is_visible).map((l) => l.id)));
const emptySet = new Set();
const isRootDropOver = ref(false);
const rootLayerDropTarget = ref(null);

function onRootLayerDragOver(event, layer) {
    if (!dragItem.value || dragItem.value.type !== 'layer' || dragItem.value.id === layer.id) {
        return;
    }
    event.preventDefault();
    const rect = event.currentTarget.getBoundingClientRect();
    const position = event.clientY - rect.top < rect.height / 2 ? 'before' : 'after';
    rootLayerDropTarget.value = { id: layer.id, position };
}

function onRootLayerDrop(event, layer) {
    event.preventDefault();
    const pos = rootLayerDropTarget.value?.position || 'after';
    rootLayerDropTarget.value = null;
    if (!dragItem.value || dragItem.value.type !== 'layer' || dragItem.value.id === layer.id) {
        return;
    }
    dropOnLayer(layer, pos);
}

function toggleFolderLayers(ids, show) {
    if (!ids || ids.length === 0) return;
    router.patch('/layers/bulk-toggle', { ids, is_visible: show }, { preserveScroll: true });
}

function formatBytes(bytes) {
    if (!bytes) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return `${(bytes / Math.pow(1024, i)).toFixed(i === 0 ? 0 : 1)} ${units[i]}`;
}
</script>

<template>
    <Head :title="t('layers.headTitle')" />

    <div class="min-h-screen bg-zinc-950 text-zinc-100">
        <!-- Top Header -->
        <header class="sticky top-0 z-20 border-b border-zinc-800/80 bg-zinc-950/90 backdrop-blur-xl">
            <div class="mx-auto flex items-center justify-between px-4 py-3 sm:px-6">
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-9 w-9 items-center justify-center rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-400"
                    >
                        <iconify-icon icon="fa7-solid:folder-tree" class="text-base"></iconify-icon>
                    </div>
                    <div>
                        <h1 class="text-sm font-bold text-white">{{ t('layers.headerTitle') }}</h1>
                        <p class="text-[11px] text-zinc-400">
                            {{ t('layers.headerSubtitle') }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <WorkspaceSwitcher />
                    <LanguageSwitcher />
                    <Link
                        v-if="canManageUsers"
                        href="/users"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1.5 text-xs font-semibold text-zinc-200 hover:bg-zinc-700"
                        title="Users & Permissions"
                    >
                        <iconify-icon icon="fa7-solid:users-gear" class="text-xs text-sky-400"></iconify-icon>
                    </Link>
                    <Link
                        href="/"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-500 active:scale-[0.98]"
                    >
                        <iconify-icon icon="fa7-solid:earth-americas" class="text-xs"></iconify-icon>
                        {{ t('layers.openMap') }}
                    </Link>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-lg border border-zinc-800 bg-zinc-900 px-2.5 py-1.5 text-xs font-semibold text-zinc-400 transition hover:bg-zinc-800 hover:text-rose-300"
                        title="Logout"
                        @click="logout"
                    >
                        <iconify-icon icon="fa7-solid:right-from-bracket" class="text-xs"></iconify-icon>
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto space-y-6 px-4 py-6 sm:px-6">
            <div
                v-if="!canEdit"
                class="flex items-center gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-2.5 text-xs font-medium text-amber-200"
            >
                <iconify-icon icon="fa7-solid:eye" class="text-sm"></iconify-icon>
                {{
                    locale === 'pt-BR'
                        ? 'Você está no modo somente visualização (viewer) neste workspace. Edições e exclusões estão bloqueadas.'
                        : 'You are in read-only mode (viewer) in this workspace. Edits and deletions are disabled.'
                }}
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left Column: Folders & Upload -->
                <div class="space-y-6 lg:col-span-5">
                    <!-- Upload Card -->
                    <section class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 p-5 shadow-xl">
                        <div class="flex items-center gap-2">
                            <iconify-icon
                                icon="fa7-solid:cloud-arrow-up"
                                class="text-sm text-emerald-400"
                            ></iconify-icon>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                                {{ t('layers.uploadSection') }}
                            </h2>
                        </div>

                        <form class="mt-4 space-y-4" @submit.prevent="submitUpload">
                            <!-- Dropzone -->
                            <div
                                class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed p-5 text-center transition-colors"
                                :class="[
                                    {
                                        'border-emerald-500 bg-emerald-500/10': isDragging,
                                        'border-zinc-700 bg-zinc-950/60 hover:border-zinc-500': !isDragging,
                                    },
                                ]"
                                @dragover.prevent="isDragging = true"
                                @dragleave.prevent="isDragging = false"
                                @drop.prevent="handleDrop"
                                @click="fileInputRef?.click()"
                            >
                                <iconify-icon
                                    icon="fa7-solid:file-zipper"
                                    class="text-2xl text-emerald-400"
                                ></iconify-icon>
                                <p class="mt-2 text-xs font-medium text-zinc-200">
                                    {{ t('layers.dropzoneTitle') }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-zinc-500">
                                    {{ t('layers.dropzoneSubtitle') }}
                                </p>
                                <input
                                    ref="fileInputRef"
                                    type="file"
                                    accept=".kml,.kmz"
                                    multiple
                                    class="hidden"
                                    @change="handleFileSelect"
                                />
                            </div>

                            <!-- Selected Files List -->
                            <div v-if="uploadForm.files.length > 0" class="space-y-1.5">
                                <div
                                    v-for="(file, idx) in uploadForm.files"
                                    :key="`${file.name}-${idx}`"
                                    class="flex items-center justify-between rounded-lg border border-zinc-800 bg-zinc-950/70 px-3 py-1.5 text-xs"
                                >
                                    <span class="truncate font-medium text-zinc-200">{{ file.name }}</span>
                                    <button
                                        type="button"
                                        class="ml-2 text-zinc-400 hover:text-rose-400"
                                        @click="removeSelectedFile(idx)"
                                    >
                                        <iconify-icon icon="fa7-solid:xmark" class="text-xs"></iconify-icon>
                                    </button>
                                </div>
                            </div>
                            <p v-if="uploadForm.errors.files" class="text-[11px] text-rose-400">
                                {{ uploadForm.errors.files }}
                            </p>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                        {{ t('layers.folderLabel') }}
                                    </label>
                                    <select
                                        v-model="uploadForm.folder_id"
                                        class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                                    >
                                        <option value="">{{ t('layers.rootOption') }}</option>
                                        <option v-for="folder in folders" :key="folder.id" :value="String(folder.id)">
                                            {{ folder.name }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                        {{ t('layers.colorLabel') }}
                                    </label>
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <button
                                            v-for="preset in colorPresets"
                                            :key="preset"
                                            type="button"
                                            class="h-6 w-6 rounded-full border transition-transform hover:scale-110"
                                            :class="[
                                                {
                                                    'border-white ring-2 ring-white/30': uploadForm.color === preset,
                                                    'border-zinc-700': uploadForm.color !== preset,
                                                },
                                            ]"
                                            :style="{ backgroundColor: preset }"
                                            @click="uploadForm.color = preset"
                                        ></button>
                                    </div>
                                </div>
                            </div>

                            <div v-if="uploadForm.files.length <= 1">
                                <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                    {{ t('layers.displayNameLabel') }}
                                </label>
                                <input
                                    v-model="uploadForm.name"
                                    type="text"
                                    :placeholder="t('layers.displayNamePlaceholder')"
                                    class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 placeholder-zinc-600 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                                    {{ t('layers.descriptionLabel') }}
                                </label>
                                <textarea
                                    v-model="uploadForm.description"
                                    rows="2"
                                    :placeholder="t('layers.descriptionPlaceholder')"
                                    class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 placeholder-zinc-600 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                                ></textarea>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <div class="flex flex-wrap items-center gap-4">
                                    <label class="flex cursor-pointer items-center gap-2 text-xs text-zinc-300">
                                        <input
                                            v-model="uploadForm.is_visible"
                                            type="checkbox"
                                            class="h-3.5 w-3.5 rounded border-zinc-700 bg-zinc-900 text-emerald-500 focus:ring-emerald-500/50"
                                        />
                                        {{ t('layers.visibleOnStart') }}
                                    </label>
                                    <label class="flex cursor-pointer items-center gap-2 text-xs text-zinc-300">
                                        <input
                                            v-model="uploadForm.show_on_home"
                                            type="checkbox"
                                            class="h-3.5 w-3.5 rounded border-zinc-700 bg-zinc-900 text-emerald-500 focus:ring-emerald-500/50"
                                        />
                                        {{ t('layers.showOnHomeLabel') }}
                                    </label>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="uploadForm.processing || uploadForm.files.length === 0"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <iconify-icon
                                        :icon="uploadForm.processing ? 'fa7-solid:spinner' : 'fa7-solid:upload'"
                                        :class="{ 'animate-spin': uploadForm.processing }"
                                        class="text-xs"
                                    ></iconify-icon>
                                    {{ t('layers.submitUpload') }}
                                </button>
                            </div>
                        </form>
                    </section>

                    <!-- Folders Card -->
                    <section class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 p-5 shadow-xl">
                        <div class="flex items-center gap-2">
                            <iconify-icon icon="fa7-solid:folder-plus" class="text-sm text-amber-400"></iconify-icon>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                                Agrupamento em Pastas
                            </h2>
                        </div>

                        <form class="mt-4 space-y-3" @submit.prevent="submitFolder">
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <input
                                    v-model="folderForm.name"
                                    type="text"
                                    required
                                    :placeholder="t('layers.folderNamePlaceholder')"
                                    class="rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 placeholder-zinc-600 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                                />
                                <select
                                    v-model="folderForm.parent_id"
                                    class="rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                                >
                                    <option value="">{{ t('layers.parentRootOption') }}</option>
                                    <option v-for="folder in folders" :key="folder.id" :value="String(folder.id)">
                                        {{ t('layers.parentInsidePrefix', { name: folder.name }) }}
                                    </option>
                                </select>
                            </div>

                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <button
                                        v-for="preset in colorPresets"
                                        :key="`folder-color-${preset}`"
                                        type="button"
                                        class="h-5 w-5 rounded-full border transition-transform hover:scale-110"
                                        :class="[
                                            {
                                                'border-white ring-2 ring-white/30': folderForm.color === preset,
                                                'border-zinc-700': folderForm.color !== preset,
                                            },
                                        ]"
                                        :style="{ backgroundColor: preset }"
                                        @click="folderForm.color = preset"
                                    ></button>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="folderForm.processing || !folderForm.name.trim()"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-700 bg-zinc-800 px-3 py-1.5 text-xs font-semibold text-zinc-100 transition hover:bg-zinc-700 disabled:opacity-50"
                                >
                                    <iconify-icon icon="fa7-solid:plus" class="text-[11px]"></iconify-icon>
                                    {{ t('layers.createFolder') }}
                                </button>
                            </div>
                        </form>

                        <!-- Existing Folders List -->
                        <div class="mt-4 space-y-1.5">
                            <div
                                v-for="folder in folders"
                                :key="`list-folder-${folder.id}`"
                                class="flex items-center justify-between rounded-lg border border-zinc-800/70 bg-zinc-950/50 px-3 py-2 text-xs"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <iconify-icon
                                        icon="fa7-solid:folder"
                                        class="shrink-0 text-sm"
                                        :style="{ color: folder.color || '#10b981' }"
                                    ></iconify-icon>
                                    <span class="truncate font-medium text-zinc-200">{{ folder.name }}</span>
                                    <span
                                        v-if="folder.parent_id"
                                        class="rounded bg-zinc-800 px-1.5 py-0.5 text-[10px] text-zinc-400"
                                    >
                                        {{ t('layers.subfolderBadge') }}
                                    </span>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[10px] font-semibold transition-all duration-150"
                                        :class="[
                                            {
                                                'border-sky-500/40 bg-sky-500/15 text-sky-300 hover:bg-sky-500/25':
                                                    folder.show_on_home,
                                                'border-zinc-700 bg-zinc-900 text-zinc-500 hover:bg-zinc-800':
                                                    !folder.show_on_home,
                                            },
                                        ]"
                                        :title="
                                            folder.show_on_home
                                                ? t('layers.toggleHomeToHide')
                                                : t('layers.toggleHomeToShow')
                                        "
                                        @click="toggleFolderHome(folder)"
                                    >
                                        <iconify-icon
                                            :icon="folder.show_on_home ? 'fa7-solid:house' : 'fa7-solid:eye-slash'"
                                            class="text-[10px]"
                                        ></iconify-icon>
                                        {{
                                            folder.show_on_home
                                                ? t('layers.homeVisibleStatus')
                                                : t('layers.homeHiddenStatus')
                                        }}
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded p-1 text-zinc-400 transition hover:bg-zinc-800 hover:text-zinc-200"
                                        :title="t('layers.editFolderTooltip')"
                                        @click="startEditFolder(folder)"
                                    >
                                        <iconify-icon icon="fa7-solid:pen" class="text-[11px]"></iconify-icon>
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded p-1 text-zinc-500 transition hover:bg-rose-500/10 hover:text-rose-400"
                                        :title="t('layers.deleteFolderTooltip')"
                                        @click="deleteFolder(folder)"
                                    >
                                        <iconify-icon icon="fa7-solid:trash" class="text-[11px]"></iconify-icon>
                                    </button>
                                </div>
                            </div>
                            <p v-if="folders.length === 0" class="py-2 text-center text-[11px] text-zinc-500">
                                {{ t('layers.noFolders') }}
                            </p>
                        </div>
                    </section>
                </div>

                <!-- Right Column: Interactive Drag & Drop Tree + Layers Table -->
                <div class="space-y-6 lg:col-span-7">
                    <!-- Interactive Drag & Drop Organizer -->
                    <section class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 p-5 shadow-xl">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <iconify-icon
                                    icon="fa7-solid:arrows-up-down-left-right"
                                    class="text-sm text-emerald-400"
                                ></iconify-icon>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                                    {{ t('layers.organizerSection') }}
                                </h2>
                            </div>
                        </div>
                        <p class="mt-1 text-[11px] text-zinc-400">
                            {{ t('layers.organizerHint') }}
                        </p>

                        <!-- Tree Filter Bar -->
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <div
                                class="flex min-w-0 flex-1 items-center rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 focus-within:border-emerald-500/60 focus-within:ring-1 focus-within:ring-emerald-500/50"
                            >
                                <iconify-icon
                                    icon="fa7-solid:filter"
                                    class="mr-2 text-[11px] text-zinc-500"
                                ></iconify-icon>
                                <input
                                    v-model="treeFilterQuery"
                                    type="text"
                                    :placeholder="t('map.filterPlaceholder')"
                                    class="w-full bg-transparent text-xs text-zinc-100 placeholder-zinc-600 focus:outline-none"
                                />
                                <button
                                    v-if="treeFilterQuery"
                                    type="button"
                                    class="ml-1.5 text-zinc-500 hover:text-zinc-200"
                                    @click="treeFilterQuery = ''"
                                >
                                    <iconify-icon icon="fa7-solid:xmark" class="text-xs"></iconify-icon>
                                </button>
                            </div>

                            <select
                                v-model="treeFilterFolderId"
                                class="rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-200 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                            >
                                <option value="all">{{ t('map.filterAllFolders') }}</option>
                                <option value="none">{{ t('map.filterRootOnly') }}</option>
                                <option
                                    v-for="folder in homeVisibleFolders"
                                    :key="`tree-filter-${folder.id}`"
                                    :value="String(folder.id)"
                                >
                                    {{ folder.name }}
                                </option>
                            </select>
                        </div>

                        <div
                            v-if="dragItem"
                            class="mt-3 flex items-center justify-center gap-1.5 rounded-lg border border-dashed px-3 py-2 text-[11px] font-medium transition-colors"
                            :class="[
                                {
                                    'border-emerald-400 bg-emerald-500/20 text-emerald-200': isRootDropOver,
                                    'border-zinc-700 bg-zinc-950/60 text-zinc-400': !isRootDropOver,
                                },
                            ]"
                            @dragover.prevent="isRootDropOver = true"
                            @dragleave="isRootDropOver = false"
                            @drop.prevent="
                                isRootDropOver = false;
                                dropToRoot();
                            "
                        >
                            <iconify-icon icon="fa7-solid:arrow-up-from-bracket" class="text-[10px]"></iconify-icon>
                            {{ t('map.dropToRoot') }}
                        </div>

                        <div
                            class="mt-3 max-h-72 space-y-1 overflow-y-auto rounded-xl border border-zinc-800/70 bg-zinc-950/40 p-2"
                        >
                            <LayerTreeNode
                                v-for="node in folderTree"
                                :key="`org-folder-${node.id}`"
                                :node="node"
                                :visible-layer-ids="visibleLayerIdsSet"
                                :loading-layer-ids="emptySet"
                                :drag-item="dragItem"
                                @toggle-layer="
                                    (id) => {
                                        const l = layers.find((x) => x.id === id);
                                        if (l) toggleLayer(l);
                                    }
                                "
                                @toggle-folder="toggleFolderLayers"
                                @zoom-layer="(layer) => router.visit(`/?focus=${layer.id}`)"
                                @drag-start="startDrag"
                                @drag-end="endDrag"
                                @drop-into-folder="dropIntoFolder"
                                @drop-folder-edge="dropOnFolderEdge"
                                @drop-on-layer="dropOnLayer"
                            />

                            <div
                                v-for="layer in rootLayers"
                                :key="`org-root-layer-${layer.id}`"
                                draggable="true"
                                class="group flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-xs text-zinc-300 transition-all duration-150 hover:bg-zinc-800/60"
                                :class="[
                                    {
                                        'border-t-2 border-emerald-400':
                                            rootLayerDropTarget?.id === layer.id &&
                                            rootLayerDropTarget?.position === 'before',
                                        'border-b-2 border-emerald-400':
                                            rootLayerDropTarget?.id === layer.id &&
                                            rootLayerDropTarget?.position === 'after',
                                        'opacity-50': dragItem?.type === 'layer' && dragItem?.id === layer.id,
                                    },
                                ]"
                                @dragstart.stop="startDrag({ type: 'layer', id: layer.id, folder_id: null }, $event)"
                                @dragend="endDrag"
                                @dragover.stop="onRootLayerDragOver($event, layer)"
                                @dragleave="rootLayerDropTarget = null"
                                @drop.stop="onRootLayerDrop($event, layer)"
                            >
                                <iconify-icon
                                    icon="fa7-solid:grip-vertical"
                                    class="shrink-0 cursor-grab text-[10px] text-zinc-600 opacity-0 transition group-hover:opacity-100"
                                ></iconify-icon>
                                <span
                                    class="h-2 w-2 shrink-0 rounded-full"
                                    :style="{ backgroundColor: layer.color || '#10b981' }"
                                ></span>
                                <span class="min-w-0 flex-1 truncate font-medium">{{ layer.name }}</span>
                                <span
                                    class="rounded px-1 py-0.5 text-[9px] font-semibold uppercase tracking-wider"
                                    :class="[
                                        {
                                            'bg-amber-500/15 text-amber-300': layer.file_type === 'kmz',
                                            'bg-sky-500/15 text-sky-300': layer.file_type === 'kml',
                                        },
                                    ]"
                                >
                                    {{ layer.file_type }}
                                </span>
                            </div>

                            <p
                                v-if="folderTree.length === 0 && rootLayers.length === 0"
                                class="py-4 text-center text-[11px] text-zinc-500"
                            >
                                {{ t('layers.noLayersFound') }}
                            </p>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-zinc-800/80 bg-zinc-900/70 shadow-xl">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-800/80 px-5 py-4"
                        >
                            <div class="flex items-center gap-2">
                                <iconify-icon
                                    icon="fa7-solid:layer-group"
                                    class="text-sm text-emerald-400"
                                ></iconify-icon>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                                    {{ t('layers.registeredTitle', { count: filteredLayers.length }) }}
                                </h2>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <select
                                    v-model="filterFolderId"
                                    class="rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-200 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                                >
                                    <option value="all">{{ t('layers.allFolders') }}</option>
                                    <option value="none">{{ t('layers.rootOption') }}</option>
                                    <option
                                        v-for="folder in folders"
                                        :key="`filter-${folder.id}`"
                                        :value="String(folder.id)"
                                    >
                                        {{ folder.name }}
                                    </option>
                                </select>

                                <input
                                    v-model="searchText"
                                    type="text"
                                    :placeholder="t('layers.filterPlaceholder')"
                                    class="w-40 rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 placeholder-zinc-600 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                                />
                            </div>
                        </div>

                        <div class="divide-y divide-zinc-800/70">
                            <div
                                v-for="layer in filteredLayers"
                                :key="layer.id"
                                class="flex flex-col gap-3 px-5 py-3.5 transition hover:bg-zinc-800/30 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex min-w-0 items-start gap-3">
                                    <span
                                        class="mt-1 h-3 w-3 shrink-0 rounded-full ring-2 ring-zinc-800"
                                        :style="{ backgroundColor: layer.color || '#10b981' }"
                                    ></span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="truncate text-xs font-semibold text-white">
                                                {{ layer.name }}
                                            </span>
                                            <span
                                                class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase"
                                                :class="[
                                                    {
                                                        'bg-amber-500/15 text-amber-300': layer.file_type === 'kmz',
                                                        'bg-sky-500/15 text-sky-300': layer.file_type === 'kml',
                                                    },
                                                ]"
                                            >
                                                {{ layer.file_type }}
                                            </span>
                                            <span
                                                v-if="layer.folder"
                                                class="inline-flex items-center gap-1 rounded-md bg-zinc-800 px-1.5 py-0.5 text-[10px] text-zinc-300"
                                            >
                                                <iconify-icon
                                                    icon="fa7-solid:folder"
                                                    class="text-[9px]"
                                                    :style="{ color: layer.folder.color }"
                                                ></iconify-icon>
                                                {{ layer.folder.name }}
                                            </span>
                                        </div>
                                        <div class="mt-0.5 flex items-center gap-2 text-[11px] text-zinc-500">
                                            <span class="truncate">{{ layer.file_name }}</span>
                                            <span>•</span>
                                            <span class="font-mono">{{ formatBytes(layer.file_size) }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap shrink-0 items-center gap-2">
                                    <!-- Toggler Button for Home Visibility -->
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-all duration-150"
                                        :class="[
                                            {
                                                'border-sky-500/40 bg-sky-500/15 text-sky-300 hover:bg-sky-500/25':
                                                    layer.show_on_home,
                                                'border-zinc-700 bg-zinc-900 text-zinc-500 hover:bg-zinc-800':
                                                    !layer.show_on_home,
                                            },
                                        ]"
                                        :title="
                                            layer.show_on_home
                                                ? t('layers.toggleHomeToHide')
                                                : t('layers.toggleHomeToShow')
                                        "
                                        @click="toggleLayerHome(layer)"
                                    >
                                        <iconify-icon
                                            :icon="layer.show_on_home ? 'fa7-solid:house' : 'fa7-solid:eye-slash'"
                                            class="text-[11px]"
                                        ></iconify-icon>
                                        {{
                                            layer.show_on_home
                                                ? t('layers.homeVisibleStatus')
                                                : t('layers.homeHiddenStatus')
                                        }}
                                    </button>

                                    <!-- Toggler Button for Map Visibility -->
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-all duration-150"
                                        :class="[
                                            {
                                                'border-emerald-500/40 bg-emerald-500/15 text-emerald-300 hover:bg-emerald-500/25':
                                                    layer.is_visible,
                                                'border-zinc-700 bg-zinc-900 text-zinc-400 hover:bg-zinc-800':
                                                    !layer.is_visible,
                                            },
                                        ]"
                                        :title="layer.is_visible ? t('layers.toggleToHide') : t('layers.toggleToShow')"
                                        @click="toggleLayer(layer)"
                                    >
                                        <iconify-icon
                                            :icon="layer.is_visible ? 'fa7-solid:toggle-on' : 'fa7-solid:toggle-off'"
                                            class="text-sm"
                                        ></iconify-icon>
                                        {{ layer.is_visible ? t('layers.visibleStatus') : t('layers.hiddenStatus') }}
                                    </button>

                                    <Link
                                        :href="`/?focus=${layer.id}`"
                                        class="inline-flex items-center gap-1 rounded-lg border border-zinc-700 bg-zinc-800 px-2.5 py-1 text-[11px] font-semibold text-zinc-200 transition hover:border-emerald-500/40 hover:text-emerald-300"
                                        :title="t('layers.zoomOnMapTooltip')"
                                    >
                                        <iconify-icon icon="fa7-solid:crosshairs" class="text-[11px]"></iconify-icon>
                                        {{ t('layers.zoomOnMap') }}
                                    </Link>

                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-zinc-400 transition hover:bg-zinc-800 hover:text-zinc-200"
                                        :title="t('layers.editLayerTooltip')"
                                        @click="startEdit(layer)"
                                    >
                                        <iconify-icon icon="fa7-solid:pen" class="text-xs"></iconify-icon>
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-lg p-1.5 text-zinc-400 transition hover:bg-rose-500/10 hover:text-rose-400"
                                        :title="t('layers.deleteLayerTooltip')"
                                        @click="deleteLayer(layer)"
                                    >
                                        <iconify-icon icon="fa7-solid:trash" class="text-xs"></iconify-icon>
                                    </button>
                                </div>
                            </div>

                            <div v-if="filteredLayers.length === 0" class="px-6 py-12 text-center">
                                <iconify-icon
                                    icon="fa7-solid:folder-open"
                                    class="text-3xl text-zinc-700"
                                ></iconify-icon>
                                <p class="mt-2 text-xs text-zinc-400">{{ t('layers.noLayersFound') }}</p>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>

        <!-- Edit Modal -->
        <div
            v-if="editingLayer"
            class="fixed inset-0 z-40 flex items-center justify-center bg-zinc-950/80 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-2xl border border-zinc-800 bg-zinc-900 p-5 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">
                        {{ t('layers.editModalTitle') }}
                    </h3>
                    <button type="button" class="text-zinc-400 hover:text-zinc-200" @click="editingLayer = null">
                        <iconify-icon icon="fa7-solid:xmark" class="text-sm"></iconify-icon>
                    </button>
                </div>

                <form class="mt-4 space-y-3" @submit.prevent="saveEdit">
                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                            {{ t('layers.nameLabel') }}
                        </label>
                        <input
                            v-model="editForm.name"
                            type="text"
                            required
                            class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                            {{ t('layers.folderField') }}
                        </label>
                        <select
                            v-model="editForm.folder_id"
                            class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                        >
                            <option value="">{{ t('layers.rootOption') }}</option>
                            <option v-for="folder in folders" :key="`edit-f-${folder.id}`" :value="String(folder.id)">
                                {{ folder.name }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                            {{ t('layers.descriptionLabel') }}
                        </label>
                        <textarea
                            v-model="editForm.description"
                            rows="2"
                            class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                        ></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                            {{ t('layers.colorLabel') }}
                        </label>
                        <div class="flex items-center gap-1.5">
                            <button
                                v-for="preset in colorPresets"
                                :key="`edit-color-${preset}`"
                                type="button"
                                class="h-6 w-6 rounded-full border transition-transform hover:scale-110"
                                :class="[
                                    {
                                        'border-white ring-2 ring-white/30': editForm.color === preset,
                                        'border-zinc-700': editForm.color !== preset,
                                    },
                                ]"
                                :style="{ backgroundColor: preset }"
                                @click="editForm.color = preset"
                            ></button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="rounded-lg border border-zinc-700 px-3 py-1.5 text-xs font-semibold text-zinc-300 hover:bg-zinc-800"
                            @click="editingLayer = null"
                        >
                            {{ t('layers.cancel') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                        >
                            {{ t('layers.saveChanges') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Folder Modal -->
        <div
            v-if="editingFolder"
            class="fixed inset-0 z-40 flex items-center justify-center bg-zinc-950/80 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-sm rounded-2xl border border-zinc-800 bg-zinc-900 p-5 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">
                        {{ t('layers.editFolderModalTitle') }}
                    </h3>
                    <button type="button" class="text-zinc-400 hover:text-zinc-200" @click="editingFolder = null">
                        <iconify-icon icon="fa7-solid:xmark" class="text-sm"></iconify-icon>
                    </button>
                </div>

                <form class="mt-4 space-y-3" @submit.prevent="saveEditFolder">
                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                            {{ t('layers.nameLabel') }}
                        </label>
                        <input
                            v-model="editFolderForm.name"
                            type="text"
                            required
                            class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2.5 py-1.5 text-xs text-zinc-100 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/50"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-zinc-400">
                            {{ t('layers.folderColorLabel') }}
                        </label>
                        <div class="flex items-center gap-1.5">
                            <button
                                v-for="preset in colorPresets"
                                :key="`edit-folder-color-${preset}`"
                                type="button"
                                class="h-6 w-6 rounded-full border transition-transform hover:scale-110"
                                :class="[
                                    {
                                        'border-white border-2 ring-2 ring-white': editFolderForm.color === preset,
                                        'border-zinc-700': editFolderForm.color !== preset,
                                    },
                                ]"
                                :style="{ backgroundColor: preset }"
                                @click="editFolderForm.color = preset"
                            ></button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="rounded-lg border border-zinc-700 px-3 py-1.5 text-xs font-semibold text-zinc-300 hover:bg-zinc-800"
                            @click="editingFolder = null"
                        >
                            {{ t('layers.cancel') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="editFolderForm.processing"
                            class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                        >
                            {{ t('layers.saveChanges') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Reusable Confirmation Modal -->
        <ConfirmModal
            :open="confirmState.open"
            :title="confirmState.title"
            :message="confirmState.message"
            :confirm-label="confirmState.confirmLabel"
            :variant="confirmState.variant"
            :processing="confirmState.processing"
            @confirm="executeConfirm"
            @cancel="closeConfirm"
        />
    </div>
</template>
