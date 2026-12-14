<?php

namespace App\Http\Controllers;

use App\Models\GeoFolder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GeoFolderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:geo_folders,id'],
            'color' => ['nullable', 'string', 'max:32'],
            'show_on_home' => ['sometimes', 'boolean'],
        ]);

        $maxOrder = GeoFolder::query()
            ->where('parent_id', $validated['parent_id'] ?? null)
            ->max('sort_order') ?? -1;

        GeoFolder::create([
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

        DB::transaction(function () use ($validated): void {
            foreach ($validated['items'] as $item) {
                GeoFolder::query()
                    ->where('id', $item['id'])
                    ->update([
                        'parent_id' => $item['parent_id'],
                        'sort_order' => $item['sort_order'],
                    ]);
            }
        });

        return back();
    }

    public function toggleHome(GeoFolder $folder): RedirectResponse
    {
        $folder->update([
            'show_on_home' => ! $folder->show_on_home,
        ]);

        return back();
    }

    public function destroy(GeoFolder $folder): RedirectResponse
    {
        $folder->delete();

        return back()->with('success', __('Folder deleted successfully.'));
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
