<?php

namespace Tests\Feature;

use App\Models\GeoFolder;
use App\Models\GeoLayer;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GeoLayersTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('member');

        $this->workspace = Workspace::create([
            'name' => 'Test Workspace',
            'slug' => 'test-ws-' . uniqid(),
            'owner_id' => $this->user->id,
            'is_personal' => true,
        ]);
        $this->workspace->members()->attach($this->user->id, ['role' => Workspace::ROLE_OWNER]);

        $this->actingAs($this->user);
        $this->withSession([WorkspaceContext::SESSION_KEY => $this->workspace->id]);
    }

    public function testMapPageRendersWithMapboxConfig(): void
    {
        config(['services.mapbox.token' => 'pk.test-token']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(
            fn (Assert $page) => $page
            ->component('Map/Index')
            ->where('mapbox.token', 'pk.test-token')
            ->has('folders')
            ->has('layers')
        );
    }

    public function testLayersManagementPageRenders(): void
    {
        $response = $this->get('/layer-config');

        $response->assertOk();
        $response->assertInertia(
            fn (Assert $page) => $page
            ->component('Layers/Index')
            ->has('folders')
            ->has('layers')
        );
    }

    public function testCanCreateNestedFoldersAndDeleteFolder(): void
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

        // Update folder name and color
        $this->patch("/folders/{$parent->id}", [
            'name' => 'Projetos Atualizados',
            'color' => '#a855f7',
        ])->assertRedirect();

        $this->assertSame('Projetos Atualizados', $parent->fresh()->name);
        $this->assertSame('#a855f7', $parent->fresh()->color);

        $this->delete("/folders/{$parent->id}")->assertRedirect();
        $this->assertDatabaseCount('geo_folders', 0);
    }

    public function testCanUploadToggleUpdateDownloadAndDeleteKmlAndKmz(): void
    {
        Storage::fake('local');

        $folder = GeoFolder::create(['workspace_id' => $this->workspace->id, 'name' => 'Áreas', 'color' => '#10b981']);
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

    public function testRejectsInvalidFileExtensions(): void
    {
        Storage::fake('local');

        $invalidFile = UploadedFile::fake()->create('documento.txt', 10);

        $response = $this->post('/layers', [
            'files' => [$invalidFile],
        ]);

        $response->assertSessionHasErrors('files');
        $this->assertDatabaseCount('geo_layers', 0);
    }

    public function testCanReorderAndNestFoldersAndPreventsCycles(): void
    {
        $folderA = GeoFolder::create(['workspace_id' => $this->workspace->id, 'name' => 'A', 'sort_order' => 0]);
        $folderB = GeoFolder::create(['workspace_id' => $this->workspace->id, 'name' => 'B', 'sort_order' => 1]);

        // Move folderB inside folderA
        $this->post('/folders/reorder', [
            'items' => [
                ['id' => $folderB->id, 'parent_id' => $folderA->id, 'sort_order' => 0],
            ],
        ])->assertRedirect();

        $this->assertSame($folderA->id, $folderB->fresh()->parent_id);

        // Attempt cycle: move folderA inside folderB (which is now child of A)
        $this->post('/folders/reorder', [
            'items' => [
                ['id' => $folderA->id, 'parent_id' => $folderB->id, 'sort_order' => 0],
            ],
        ])->assertSessionHas('error');

        $this->assertNull($folderA->fresh()->parent_id);
    }

    public function testCanReorderAndMoveLayersBetweenFoldersAndRoot(): void
    {
        $folder = GeoFolder::create(['workspace_id' => $this->workspace->id, 'name' => 'Destino', 'sort_order' => 0]);
        $layer1 = GeoLayer::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'L1',
            'file_name' => 'l1.kml',
            'file_path' => 'geo-layers/l1.kml',
            'file_type' => 'kml',
            'sort_order' => 0,
        ]);
        $layer2 = GeoLayer::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'L2',
            'file_name' => 'l2.kml',
            'file_path' => 'geo-layers/l2.kml',
            'file_type' => 'kml',
            'sort_order' => 1,
        ]);

        // Move layer1 into folder and reorder
        $this->post('/layers/reorder', [
            'items' => [
                ['id' => $layer1->id, 'folder_id' => $folder->id, 'sort_order' => 0],
                ['id' => $layer2->id, 'folder_id' => null, 'sort_order' => 0],
            ],
        ])->assertRedirect();

        $this->assertSame($folder->id, $layer1->fresh()->folder_id);
        $this->assertNull($layer2->fresh()->folder_id);

        // Move layer1 back out to root
        $this->post('/layers/reorder', [
            'items' => [
                ['id' => $layer2->id, 'folder_id' => null, 'sort_order' => 0],
                ['id' => $layer1->id, 'folder_id' => null, 'sort_order' => 1],
            ],
        ])->assertRedirect();

        $this->assertNull($layer1->fresh()->folder_id);
        $this->assertSame(1, $layer1->fresh()->sort_order);
    }

    public function testCanToggleShowOnHomeIndependentlyOfMapVisibility(): void
    {
        $layer = GeoLayer::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Obsoleto',
            'file_name' => 'obsoleto.kml',
            'file_path' => 'geo-layers/obsoleto.kml',
            'file_type' => 'kml',
            'is_visible' => true,
            'show_on_home' => true,
        ]);

        // Visible on home initially
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('layers', 1));

        // Toggle off from home
        $this->patch("/layers/{$layer->id}/toggle-home")->assertRedirect();
        $this->assertFalse($layer->fresh()->show_on_home);
        $this->assertTrue($layer->fresh()->is_visible);

        // Excluded from home, still present on /layer-config
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('layers', 0));
        $this->get('/layer-config')->assertInertia(fn (Assert $page) => $page->has('layers', 1));
    }

    public function testCanToggleFolderShowOnHomeAndHidesNestedItems(): void
    {
        $parent = GeoFolder::create(['workspace_id' => $this->workspace->id, 'name' => 'Pasta Pai', 'show_on_home' => true]);
        $child = GeoFolder::create(['workspace_id' => $this->workspace->id, 'name' => 'Subpasta', 'parent_id' => $parent->id, 'show_on_home' => true]);
        GeoLayer::create([
            'workspace_id' => $this->workspace->id,
            'folder_id' => $child->id,
            'name' => 'Camada Interna',
            'file_name' => 'interna.kml',
            'file_path' => 'geo-layers/interna.kml',
            'file_type' => 'kml',
            'is_visible' => true,
            'show_on_home' => true,
        ]);

        $this->get('/')->assertInertia(
            fn (Assert $page) => $page
            ->has('folders', 2)
            ->has('layers', 1)
        );

        // Hide parent folder from home
        $this->patch("/folders/{$parent->id}/toggle-home")->assertRedirect();
        $this->assertFalse($parent->fresh()->show_on_home);

        // Both parent, child, and inner layer are hidden from home, but still present on /layer-config
        $this->get('/')->assertInertia(
            fn (Assert $page) => $page
            ->has('folders', 0)
            ->has('layers', 0)
        );
        $this->get('/layer-config')->assertInertia(
            fn (Assert $page) => $page
            ->has('folders', 2)
            ->has('layers', 1)
        );
    }

    public function testCanBulkToggleFolderLayersVisibility(): void
    {
        $l1 = GeoLayer::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'L1',
            'file_name' => 'l1.kml',
            'file_path' => 'geo-layers/l1.kml',
            'file_type' => 'kml',
            'is_visible' => true,
        ]);
        $l2 = GeoLayer::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'L2',
            'file_name' => 'l2.kml',
            'file_path' => 'geo-layers/l2.kml',
            'file_type' => 'kml',
            'is_visible' => false,
        ]);

        // Partial -> mark all
        $this->patch('/layers/bulk-toggle', [
            'ids' => [$l1->id, $l2->id],
            'is_visible' => true,
        ])->assertRedirect();

        $this->assertTrue($l1->fresh()->is_visible);
        $this->assertTrue($l2->fresh()->is_visible);

        // All marked -> unmark all
        $this->patch('/layers/bulk-toggle', [
            'ids' => [$l1->id, $l2->id],
            'is_visible' => false,
        ])->assertRedirect();

        $this->assertFalse($l1->fresh()->is_visible);
        $this->assertFalse($l2->fresh()->is_visible);
    }
}
