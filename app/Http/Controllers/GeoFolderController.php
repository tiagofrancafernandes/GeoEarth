<?php

namespace App\Http\Controllers;

use App\Models\GeoFolder;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GeoFolderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $workspace = $this->authorizeEdit($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:geo_folders,id'],
            'color' => ['nullable', 'string', 'max:32'],
            'show_on_home' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['parent_id'])) {
            $parent = GeoFolder::findOrFail($validated['parent_id']);
            abort_unless((int) $parent->workspace_id === (int) $workspace->id, 403);
        }

        $maxOrder = GeoFolder::query()
            ->where('workspace_id', $workspace->id)
            ->where('parent_id', $validated['parent_id'] ?? null)
            ->max('sort_order') ?? -1;

        GeoFolder::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'parent_id' => $validated['parent_id'] ?? null,
            'color' => $validated['color'] ?? '#10b981',
            'sort_order' => $maxOrder + 1,
            'show_on_home' => $validated['show_on_home'] ?? true,
        ]);

        return back()->with('success', __('Folder created successfully.'));
    }

    public function update(Request $request, GeoFolder $folder): RedirectResponse
    {
        $workspace = $this->authorizeEdit($request);
        abort_unless((int) $folder->workspace_id === (int) $workspace->id, 403);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:geo_folders,id'],
            'color' => ['nullable', 'string', 'max:32'],
            'is_expanded' => ['sometimes', 'boolean'],
            'show_on_home' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['parent_id']) && $this->wouldCreateCycle($folder->id, (int) $validated['parent_id'])) {
            return back()->with('error', __('A folder cannot be moved inside itself.'));
        }

        $folder->update($validated);

        return back()->with('success', __('Folder updated successfully.'));
    }

    public function reorder(Request $request): RedirectResponse
    {
        $workspace = $this->authorizeEdit($request);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:geo_folders,id'],
            'items.*.parent_id' => ['nullable', 'integer', 'exists:geo_folders,id'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($validated['items'] as $item) {
            if ($item['parent_id'] !== null && $this->wouldCreateCycle((int) $item['id'], (int) $item['parent_id'])) {
                return back()->with('error', __('A folder cannot be moved inside itself.'));
            }
        }

        DB::transaction(function () use ($validated, $workspace): void {
            foreach ($validated['items'] as $item) {
                GeoFolder::query()
                    ->where('id', $item['id'])
                    ->where('workspace_id', $workspace->id)
                    ->update([
                        'parent_id' => $item['parent_id'],
                        'sort_order' => $item['sort_order'],
                    ]);
            }
        });

        return back();
    }

    public function toggleHome(Request $request, GeoFolder $folder): RedirectResponse
    {
        $workspace = $this->authorizeEdit($request);
        abort_unless((int) $folder->workspace_id === (int) $workspace->id, 403);

        $folder->update([
            'show_on_home' => ! $folder->show_on_home,
        ]);

        return back();
    }

    public function destroy(Request $request, GeoFolder $folder): RedirectResponse
    {
        $workspace = $this->authorizeEdit($request);
        abort_unless((int) $folder->workspace_id === (int) $workspace->id, 403);

        $folder->delete();

        return back()->with('success', __('Folder deleted successfully.'));
    }

    private function authorizeEdit(Request $request): Workspace
    {
        $workspace = WorkspaceContext::resolve($request);
        abort_unless($workspace && $request->user()?->canEditInWorkspace($workspace), 403);

        return $workspace;
    }

    private function wouldCreateCycle(int $folderId, int $targetParentId): bool
    {
        if ($folderId === $targetParentId) {
            return true;
        }

        $current = GeoFolder::find($targetParentId);
        $visited = [$folderId];

        while ($current !== null) {
            if (in_array($current->id, $visited, true)) {
                return true;
            }
            $visited[] = $current->id;
            $current = $current->parent_id ? GeoFolder::find($current->parent_id) : null;
        }

        return false;
    }
}
