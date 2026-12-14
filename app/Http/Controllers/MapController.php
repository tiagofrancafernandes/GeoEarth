<?php

namespace App\Http\Controllers;

use App\Models\GeoFolder;
use App\Models\GeoLayer;
use App\Support\WorkspaceContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MapController extends Controller
{
    public function index(Request $request): Response
    {
        $workspace = WorkspaceContext::resolve($request);

        $allFolders = GeoFolder::query()
            ->when(
                $workspace !== null,
                fn ($q) => $q->where('workspace_id', $workspace->id),
                fn ($q) => $q->whereNull('workspace_id')
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $folderMap = $allFolders->keyBy('id');
        $visibleFolderIds = $allFolders
            ->filter(function (GeoFolder $folder) use ($folderMap): bool {
                $current = $folder;
                $visited = [];

                while ($current !== null) {
                    if (! $current->show_on_home || in_array($current->id, $visited, true)) {
                        return false;
                    }
                    $visited[] = $current->id;
                    $current = $current->parent_id ? $folderMap->get($current->parent_id) : null;
                }

                return true;
            })
            ->pluck('id')
            ->all();

        $visibleFolders = $allFolders->whereIn('id', $visibleFolderIds)->values();

        $visibleLayers = GeoLayer::query()
            ->when(
                $workspace !== null,
                fn ($q) => $q->where('workspace_id', $workspace->id),
                fn ($q) => $q->whereNull('workspace_id')
            )
            ->where('show_on_home', true)
            ->where(function ($query) use ($visibleFolderIds): void {
                $query->whereNull('folder_id')
                    ->orWhereIn('folder_id', $visibleFolderIds);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Map/Index', [
            'folders' => $visibleFolders,
            'layers' => $visibleLayers,
        ]);
    }
}
