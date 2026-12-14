import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

export function useDragDropTree(foldersRef, layersRef) {
    const dragItem = ref(null);

    function isDescendant(folderId, potentialDescendantId) {
        if (!potentialDescendantId) return false;
        if (folderId === potentialDescendantId) return true;

        const folderMap = new Map((foldersRef.value || []).map((f) => [f.id, f]));
        let current = folderMap.get(potentialDescendantId);
        const visited = new Set([folderId]);

        while (current) {
            if (visited.has(current.id)) return true;
            visited.add(current.id);
            current = current.parent_id ? folderMap.get(current.parent_id) : null;
        }

        return false;
    }

    function startDrag(item, event) {
        dragItem.value = item;
        if (event?.dataTransfer) {
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', JSON.stringify(item));
        }
    }

    function endDrag() {
        dragItem.value = null;
    }

    function commitFolderReorder(items) {
        if (!items.length) return;
        router.post(
            '/folders/reorder',
            { items },
            { preserveScroll: true, preserveState: true }
        );
    }

    function commitLayerReorder(items) {
        if (!items.length) return;
        router.post(
            '/layers/reorder',
            { items },
            { preserveScroll: true, preserveState: true }
        );
    }

    function dropIntoFolder(targetFolderId) {
        const item = dragItem.value;
        if (!item) return;

        if (item.type === 'folder') {
            if (isDescendant(item.id, targetFolderId)) {
                endDrag();
                return;
            }
            const siblings = (foldersRef.value || [])
                .filter((f) => f.parent_id === targetFolderId && f.id !== item.id)
                .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));

            const payload = [
                ...siblings.map((f, idx) => ({ id: f.id, parent_id: targetFolderId, sort_order: idx })),
                { id: item.id, parent_id: targetFolderId, sort_order: siblings.length },
            ];
            commitFolderReorder(payload);
        } else if (item.type === 'layer') {
            const siblings = (layersRef.value || [])
                .filter((l) => l.folder_id === targetFolderId && l.id !== item.id)
                .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));

            const payload = [
                ...siblings.map((l, idx) => ({ id: l.id, folder_id: targetFolderId, sort_order: idx })),
                { id: item.id, folder_id: targetFolderId, sort_order: siblings.length },
            ];
            commitLayerReorder(payload);
        }

        endDrag();
    }

    function dropOnFolderEdge(targetFolder, position) {
        const item = dragItem.value;
        if (!item || item.type !== 'folder' || item.id === targetFolder.id) {
            endDrag();
            return;
        }

        const targetParentId = targetFolder.parent_id ?? null;
        if (targetParentId !== null && isDescendant(item.id, targetParentId)) {
            endDrag();
            return;
        }

        const siblings = (foldersRef.value || [])
            .filter((f) => (f.parent_id ?? null) === targetParentId && f.id !== item.id)
            .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));

        const targetIdx = siblings.findIndex((f) => f.id === targetFolder.id);
        const insertIdx = position === 'before' ? Math.max(0, targetIdx) : targetIdx + 1;

        const reordered = [...siblings];
        reordered.splice(insertIdx, 0, { id: item.id });

        const payload = reordered.map((f, idx) => ({
            id: f.id,
            parent_id: targetParentId,
            sort_order: idx,
        }));

        commitFolderReorder(payload);
        endDrag();
    }

    function dropOnLayer(targetLayer, position) {
        const item = dragItem.value;
        if (!item || item.type !== 'layer' || item.id === targetLayer.id) {
            endDrag();
            return;
        }

        const targetFolderId = targetLayer.folder_id ?? null;
        const siblings = (layersRef.value || [])
            .filter((l) => (l.folder_id ?? null) === targetFolderId && l.id !== item.id)
            .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));

        const targetIdx = siblings.findIndex((l) => l.id === targetLayer.id);
        const insertIdx = position === 'before' ? Math.max(0, targetIdx) : targetIdx + 1;

        const reordered = [...siblings];
        reordered.splice(insertIdx, 0, { id: item.id });

        const payload = reordered.map((l, idx) => ({
            id: l.id,
            folder_id: targetFolderId,
            sort_order: idx,
        }));

        commitLayerReorder(payload);
        endDrag();
    }

    function dropToRoot() {
        const item = dragItem.value;
        if (!item) return;

        if (item.type === 'folder') {
            dropIntoFolder(null);
            return;
        }

        if (item.type === 'layer') {
            dropIntoFolder(null);
        }
    }

    return {
        dragItem,
        startDrag,
        endDrag,
        dropIntoFolder,
        dropOnFolderEdge,
        dropOnLayer,
        dropToRoot,
    };
}
