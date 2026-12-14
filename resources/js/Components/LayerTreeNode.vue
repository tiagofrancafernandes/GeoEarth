<script setup>
import { computed, ref } from 'vue';
import { useI18n } from '../composables/useI18n';

const { t } = useI18n();

const props = defineProps({
    node: {
        type: Object,
        required: true,
    },
    visibleLayerIds: {
        type: Object,
        required: true,
    },
    selectedLayerId: {
        type: Number,
        default: null,
    },
    loadingLayerIds: {
        type: Object,
        required: true,
    },
    depth: {
        type: Number,
        default: 0,
    },
});

const emit = defineEmits(['toggle-layer', 'toggle-folder', 'zoom-layer']);

const isExpanded = ref(props.node.is_expanded ?? true);

function collectIds(folder) {
    const ids = folder.layers.map((l) => l.id);
    for (const child of folder.children) {
        ids.push(...collectIds(child));
    }
    return ids;
}

const descendantIds = computed(() => collectIds(props.node));

const folderState = computed(() => {
    const ids = descendantIds.value;
    if (ids.length === 0) return 'empty';
    const visibleCount = ids.filter((id) => props.visibleLayerIds.has(id)).length;
    if (visibleCount === 0) return 'none';
    if (visibleCount === ids.length) return 'all';
    return 'partial';
});

function handleToggleFolder() {
    if (descendantIds.value.length === 0) return;
    const shouldShow = folderState.value !== 'all';
    emit('toggle-folder', descendantIds.value, shouldShow);
}
</script>

<template>
    <div class="select-none">
        <!-- Folder Row -->
        <div
            class="group flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-xs transition-colors duration-150 hover:bg-zinc-800/70"
            :style="{ paddingLeft: `${depth * 14 + 8}px` }"
        >
            <button
                type="button"
                class="flex h-4 w-4 shrink-0 items-center justify-center rounded text-zinc-400 hover:text-zinc-100"
                @click="isExpanded = !isExpanded"
            >
                <iconify-icon
                    :icon="isExpanded ? 'fa7-solid:chevron-down' : 'fa7-solid:chevron-right'"
                    class="text-[10px]"
                ></iconify-icon>
            </button>

            <button
                type="button"
                class="flex h-4 w-4 shrink-0 items-center justify-center rounded border transition-colors"
                :class="[
                    {
                        'border-emerald-500 bg-emerald-500/20 text-emerald-400': folderState === 'all',
                        'border-emerald-500/60 bg-emerald-500/10 text-emerald-400': folderState === 'partial',
                        'border-zinc-700 bg-zinc-900 text-transparent hover:border-zinc-500':
                            folderState === 'none' || folderState === 'empty',
                    },
                ]"
                :title="folderState === 'all' ? t('map.hideFolder') : t('map.showFolder')"
                @click="handleToggleFolder"
            >
                <iconify-icon v-if="folderState === 'all'" icon="fa7-solid:check" class="text-[9px]"></iconify-icon>
                <iconify-icon
                    v-else-if="folderState === 'partial'"
                    icon="fa7-solid:minus"
                    class="text-[9px]"
                ></iconify-icon>
            </button>

            <iconify-icon
                :icon="isExpanded ? 'fa7-solid:folder-open' : 'fa7-solid:folder'"
                class="shrink-0 text-sm"
                :style="{ color: node.color || '#10b981' }"
            ></iconify-icon>

            <span
                class="min-w-0 flex-1 cursor-pointer truncate font-medium text-zinc-200"
                @click="isExpanded = !isExpanded"
            >
                {{ node.name }}
            </span>

            <span class="rounded-full bg-zinc-800 px-1.5 py-0.5 text-[10px] font-medium text-zinc-400">
                {{ descendantIds.length }}
            </span>
        </div>

        <!-- Children & Layers -->
        <div v-if="isExpanded" class="space-y-0.5">
            <LayerTreeNode
                v-for="child in node.children"
                :key="`folder-${child.id}`"
                :node="child"
                :visible-layer-ids="visibleLayerIds"
                :selected-layer-id="selectedLayerId"
                :loading-layer-ids="loadingLayerIds"
                :depth="depth + 1"
                @toggle-layer="(id) => emit('toggle-layer', id)"
                @toggle-folder="(ids, show) => emit('toggle-folder', ids, show)"
                @zoom-layer="(layer) => emit('zoom-layer', layer)"
            />

            <div
                v-for="layer in node.layers"
                :key="`layer-${layer.id}`"
                class="group flex items-center gap-1.5 rounded-lg py-1.5 pr-2 text-xs transition-colors duration-150"
                :class="[
                    {
                        'bg-emerald-500/15 text-emerald-200 ring-1 ring-emerald-500/30': selectedLayerId === layer.id,
                        'text-zinc-300 hover:bg-zinc-800/60': selectedLayerId !== layer.id,
                    },
                ]"
                :style="{ paddingLeft: `${(depth + 1) * 14 + 26}px` }"
            >
                <button
                    type="button"
                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded border transition-colors"
                    :class="[
                        {
                            'border-emerald-500 bg-emerald-500 text-zinc-950': visibleLayerIds.has(layer.id),
                            'border-zinc-700 bg-zinc-900 text-transparent hover:border-zinc-500': !visibleLayerIds.has(
                                layer.id
                            ),
                        },
                    ]"
                    :title="visibleLayerIds.has(layer.id) ? t('map.hideOnMap') : t('map.showOnMap')"
                    @click.stop="emit('toggle-layer', layer.id)"
                >
                    <iconify-icon
                        v-if="visibleLayerIds.has(layer.id)"
                        icon="fa7-solid:check"
                        class="text-[9px]"
                    ></iconify-icon>
                </button>

                <span
                    class="h-2 w-2 shrink-0 rounded-full"
                    :style="{ backgroundColor: layer.color || '#10b981' }"
                ></span>

                <button
                    type="button"
                    class="min-w-0 flex-1 truncate text-left font-medium"
                    :title="t('map.zoomToItem')"
                    @click="emit('zoom-layer', layer)"
                >
                    {{ layer.name }}
                </button>

                <iconify-icon
                    v-if="loadingLayerIds.has(layer.id)"
                    icon="fa7-solid:spinner"
                    class="animate-spin text-xs text-emerald-400"
                ></iconify-icon>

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

                <button
                    type="button"
                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded text-zinc-400 opacity-70 transition hover:bg-zinc-700/70 hover:text-emerald-300 group-hover:opacity-100"
                    :title="t('map.zoomToItem')"
                    @click.stop="emit('zoom-layer', layer)"
                >
                    <iconify-icon icon="fa7-solid:crosshairs" class="text-[11px]"></iconify-icon>
                </button>
            </div>
        </div>
    </div>
</template>
