import { computed } from 'vue';

export function useLayerTree(foldersRef, layersRef, filterOptions = null) {
    const folderTree = computed(() => {
        const folders = [...(foldersRef.value || [])].sort(
            (a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.name.localeCompare(b.name)
        );
        const layers = [...(layersRef.value || [])].sort(
            (a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.name.localeCompare(b.name)
        );

        const folderMap = new Map();
        for (const folder of folders) {
            folderMap.set(folder.id, {
                ...folder,
                children: [],
                layers: [],
            });
        }

        for (const layer of layers) {
            if (layer.folder_id && folderMap.has(layer.folder_id)) {
                folderMap.get(layer.folder_id).layers.push(layer);
            }
        }

        const roots = [];
        for (const node of folderMap.values()) {
            if (node.parent_id && folderMap.has(node.parent_id)) {
                folderMap.get(node.parent_id).children.push(node);
            } else {
                roots.push(node);
            }
        }

        const query = filterOptions?.query?.value?.trim().toLowerCase() || '';
        const folderId = filterOptions?.folderId?.value ?? 'all';

        if (folderId === 'none') {
            return [];
        }

        function filterNode(node) {
            const folderMatches = !query || node.name.toLowerCase().includes(query);
            const matchedLayers = query
                ? node.layers.filter(
                      (l) =>
                          l.name.toLowerCase().includes(query) ||
                          (l.file_name && l.file_name.toLowerCase().includes(query))
                  )
                : node.layers;

            const matchedChildren = node.children
                .map(filterNode)
                .filter(Boolean);

            if (folderId !== 'all') {
                const targetId = Number(folderId);
                if (node.id === targetId) {
                    return {
                        ...node,
                        layers: query && !folderMatches ? matchedLayers : node.layers,
                        children: matchedChildren,
                    };
                }
                return matchedChildren.length > 0
                    ? { ...node, layers: [], children: matchedChildren }
                    : null;
            }

            if (!query || folderMatches || matchedLayers.length > 0 || matchedChildren.length > 0) {
                return {
                    ...node,
                    layers: folderMatches ? node.layers : matchedLayers,
                    children: matchedChildren,
                };
            }

            return null;
        }

        return roots.map(filterNode).filter(Boolean);
    });

    const rootLayers = computed(() => {
        const layers = [...(layersRef.value || [])]
            .filter((layer) => !layer.folder_id)
            .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.name.localeCompare(b.name));

        const folderId = filterOptions?.folderId?.value ?? 'all';
        if (folderId !== 'all' && folderId !== 'none') {
            return [];
        }

        const query = filterOptions?.query?.value?.trim().toLowerCase() || '';
        if (!query) {
            return layers;
        }

        return layers.filter(
            (l) =>
                l.name.toLowerCase().includes(query) ||
                (l.file_name && l.file_name.toLowerCase().includes(query))
        );
    });

    function collectFolderLayerIds(folderNode) {
        const ids = folderNode.layers.map((l) => l.id);
        for (const child of folderNode.children) {
            ids.push(...collectFolderLayerIds(child));
        }
        return ids;
    }

    return {
        folderTree,
        rootLayers,
        collectFolderLayerIds,
    };
}
