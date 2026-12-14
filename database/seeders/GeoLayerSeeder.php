<?php

namespace Database\Seeders;

use App\Models\GeoFolder;
use App\Models\GeoLayer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class GeoLayerSeeder extends Seeder
{
    public function run(): void
    {
        $sourcePath = database_path('seeders/static/files/cwb-custom.kml');

        if (! File::exists($sourcePath)) {
            $this->command?->warn("Arquivo KML não encontrado em: {$sourcePath}");

            return;
        }

        $folder = GeoFolder::updateOrCreate(
            [
                'name' => 'Curitiba (CWB)',
                'parent_id' => null,
            ],
            [
                'color' => '#10b981',
                'sort_order' => 0,
                'is_expanded' => true,
            ]
        );

        $targetPath = 'geo-layers/cwb-custom.kml';
        Storage::disk('local')->put($targetPath, File::get($sourcePath));

        GeoLayer::updateOrCreate(
            ['file_path' => $targetPath],
            [
                'folder_id' => $folder->id,
                'name' => 'CWB Custom',
                'description' => 'Camada KML importada automaticamente via seeder (cwb-custom.kml).',
                'file_name' => 'cwb-custom.kml',
                'file_type' => 'kml',
                'file_size' => File::size($sourcePath),
                'color' => '#10b981',
                'is_visible' => true,
                'sort_order' => 0,
            ]
        );
    }
}
