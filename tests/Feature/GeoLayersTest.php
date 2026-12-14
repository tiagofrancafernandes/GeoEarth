<?php

namespace Tests\Feature;

use App\Models\GeoFolder;
use App\Models\GeoLayer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GeoLayersTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_page_renders_with_mapbox_config(): void
    {
        config(['services.mapbox.token' => 'pk.test-token']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Map/Index')
            ->where('mapbox.token', 'pk.test-token')
            ->has('folders')
            ->has('layers')
        );
    }

    public function test_layers_management_page_renders(): void
    {
        $response = $this->get('/cadastro');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Layers/Index')
            ->has('folders')
            ->has('layers')
        );
    }

    public function test_can_create_nested_folders_and_delete_folder(): void
    {
        $this->post('/folders', [
            'name' => 'Projetos',
            'color' => '#10b981',
        ])->assertRedirect();

        $parent = GeoFolder::where('name', 'Projetos')->firstOrFail();

        $this->post('/folders', [
            'name' => 'Fazendas',
            'parent_id' => $parent->id,
            'color' => '#38bdf8',
        ])->assertRedirect();

        $child = GeoFolder::where('name', 'Fazendas')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);

        $this->delete("/folders/{$parent->id}")->assertRedirect();
        $this->assertDatabaseCount('geo_folders', 0);
    }

    public function test_can_upload_toggle_update_download_and_delete_kml_and_kmz(): void
    {
        Storage::fake('local');

        $folder = GeoFolder::create(['name' => 'Áreas', 'color' => '#10b981']);
        $kmlFile = UploadedFile::fake()->createWithContent(
            'talhao.kml',
            '<?xml version="1.0" encoding="UTF-8"?><kml xmlns="http://www.opengis.net/kml/2.2"><Placemark><name>Ponto</name></Placemark></kml>'
        );
        $kmzFile = UploadedFile::fake()->create('mapa.kmz', 20);

        $this->post('/layers', [
            'files' => [$kmlFile, $kmzFile],
            'folder_id' => $folder->id,
            'color' => '#f59e0b',
            'is_visible' => true,
        ])->assertRedirect();

        $this->assertDatabaseCount('geo_layers', 2);

        $kmlLayer = GeoLayer::where('file_type', 'kml')->firstOrFail();
        $this->assertSame($folder->id, $kmlLayer->folder_id);
        $this->assertTrue($kmlLayer->is_visible);
        Storage::disk('local')->assertExists($kmlLayer->file_path);

        // Toggle visibility
        $this->patch("/layers/{$kmlLayer->id}/toggle")->assertRedirect();
        $this->assertFalse($kmlLayer->fresh()->is_visible);

        // Update metadata
        $this->patch("/layers/{$kmlLayer->id}", [
            'name' => 'Talhão Norte',
            'folder_id' => null,
            'color' => '#38bdf8',
        ])->assertRedirect();
        $this->assertSame('Talhão Norte', $kmlLayer->fresh()->name);
        $this->assertNull($kmlLayer->fresh()->folder_id);

        // Stream file
        $this->get("/layers/{$kmlLayer->id}/file")->assertOk();

        // Delete
        $path = $kmlLayer->file_path;
        $this->delete("/layers/{$kmlLayer->id}")->assertRedirect();
        $this->assertDatabaseMissing('geo_layers', ['id' => $kmlLayer->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_rejects_invalid_file_extensions(): void
    {
        Storage::fake('local');

        $invalidFile = UploadedFile::fake()->create('documento.txt', 10);

        $response = $this->post('/layers', [
            'files' => [$invalidFile],
        ]);

        $response->assertSessionHasErrors('files');
        $this->assertDatabaseCount('geo_layers', 0);
    }
}
