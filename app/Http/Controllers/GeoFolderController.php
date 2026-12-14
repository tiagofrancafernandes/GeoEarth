<?php

namespace App\Http\Controllers;

use App\Models\GeoFolder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GeoFolderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:geo_folders,id'],
            'color' => ['nullable', 'string', 'max:32'],
        ]);

        GeoFolder::create([
            'name' => $validated['name'],
            'parent_id' => $validated['parent_id'] ?? null,
            'color' => $validated['color'] ?? '#10b981',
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
        ]);

        if (isset($validated['parent_id']) && (int) $validated['parent_id'] === $folder->id) {
            return back()->with('error', __('A folder cannot be its own parent.'));
        }

        $folder->update($validated);

        return back()->with('success', __('Folder updated successfully.'));
    }

    public function destroy(GeoFolder $folder): RedirectResponse
    {
        $folder->delete();

        return back()->with('success', __('Folder deleted successfully.'));
    }
}
