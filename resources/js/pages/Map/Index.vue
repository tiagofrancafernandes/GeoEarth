<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import mapboxgl from 'mapbox-gl';
import LanguageSwitcher from '../../Components/LanguageSwitcher.vue';
import LayerTreeNode from '../../Components/LayerTreeNode.vue';
import ProfileMenu from '../../Components/ProfileMenu.vue';
import WorkspaceSwitcher from '../../Components/WorkspaceSwitcher.vue';
import { useI18n } from '../../composables/useI18n';
import { useDragDropTree } from '../../composables/useDragDropTree';
import { useLayerTree } from '../../composables/useLayerTree';
import { useMapboxSearch } from '../../composables/useMapboxSearch';
import { useToast } from '../../composables/useToast';
import { fetchAndParseLayer } from '../../utils/kmlParser';

const { locale, t } = useI18n();
const toast = useToast();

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

const page = usePage();
const mapboxToken = computed(() => page.props.mapbox?.token || '');
const authUser = computed(() => page.props.auth?.user);
const canManageUsers = computed(() =>
    (authUser.value?.roles || []).includes('super-admin')
);

function logout() {
    router.post('/logout');
}

const mapContainer = ref(null);
let map = null;
let searchMarker = null;
let activePopup = null;

const isMapReady = ref(false);
const isSidebarOpen = ref(true);
const isKmlMasterVisible = ref(true);
const isTerrainEnabled = ref(false);
const activeStyle = ref('mapbox://styles/mapbox/satellite-streets-v12');
const selectedLayerId = ref(null);
const layerError = ref('');

const cursorCoords = ref({ lng: -47.9292, lat: -15.7801, zoom: 2.5, pitch: 0 });

// Visibility & loading state
const visibleLayerIds = ref(new Set(props.layers.filter((l) => l.is_visible).map((l) => l.id)));
const loadingLayerIds = ref(new Set());
const parsedCache = new Map();

const foldersRef = computed(() => props.folders);
const layersRef = computed(() => props.layers);
const sidebarFilterQuery = ref('');
const sidebarFilterFolderId = ref('all');

const { folderTree, rootLayers } = useLayerTree(foldersRef, layersRef, {
    query: sidebarFilterQuery,
    folderId: sidebarFilterFolderId,
});

const { dragItem, startDrag, endDrag, dropIntoFolder, dropOnFolderEdge, dropOnLayer, dropToRoot } = useDragDropTree(
    foldersRef,
    layersRef
);

const rootLayerDropTarget = ref(null);
const isRootDropOver = ref(false);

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

const selectedLayer = computed(() => props.layers.find((l) => l.id === selectedLayerId.value) || null);

const mapStyles = computed(() => [
    {
        id: 'mapbox://styles/mapbox/satellite-streets-v12',
        label: t('map.styles.satelliteStreets'),
        icon: 'fa7-solid:satellite',
    },
    { id: 'mapbox://styles/mapbox/satellite-v9', label: t('map.styles.satellite'), icon: 'fa7-solid:earth-americas' },
    { id: 'mapbox://styles/mapbox/streets-v12', label: t('map.styles.streets'), icon: 'fa7-solid:map' },
    { id: 'mapbox://styles/mapbox/dark-v11', label: t('map.styles.dark'), icon: 'fa7-solid:moon' },
]);

// Mapbox Place Search
const {
    query: searchQuery,
    results: searchResults,
    isSearching,
    searchError,
    onQueryInput,
    executeSearch,
    clearSearch,
} = useMapboxSearch(
    () => mapboxToken.value,
    () => (locale.value === 'pt-BR' ? 'pt' : 'en')
);

function parseCoordinatePair(latRaw, lngRaw) {
    if (latRaw === null || lngRaw === null || latRaw === '' || lngRaw === '') {
        return null;
    }
    const lat = Number(latRaw);
    const lng = Number(lngRaw);
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
        return null;
    }
    return { lat, lng };
}

function parseUrlState() {
    const params = new URLSearchParams(window.location.search);

    // Separated lat & long take precedence
    let coords = parseCoordinatePair(params.get('lat'), params.get('long') ?? params.get('lng'));

    // Fallback to combined lat-long=-33.01844, 26.78744
    if (!coords && params.has('lat-long')) {
        const parts = (params.get('lat-long') || '').split(',').map((s) => s.trim());
        if (parts.length === 2) {
            coords = parseCoordinatePair(parts[0], parts[1]);
        }
    }

    const zoomRaw = params.get('zoom');
    const parsedZoom = zoomRaw !== null && zoomRaw !== '' ? Number(zoomRaw) : null;
    const zoom =
        parsedZoom !== null && Number.isFinite(parsedZoom) && parsedZoom >= 0 && parsedZoom <= 22
            ? parsedZoom
            : coords
              ? 12
              : 2.5;

    return {
        coords,
        zoom,
        q: (params.get('q') || '').trim(),
        focus: Number(params.get('focus')) || null,
    };
}

let urlSyncTimer = null;

function syncUrlState() {
    if (urlSyncTimer) clearTimeout(urlSyncTimer);
    urlSyncTimer = setTimeout(() => {
        const url = new URL(window.location.href);
        url.searchParams.delete('lat-long');
        url.searchParams.delete('lng');

        if (map) {
            const center = map.getCenter();
            url.searchParams.set('lat', center.lat.toFixed(5));
            url.searchParams.set('long', center.lng.toFixed(5));
            url.searchParams.set('zoom', map.getZoom().toFixed(2));
        }

        const qTrimmed = searchQuery.value.trim();
        if (qTrimmed) {
            url.searchParams.set('q', qTrimmed);
        } else {
            url.searchParams.delete('q');
        }

        const wsSlug = page.props.auth?.currentWorkspace?.slug;
        if (wsSlug) {
            url.searchParams.set('workspace', wsSlug);
        }

        window.history.replaceState(window.history.state, '', url.toString());
    }, 200);
}

watch(searchQuery, () => {
    syncUrlState();
});

function selectSearchResult(item) {
    if (!map || !item.coordinates) return;

    if (searchMarker) {
        searchMarker.remove();
    }

    searchMarker = new mapboxgl.Marker({ color: '#10b981' })
        .setLngLat(item.coordinates)
        .setPopup(
            new mapboxgl.Popup({ offset: 20, className: 'geoearth-popup' }).setHTML(
                `<div class="text-xs font-semibold text-zinc-900">${escapeHtml(item.name)}</div>` +
                    (item.subtitle
                        ? `<div class="text-[11px] text-zinc-600 mt-0.5">${escapeHtml(item.subtitle)}</div>`
                        : '')
            )
        )
        .addTo(map);

    if (item.bbox && Array.isArray(item.bbox) && item.bbox.length === 4) {
        map.fitBounds(item.bbox, { padding: 80, maxZoom: 15, duration: 1400 });
    } else {
        map.flyTo({
            center: item.coordinates,
            zoom: 14,
            pitch: isTerrainEnabled.value ? 45 : 0,
            duration: 1400,
        });
    }

    searchMarker.togglePopup();
    searchResults.value = [];
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function stripHtml(html) {
    if (!html) return '';
    const tmp = document.createElement('div');
    tmp.innerHTML = html;
    return tmp.textContent || tmp.innerText || '';
}

function applyAtmosphereAndTerrain() {
    if (!map) return;

    map.setFog({
        color: 'rgb(186, 210, 235)',
        'high-color': 'rgb(36, 92, 223)',
        'horizon-blend': 0.02,
        'space-color': 'rgb(9, 9, 11)',
        'star-intensity': 0.55,
    });

    if (isTerrainEnabled.value) {
        if (!map.getSource('mapbox-dem')) {
            map.addSource('mapbox-dem', {
                type: 'raster-dem',
                url: 'mapbox://mapbox.mapbox-terrain-dem-v1',
                tileSize: 512,
                maxzoom: 14,
            });
        }
        map.setTerrain({ source: 'mapbox-dem', exaggeration: 1.4 });
    } else {
        map.setTerrain(null);
    }
}

async function ensureLayerParsed(layer) {
    if (parsedCache.has(layer.id)) {
        return parsedCache.get(layer.id);
    }

    const nextLoading = new Set(loadingLayerIds.value);
    nextLoading.add(layer.id);
    loadingLayerIds.value = nextLoading;
    layerError.value = '';

    try {
        const parsed = await fetchAndParseLayer(layer);
        parsedCache.set(layer.id, parsed);
        return parsed;
    } catch (err) {
        layerError.value = t('map.loadError', { name: layer.name, error: err.message });
        return null;
    } finally {
        const doneLoading = new Set(loadingLayerIds.value);
        doneLoading.delete(layer.id);
        loadingLayerIds.value = doneLoading;
    }
}

function getLayerIds(layerId) {
    return {
        source: `kml-src-${layerId}`,
        fill: `kml-fill-${layerId}`,
        line: `kml-line-${layerId}`,
        point: `kml-point-${layerId}`,
    };
}

function removeLayerFromMap(layerId) {
    if (!map) return;
    const ids = getLayerIds(layerId);
    for (const lid of [ids.point, ids.line, ids.fill]) {
        if (map.getLayer(lid)) {
            map.removeLayer(lid);
        }
    }
    if (map.getSource(ids.source)) {
        map.removeSource(ids.source);
    }
}

async function renderLayerOnMap(layer) {
    if (!map || !isMapReady.value) return;

    const shouldShow = isKmlMasterVisible.value && visibleLayerIds.value.has(layer.id);
    const ids = getLayerIds(layer.id);

    if (!shouldShow) {
        for (const lid of [ids.point, ids.line, ids.fill]) {
            if (map.getLayer(lid)) {
                map.setLayoutProperty(lid, 'visibility', 'none');
            }
        }
        return;
    }

    if (map.getSource(ids.source)) {
        for (const lid of [ids.point, ids.line, ids.fill]) {
            if (map.getLayer(lid)) {
                map.setLayoutProperty(lid, 'visibility', 'visible');
            }
        }
        return;
    }

    const parsed = await ensureLayerParsed(layer);
    if (!parsed || !map) return;

    // Re-check visibility after async fetch
    if (!isKmlMasterVisible.value || !visibleLayerIds.value.has(layer.id)) {
        return;
    }

    if (map.getSource(ids.source)) return;

    const color = layer.color || '#10b981';

    map.addSource(ids.source, {
        type: 'geojson',
        data: parsed.geojson,
    });

    map.addLayer({
        id: ids.fill,
        type: 'fill',
        source: ids.source,
        filter: ['==', ['geometry-type'], 'Polygon'],
        paint: {
            'fill-color': color,
            'fill-opacity': 0.28,
        },
    });

    map.addLayer({
        id: ids.line,
        type: 'line',
        source: ids.source,
        filter: ['in', ['geometry-type'], ['literal', ['LineString', 'Polygon', 'MultiLineString', 'MultiPolygon']]],
        paint: {
            'line-color': color,
            'line-width': 2.5,
            'line-opacity': 0.92,
        },
    });

    map.addLayer({
        id: ids.point,
        type: 'circle',
        source: ids.source,
        filter: ['==', ['geometry-type'], 'Point'],
        paint: {
            'circle-color': color,
            'circle-radius': 6,
            'circle-stroke-width': 2,
            'circle-stroke-color': '#ffffff',
        },
    });

    for (const lid of [ids.fill, ids.line, ids.point]) {
        map.on('mouseenter', lid, () => {
            if (map) map.getCanvas().style.cursor = 'pointer';
        });
        map.on('mouseleave', lid, () => {
            if (map) map.getCanvas().style.cursor = '';
        });
        map.on('click', lid, (e) => {
            const feature = e.features?.[0];
            if (!feature) return;

            const title = feature.properties?.name || layer.name;
            const rawDesc = feature.properties?.description || layer.description || '';
            const cleanDesc = stripHtml(rawDesc).slice(0, 260);

            if (activePopup) activePopup.remove();
            activePopup = new mapboxgl.Popup({ maxWidth: '300px' })
                .setLngLat(e.lngLat)
                .setHTML(
                    `<div class="text-xs font-bold text-zinc-900">${escapeHtml(title)}</div>` +
                        `<div class="text-[10px] font-medium text-emerald-700 mt-0.5">${escapeHtml(layer.name)} (${layer.file_type.toUpperCase()})</div>` +
                        (cleanDesc
                            ? `<p class="text-[11px] text-zinc-700 mt-1.5 leading-relaxed">${escapeHtml(cleanDesc)}</p>`
                            : '')
                )
                .addTo(map);
        });
    }
}

async function syncAllLayers() {
    for (const layer of props.layers) {
        await renderLayerOnMap(layer);
    }
}

function toggleLayerVisibility(layerId) {
    const next = new Set(visibleLayerIds.value);
    if (next.has(layerId)) {
        next.delete(layerId);
    } else {
        next.add(layerId);
    }
    visibleLayerIds.value = next;

    const layer = props.layers.find((l) => l.id === layerId);
    if (layer) {
        renderLayerOnMap(layer);
    }
}

function toggleFolderVisibility(ids, shouldShow) {
    const next = new Set(visibleLayerIds.value);
    for (const id of ids) {
        if (shouldShow) {
            next.add(id);
        } else {
            next.delete(id);
        }
    }
    visibleLayerIds.value = next;
    syncAllLayers();
}

function toggleAllLayers(show) {
    if (show) {
        visibleLayerIds.value = new Set(props.layers.map((l) => l.id));
        isKmlMasterVisible.value = true;
    } else {
        visibleLayerIds.value = new Set();
    }
    syncAllLayers();
}

function toggleMasterKml() {
    isKmlMasterVisible.value = !isKmlMasterVisible.value;
    syncAllLayers();
}

async function zoomToLayer(layer) {
    selectedLayerId.value = layer.id;

    if (!visibleLayerIds.value.has(layer.id)) {
        const next = new Set(visibleLayerIds.value);
        next.add(layer.id);
        visibleLayerIds.value = next;
    }
    if (!isKmlMasterVisible.value) {
        isKmlMasterVisible.value = true;
    }

    await renderLayerOnMap(layer);

    const parsed = await ensureLayerParsed(layer);
    if (!parsed || !parsed.bbox || !map) return;

    const [minLng, minLat, maxLng, maxLat] = parsed.bbox;
    if (minLng === maxLng && minLat === maxLat) {
        map.flyTo({
            center: [minLng, minLat],
            zoom: 15,
            pitch: isTerrainEnabled.value ? 45 : 0,
            duration: 1400,
        });
        return;
    }

    map.fitBounds(
        [
            [minLng, minLat],
            [maxLng, maxLat],
        ],
        {
            padding: 90,
            maxZoom: 16,
            pitch: isTerrainEnabled.value ? 40 : 0,
            duration: 1400,
        }
    );
}

function switchStyle(styleId) {
    if (!map || activeStyle.value === styleId) return;
    activeStyle.value = styleId;
    map.setStyle(styleId);
}

function toggleTerrain() {
    isTerrainEnabled.value = !isTerrainEnabled.value;
    applyAtmosphereAndTerrain();
}

const coordsCopied = ref(false);

async function copyCoordinates() {
    const coordsText = `${cursorCoords.value.lat.toFixed(5)}, ${cursorCoords.value.lng.toFixed(5)}`;
    try {
        await navigator.clipboard.writeText(coordsText);
        coordsCopied.value = true;
        toast.success(t('map.coords.copiedToast', { coords: coordsText }), 2500);
        setTimeout(() => {
            coordsCopied.value = false;
        }, 1800);
    } catch {
        // Ignore clipboard permission errors
    }
}

function resetGlobeView() {
    if (!map) return;
    map.flyTo({
        center: [-47.9292, -15.7801],
        zoom: 2.5,
        pitch: 0,
        bearing: 0,
        duration: 1400,
    });
}

onMounted(() => {
    if (!mapboxToken.value || !mapContainer.value) return;

    const initialState = parseUrlState();
    if (initialState.q) {
        searchQuery.value = initialState.q;
    }

    const initialCenter = initialState.coords
        ? [initialState.coords.lng, initialState.coords.lat]
        : [-47.9292, -15.7801];

    cursorCoords.value = {
        lng: initialCenter[0],
        lat: initialCenter[1],
        zoom: initialState.zoom,
        pitch: 0,
    };

    mapboxgl.accessToken = mapboxToken.value;
    map = new mapboxgl.Map({
        container: mapContainer.value,
        style: activeStyle.value,
        projection: 'globe',
        center: initialCenter,
        zoom: initialState.zoom,
        pitch: 0,
        bearing: 0,
    });

    map.addControl(new mapboxgl.NavigationControl({ visualizePitch: true }), 'bottom-right');

    map.on('mousemove', (e) => {
        cursorCoords.value = {
            lng: e.lngLat.lng,
            lat: e.lngLat.lat,
            zoom: map.getZoom(),
            pitch: map.getPitch(),
        };
    });

    map.on('zoom', () => {
        if (!map) return;
        cursorCoords.value.zoom = map.getZoom();
        cursorCoords.value.pitch = map.getPitch();
    });

    map.on('moveend', () => {
        syncUrlState();
    });

    map.on('style.load', async () => {
        isMapReady.value = true;
        applyAtmosphereAndTerrain();
        await syncAllLayers();

        // Normalize URL on initial load if lat-long or coords were present
        if (initialState.coords || initialState.q) {
            syncUrlState();
        }

        // Check if ?focus=<id> was passed
        if (initialState.focus) {
            const target = props.layers.find((l) => l.id === initialState.focus);
            if (target) {
                await zoomToLayer(target);
                return;
            }
        }

        // If ?q= was passed without explicit coordinates, search and fly to top result
        if (initialState.q && !initialState.coords) {
            await executeSearch(initialState.q);
            if (searchResults.value.length > 0) {
                selectSearchResult(searchResults.value[0]);
            }
        }
    });
});

watch(
    () => props.layers,
    (newLayers, oldLayers) => {
        if (Array.isArray(oldLayers)) {
            for (const old of oldLayers) {
                removeLayerFromMap(old.id);
            }
        }
        selectedLayerId.value = null;
        visibleLayerIds.value = new Set((newLayers || []).filter((l) => l.is_visible).map((l) => l.id));
        syncUrlState();
        if (isMapReady.value) {
            syncAllLayers();
        }
    }
);

onBeforeUnmount(() => {
    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <Head :title="t('map.headTitle')" />

    <div class="relative h-screen w-screen overflow-hidden bg-zinc-950 text-zinc-100">
        <!-- Mapbox Canvas -->
        <div ref="mapContainer" class="h-full w-full"></div>

        <!-- Missing API Key Notice -->
        <div
            v-if="!mapboxToken"
            class="absolute inset-0 z-30 flex items-center justify-center bg-zinc-950/90 p-6 backdrop-blur-md"
        >
            <div class="max-w-md rounded-2xl border border-zinc-800 bg-zinc-900/95 p-6 shadow-2xl">
                <div class="flex items-center gap-3 text-amber-400">
                    <iconify-icon icon="fa7-solid:triangle-exclamation" class="text-xl"></iconify-icon>
                    <h2 class="text-sm font-bold uppercase tracking-wider">{{ t('map.missingKeyTitle') }}</h2>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-zinc-300">
                    {{ t('map.missingKeyDesc') }}
                    <code class="rounded bg-zinc-800 px-1.5 py-0.5 font-mono text-emerald-300">.env</code>
                    :
                </p>
                <pre class="mt-3 rounded-lg border border-zinc-800 bg-zinc-950 p-3 font-mono text-xs text-emerald-400">
MAPBOX_API_KEY=pk.eyJ1...</pre
                >
                <p class="mt-3 text-[11px] text-zinc-400">
                    {{ t('map.missingKeyFooter') }}
                    <code class="font-mono text-zinc-300">config/services.php</code>
                    (
                    <code class="font-mono text-zinc-300">services.mapbox.token</code>
                    ).
                </p>
                <div class="mt-5 flex justify-end">
                    <Link
                        href="/layer-config"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500"
                    >
                        <iconify-icon icon="fa7-solid:folder-tree" class="text-xs"></iconify-icon>
                        {{ t('map.goToManager') }}
                    </Link>
                </div>
            </div>
        </div>

        <!-- Top Floating HUD -->
        <header
            class="pointer-events-none absolute inset-x-0 top-0 z-30 flex flex-wrap items-center justify-between gap-1.5 p-2.5 xl:flex-nowrap"
        >
            <!-- Left: Brand + Sidebar Toggle + Search -->
            <div class="pointer-events-auto flex flex-wrap items-center gap-1.5">
                <Link
                    href="/"
                    class="flex items-center gap-1.5 rounded-xl border border-zinc-800/80 bg-zinc-900/90 px-2.5 py-1.5 shadow-xl backdrop-blur-xl"
                >
                    <iconify-icon icon="fa7-solid:earth-americas" class="text-base text-emerald-400"></iconify-icon>
                    <span class="text-xs font-bold tracking-wide text-white">GeoEarth</span>
                    <span class="hidden rounded-md bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-300 xl:inline">
                        KML/KMZ
                    </span>
                </Link>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-2.5 py-1.5 text-xs font-semibold shadow-xl backdrop-blur-xl transition-all duration-150 active:scale-[0.98]"
                    :class="[
                        {
                            'border-emerald-500/40 bg-emerald-500/15 text-emerald-200': isSidebarOpen,
                            'border-zinc-800/80 bg-zinc-900/90 text-zinc-300 hover:bg-zinc-800': !isSidebarOpen,
                        },
                    ]"
                    :title="t('map.placesCount', { count: layers.length })"
                    @click="isSidebarOpen = !isSidebarOpen"
                >
                    <iconify-icon icon="fa7-solid:layer-group" class="text-xs"></iconify-icon>
                    <span class="hidden sm:inline">{{ t('map.placesCount', { count: layers.length }) }}</span>
                </button>

                <!-- Mapbox Place Search -->
                <div class="relative w-44 shrink-0 sm:w-56 xl:w-64 2xl:w-72">
                    <div
                        class="flex h-8 items-center rounded-xl border border-zinc-800/80 bg-zinc-900/90 px-2.5 shadow-xl backdrop-blur-xl focus-within:border-emerald-500/60 focus-within:ring-1 focus-within:ring-emerald-500/40"
                    >
                        <iconify-icon
                            icon="fa7-solid:magnifying-glass"
                            class="mr-2 shrink-0 text-xs text-zinc-400"
                        ></iconify-icon>
                        <input
                            :value="searchQuery"
                            type="text"
                            :placeholder="t('map.searchPlaceholder')"
                            class="min-w-0 flex-1 bg-transparent text-xs text-zinc-100 placeholder-zinc-500 focus:outline-none"
                            @input="onQueryInput($event.target.value)"
                        />
                        <span class="ml-1.5 flex h-4 w-4 shrink-0 items-center justify-center">
                            <iconify-icon
                                v-if="isSearching"
                                icon="fa7-solid:spinner"
                                class="animate-spin text-xs text-emerald-400"
                            ></iconify-icon>
                            <button
                                v-else-if="searchQuery"
                                type="button"
                                class="flex h-4 w-4 items-center justify-center text-zinc-400 hover:text-zinc-200"
                                @click="clearSearch"
                            >
                                <iconify-icon icon="fa7-solid:xmark" class="text-xs"></iconify-icon>
                            </button>
                        </span>
                    </div>

                    <!-- Search Results Dropdown -->
                    <div
                        v-if="searchResults.length > 0 || searchError"
                        class="absolute left-0 right-0 top-full z-30 mt-1.5 overflow-hidden rounded-xl border border-zinc-800 bg-zinc-900/95 shadow-2xl backdrop-blur-xl"
                    >
                        <div v-if="searchError" class="px-3 py-2 text-xs text-rose-400">
                            {{ searchError }}
                        </div>
                        <button
                            v-for="item in searchResults"
                            :key="item.id"
                            type="button"
                            class="flex w-full items-start gap-2 border-b border-zinc-800/60 px-3 py-2 text-left transition hover:bg-zinc-800/80 last:border-b-0"
                            @click="selectSearchResult(item)"
                        >
                            <iconify-icon
                                icon="fa7-solid:location-dot"
                                class="mt-0.5 shrink-0 text-xs text-emerald-400"
                            ></iconify-icon>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-xs font-semibold text-zinc-100">{{ item.name }}</div>
                                <div v-if="item.subtitle" class="truncate text-[10px] text-zinc-400">
                                    {{ item.subtitle }}
                                </div>
                            </div>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right: Master KML/KMZ Toggler + Terrain + Cadastro Link -->
            <div class="pointer-events-auto flex flex-wrap items-center gap-1.5">
                <!-- Toggler to view/hide KML & KMZ -->
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-2.5 py-1.5 text-xs font-semibold shadow-xl backdrop-blur-xl transition-all duration-150 active:scale-[0.98]"
                    :class="[
                        {
                            'border-emerald-500/50 bg-emerald-600/90 text-white hover:bg-emerald-500':
                                isKmlMasterVisible,
                            'border-zinc-700 bg-zinc-900/90 text-zinc-300 hover:bg-zinc-800': !isKmlMasterVisible,
                        },
                    ]"
                    :title="isKmlMasterVisible ? t('map.kmlVisible') : t('map.kmlHidden')"
                    @click="toggleMasterKml"
                >
                    <iconify-icon
                        :icon="isKmlMasterVisible ? 'fa7-solid:eye' : 'fa7-solid:eye-slash'"
                        class="text-xs"
                    ></iconify-icon>
                    <span class="hidden 2xl:inline">
                        {{ isKmlMasterVisible ? t('map.kmlVisible') : t('map.kmlHidden') }}
                    </span>
                </button>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold shadow-xl backdrop-blur-xl transition-all duration-150 active:scale-[0.98]"
                    :class="[
                        {
                            'border-sky-500/40 bg-sky-500/20 text-sky-200': isTerrainEnabled,
                            'border-zinc-800/80 bg-zinc-900/90 text-zinc-300 hover:bg-zinc-800': !isTerrainEnabled,
                        },
                    ]"
                    :title="t('map.toggleTerrain')"
                    @click="toggleTerrain"
                >
                    <iconify-icon icon="fa7-solid:mountain" class="text-xs"></iconify-icon>
                    3D
                </button>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-zinc-800/80 bg-zinc-900/90 px-2.5 py-1.5 text-xs font-semibold text-zinc-300 shadow-xl backdrop-blur-xl transition hover:bg-zinc-800"
                    :title="t('map.resetGlobe')"
                    @click="resetGlobeView"
                >
                    <iconify-icon icon="fa7-solid:globe" class="text-xs"></iconify-icon>
                </button>

                <LanguageSwitcher />

                <Link
                    href="/layer-config"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-zinc-700/80 bg-zinc-900/90 px-2.5 py-1.5 text-xs font-semibold text-zinc-100 shadow-xl backdrop-blur-xl transition hover:border-emerald-500/50 hover:bg-zinc-800"
                    :title="t('map.manageLayers')"
                >
                    <iconify-icon icon="fa7-solid:folder-plus" class="text-xs text-emerald-400"></iconify-icon>
                    <span class="hidden xl:inline">{{ t('map.manageLayers') }}</span>
                </Link>

                <ProfileMenu v-if="authUser" />
                <Link
                    v-else
                    href="/login"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-500/40 bg-emerald-600/90 px-3 py-1.5 text-xs font-semibold text-white shadow-xl backdrop-blur-xl transition hover:bg-emerald-500"
                >
                    <iconify-icon icon="fa7-solid:right-to-bracket" class="text-xs"></iconify-icon>
                    Login
                </Link>
            </div>
        </header>

        <!-- Left Collapsible Sidebar (Lugares & Pastas) -->
        <aside
            v-if="isSidebarOpen"
            class="absolute bottom-4 left-3 top-24 z-20 flex w-80 flex-col overflow-hidden rounded-2xl border border-zinc-800/80 bg-zinc-900/90 shadow-2xl backdrop-blur-xl"
        >
            <div class="flex items-center justify-between border-b border-zinc-800/80 px-3.5 py-2.5">
                <div class="flex items-center gap-2">
                    <iconify-icon icon="fa7-solid:folder-tree" class="text-xs text-emerald-400"></iconify-icon>
                    <span class="text-xs font-bold uppercase tracking-wider text-zinc-200">
                        {{ t('map.sidebarTitle') }}
                    </span>
                </div>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        class="rounded px-1.5 py-0.5 text-[10px] font-medium text-zinc-400 hover:bg-zinc-800 hover:text-emerald-300"
                        @click="toggleAllLayers(true)"
                    >
                        {{ t('map.selectAll') }}
                    </button>
                    <button
                        type="button"
                        class="rounded px-1.5 py-0.5 text-[10px] font-medium text-zinc-400 hover:bg-zinc-800 hover:text-zinc-200"
                        @click="toggleAllLayers(false)"
                    >
                        {{ t('map.selectNone') }}
                    </button>
                    <button
                        type="button"
                        class="ml-1 flex h-5 w-5 items-center justify-center rounded text-zinc-400 transition hover:bg-zinc-800 hover:text-zinc-100"
                        title="Ocultar painel"
                        @click="isSidebarOpen = false"
                    >
                        <iconify-icon icon="fa7-solid:xmark" class="text-[11px]"></iconify-icon>
                    </button>
                </div>
            </div>

            <div
                v-if="layerError"
                class="border-b border-rose-500/30 bg-rose-500/10 px-3 py-2 text-[11px] text-rose-300"
            >
                {{ layerError }}
            </div>

            <!-- Workspace Switcher (when logged in) -->
            <div v-if="authUser" class="border-b border-zinc-800/80 bg-zinc-950/60 px-2.5 py-2">
                <WorkspaceSwitcher class="w-full justify-between" />
            </div>

            <!-- Sidebar Filter Bar -->
            <div class="space-y-1.5 border-b border-zinc-800/80 bg-zinc-950/40 px-2.5 py-2">
                <div
                    class="flex items-center rounded-lg border border-zinc-800 bg-zinc-950 px-2 py-1 focus-within:border-emerald-500/60 focus-within:ring-1 focus-within:ring-emerald-500/40"
                >
                    <iconify-icon icon="fa7-solid:filter" class="mr-1.5 text-[10px] text-zinc-500"></iconify-icon>
                    <input
                        v-model="sidebarFilterQuery"
                        type="text"
                        :placeholder="t('map.filterPlaceholder')"
                        class="w-full bg-transparent text-[11px] text-zinc-100 placeholder-zinc-500 focus:outline-none"
                    />
                    <button
                        v-if="sidebarFilterQuery"
                        type="button"
                        class="ml-1 text-zinc-500 hover:text-zinc-200"
                        @click="sidebarFilterQuery = ''"
                    >
                        <iconify-icon icon="fa7-solid:xmark" class="text-[10px]"></iconify-icon>
                    </button>
                </div>

                <select
                    v-model="sidebarFilterFolderId"
                    class="w-full rounded-lg border border-zinc-800 bg-zinc-950 px-2 py-1 text-[11px] text-zinc-300 focus:border-emerald-500/60 focus:outline-none focus:ring-1 focus:ring-emerald-500/40"
                >
                    <option value="all">{{ t('map.filterAllFolders') }}</option>
                    <option value="none">{{ t('map.filterRootOnly') }}</option>
                    <option v-for="folder in folders" :key="`sidebar-filter-${folder.id}`" :value="String(folder.id)">
                        {{ folder.name }}
                    </option>
                </select>
            </div>

            <!-- Drop to Root Zone (shown while dragging) -->
            <div
                v-if="dragItem"
                class="mx-2 mt-2 flex items-center justify-center gap-1.5 rounded-lg border border-dashed px-2.5 py-2 text-[11px] font-medium transition-colors"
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

            <div class="flex-1 space-y-1 overflow-y-auto p-2">
                <div class="w-full flex flex-col items-end justify-center">
                    <Link
                        class="inline-flex items-center rounded-lg bg-emerald-600 px-1.5 py-1 text-xs font-semibold text-white transition hover:bg-emerald-500"
                        href="/layer-config"
                        :title="t('layers.uploadSection')"
                    >
                        <iconify-icon icon="fa7-solid:plus" class="text-[11px]"></iconify-icon>
                    </Link>
                </div>
                <div
                    v-if="folderTree.length === 0 && rootLayers.length === 0"
                    class="flex flex-col items-center justify-center px-4 py-10 text-center"
                >
                    <iconify-icon icon="fa7-solid:map-location-dot" class="text-2xl text-zinc-600"></iconify-icon>
                    <p class="mt-2 text-xs font-medium text-zinc-400">
                        {{
                            sidebarFilterQuery || sidebarFilterFolderId !== 'all'
                                ? t('map.emptyFilter')
                                : t('map.emptyTitle')
                        }}
                    </p>
                    <Link
                        v-if="!sidebarFilterQuery && sidebarFilterFolderId === 'all'"
                        href="/layer-config"
                        class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500"
                    >
                        <iconify-icon icon="fa7-solid:upload" class="text-xs"></iconify-icon>
                        {{ t('map.uploadBtn') }}
                    </Link>
                </div>

                <!-- Folder Tree -->
                <LayerTreeNode
                    v-for="node in folderTree"
                    :key="`root-folder-${node.id}`"
                    :node="node"
                    :visible-layer-ids="visibleLayerIds"
                    :selected-layer-id="selectedLayerId"
                    :loading-layer-ids="loadingLayerIds"
                    :drag-item="dragItem"
                    @toggle-layer="toggleLayerVisibility"
                    @toggle-folder="toggleFolderVisibility"
                    @zoom-layer="zoomToLayer"
                    @drag-start="startDrag"
                    @drag-end="endDrag"
                    @drop-into-folder="dropIntoFolder"
                    @drop-folder-edge="dropOnFolderEdge"
                    @drop-on-layer="dropOnLayer"
                />

                <!-- Root (ungrouped) layers -->
                <div
                    v-for="layer in rootLayers"
                    :key="`root-layer-${layer.id}`"
                    draggable="true"
                    class="group flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-xs transition-all duration-150"
                    :class="[
                        {
                            'bg-emerald-500/15 text-emerald-200 ring-1 ring-emerald-500/30':
                                selectedLayerId === layer.id,
                            'text-zinc-300 hover:bg-zinc-800/60': selectedLayerId !== layer.id,
                            'border-t-2 border-emerald-400':
                                rootLayerDropTarget?.id === layer.id && rootLayerDropTarget?.position === 'before',
                            'border-b-2 border-emerald-400':
                                rootLayerDropTarget?.id === layer.id && rootLayerDropTarget?.position === 'after',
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
                    <button
                        type="button"
                        class="flex h-4 w-4 shrink-0 items-center justify-center rounded border transition-colors"
                        :class="[
                            {
                                'border-emerald-500 bg-emerald-500 text-zinc-950': visibleLayerIds.has(layer.id),
                                'border-zinc-700 bg-zinc-900 text-transparent hover:border-zinc-500':
                                    !visibleLayerIds.has(layer.id),
                            },
                        ]"
                        @click.stop="toggleLayerVisibility(layer.id)"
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
                        @click="zoomToLayer(layer)"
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
                        @click.stop="zoomToLayer(layer)"
                    >
                        <iconify-icon icon="fa7-solid:crosshairs" class="text-[11px]"></iconify-icon>
                    </button>
                </div>
            </div>

            <!-- Selected Layer Info Footer -->
            <div v-if="selectedLayer" class="border-t border-zinc-800/80 bg-zinc-950/60 p-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="truncate text-xs font-semibold text-white">{{ selectedLayer.name }}</div>
                        <div v-if="selectedLayer.description" class="mt-0.5 line-clamp-2 text-[11px] text-zinc-400">
                            {{ selectedLayer.description }}
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-emerald-500"
                        @click="zoomToLayer(selectedLayer)"
                    >
                        <iconify-icon icon="fa7-solid:crosshairs" class="text-[10px]"></iconify-icon>
                        {{ t('map.zoomBtn') }}
                    </button>
                </div>
            </div>
        </aside>

        <!-- Bottom-Left Style Switcher -->
        <div
            class="absolute bottom-4 z-20 flex items-center gap-1 rounded-xl border border-zinc-800/80 bg-zinc-900/90 p-1 shadow-xl backdrop-blur-xl transition-all"
            :class="[
                {
                    'left-[21rem]': isSidebarOpen,
                    'left-3': !isSidebarOpen,
                },
            ]"
        >
            <button
                v-for="style in mapStyles"
                :key="style.id"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-medium transition"
                :class="[
                    {
                        'bg-emerald-600 text-white shadow-xs': activeStyle === style.id,
                        'text-zinc-400 hover:bg-zinc-800 hover:text-zinc-200': activeStyle !== style.id,
                    },
                ]"
                @click="switchStyle(style.id)"
            >
                <iconify-icon :icon="style.icon" class="text-[11px]"></iconify-icon>
                <span class="hidden md:inline">{{ style.label }}</span>
            </button>
        </div>

        <!-- Bottom-Right Coordinates Readout -->
        <div
            class="group pointer-events-auto absolute bottom-4 right-14 z-20 hidden rounded-xl border border-zinc-800/80 bg-zinc-900/85 px-3 py-1.5 font-mono text-[11px] text-zinc-300 shadow-xl backdrop-blur-xl sm:flex sm:items-center sm:gap-3"
        >
            <span>{{ t('map.coords.lat') }}: {{ cursorCoords.lat.toFixed(5) }}</span>
            <span>{{ t('map.coords.lng') }}: {{ cursorCoords.lng.toFixed(5) }}</span>
            <span>{{ t('map.coords.zoom') }}: {{ cursorCoords.zoom.toFixed(1) }}</span>

            <button
                type="button"
                class="hidden items-center gap-1 rounded-md border border-zinc-700/80 bg-zinc-800/90 px-1.5 py-0.5 text-[10px] font-sans font-semibold text-zinc-200 transition hover:border-emerald-500/50 hover:text-emerald-300 group-hover:inline-flex"
                :title="t('map.coords.copyTooltip')"
                @click="copyCoordinates"
            >
                <iconify-icon
                    :icon="coordsCopied ? 'fa7-solid:check' : 'fa7-solid:copy'"
                    :class="{ 'text-emerald-400': coordsCopied }"
                    class="text-[10px]"
                ></iconify-icon>
            </button>
        </div>
    </div>
</template>
