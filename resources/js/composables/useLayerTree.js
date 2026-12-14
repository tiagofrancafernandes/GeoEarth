import { computed } from 'vue';

export function useLayerTree(foldersRef, layersRef) {
    const folderTree = computed(() => {
        const folders = foldersRef.value || [];
        const layers = layersRef.value || [];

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

        return roots;
    });

    const rootLayers = computed(() => {
        const layers = layersRef.value || [];
        return layers.filter((layer) => !layer.folder_id);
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
