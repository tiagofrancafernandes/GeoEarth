<?php

namespace App\Http\Controllers;

use App\Models\GeoFolder;
use App\Models\GeoLayer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GeoLayerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Layers/Index', [
            'folders' => GeoFolder::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'layers' => GeoLayer::query()
                ->with('folder:id,name,color')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'max:51200'],
            'folder_id' => ['nullable', 'integer', 'exists:geo_folders,id'],
            'name' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'color' => ['nullable', 'string', 'max:32'],
            'is_visible' => ['sometimes', 'boolean'],
            'show_on_home' => ['sometimes', 'boolean'],
        ]);

        $uploadedFiles = $request->file('files', []);
        $multiple = count($uploadedFiles) > 1;

        foreach ($uploadedFiles as $file) {
            $extension = strtolower($file->getClientOriginalExtension());

            if (! in_array($extension, ['kml', 'kmz'], true)) {
                throw ValidationException::withMessages([
                    'files' => __('The file ":name" must be a .kml or .kmz file.', ['name' => $file->getClientOriginalName()]),
                ]);
            }

            $storedPath = $file->store('geo-layers', 'local');
            $originalName = $file->getClientOriginalName();
            $defaultName = pathinfo($originalName, PATHINFO_FILENAME);

            GeoLayer::create([
                'folder_id' => $validated['folder_id'] ?? null,
                'name' => (! $multiple && ! empty($validated['name'])) ? $validated['name'] : $defaultName,
                'description' => $validated['description'] ?? null,
                'file_name' => $originalName,
                'file_path' => $storedPath,
                'file_type' => $extension,
                'file_size' => $file->getSize() ?: 0,
                'color' => $validated['color'] ?? '#10b981',
                'is_visible' => $validated['is_visible'] ?? true,
                'show_on_home' => $validated['show_on_home'] ?? true,
            ]);
        }

        $count = count($uploadedFiles);
        $message = $count === 1
            ? __('KML/KMZ file uploaded successfully.')
            : __(':count KML/KMZ files uploaded successfully.', ['count' => $count]);

        return back()->with('success', $message);
    }

    public function update(Request $request, GeoLayer $layer): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'folder_id' => ['nullable', 'integer', 'exists:geo_folders,id'],
            'color' => ['nullable', 'string', 'max:32'],
            'is_visible' => ['sometimes', 'boolean'],
            'show_on_home' => ['sometimes', 'boolean'],
        ]);

        $layer->update($validated);

        return back()->with('success', __('Layer updated successfully.'));
    }

    public function toggleVisibility(GeoLayer $layer): RedirectResponse
    {
        $layer->update([
            'is_visible' => ! $layer->is_visible,
        ]);

        return back();
    }

    public function bulkToggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'exists:geo_layers,id'],
            'is_visible' => ['required', 'boolean'],
        ]);

        GeoLayer::query()
            ->whereIn('id', $validated['ids'])
            ->update(['is_visible' => $validated['is_visible']]);

        return back();
    }

    public function toggleHome(GeoLayer $layer): RedirectResponse
    {
        $layer->update([
            'show_on_home' => ! $layer->show_on_home,
        ]);

        return back();
    }

    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:geo_layers,id'],
            'items.*.folder_id' => ['nullable', 'integer', 'exists:geo_folders,id'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['items'] as $item) {
                GeoLayer::query()
                    ->where('id', $item['id'])
                    ->update([
                        'folder_id' => $item['folder_id'],
                        'sort_order' => $item['sort_order'],
                    ]);
            }
        });

        return back();
    }

    public function destroy(GeoLayer $layer): RedirectResponse
    {
        if (Storage::disk('local')->exists($layer->file_path)) {
            Storage::disk('local')->delete($layer->file_path);
        }

        $layer->delete();

        return back()->with('success', __('Layer deleted successfully.'));
    }

    public function file(GeoLayer $layer): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($layer->file_path), 404);

        $mimeType = $layer->file_type === 'kmz'
            ? 'application/vnd.google-earth.kmz'
            : 'application/vnd.google-earth.kml+xml';

        return Storage::disk('local')->response($layer->file_path, $layer->file_name, [
            'Content-Type' => $mimeType,
        ]);
    }
}
