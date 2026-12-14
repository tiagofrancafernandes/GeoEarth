<?php

namespace Database\Seeders;

use App\Models\GeoFolder;
use App\Models\GeoLayer;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user1 = User::updateOrCreate(
            ['email' => 'user1@demo.com'],
            [
                'name' => 'Demo User 1',
                'password' => 'password',
            ]
        );
        $user1->syncRoles(['super-admin']);

        $user2 = User::updateOrCreate(
            ['email' => 'user2@demo.com'],
            [
                'name' => 'Demo User 2',
                'password' => 'password',
            ]
        );
        $user2->syncRoles(['member']);

        // Personal workspaces
        $personal1 = Workspace::updateOrCreate(
            ['slug' => 'demo-user-1-personal'],
            [
                'name' => 'Demo User 1 (Pessoal)',
                'owner_id' => $user1->id,
                'is_personal' => true,
            ]
        );
        $personal1->members()->syncWithoutDetaching([$user1->id => ['role' => Workspace::ROLE_OWNER]]);

        $personal2 = Workspace::updateOrCreate(
            ['slug' => 'demo-user-2-personal'],
            [
                'name' => 'Demo User 2 (Pessoal)',
                'owner_id' => $user2->id,
                'is_personal' => true,
            ]
        );
        $personal2->members()->syncWithoutDetaching([$user2->id => ['role' => Workspace::ROLE_OWNER]]);

        // Workspace demo01 (user1 owner, user2 viewer)
        $demo01 = Workspace::updateOrCreate(
            ['slug' => 'demo01'],
            [
                'name' => 'demo01',
                'owner_id' => $user1->id,
                'is_personal' => false,
            ]
        );
        $demo01->members()->sync([
            $user1->id => ['role' => Workspace::ROLE_OWNER],
            $user2->id => ['role' => Workspace::ROLE_VIEWER],
        ]);

        // Workspace demo02 (user2 owner, user1 editor)
        $demo02 = Workspace::updateOrCreate(
            ['slug' => 'demo02'],
            [
                'name' => 'demo02',
                'owner_id' => $user2->id,
                'is_personal' => false,
            ]
        );
        $demo02->members()->sync([
            $user2->id => ['role' => Workspace::ROLE_OWNER],
            $user1->id => ['role' => Workspace::ROLE_EDITOR],
        ]);

        // Seed sample KML in demo01
        $sourcePath = database_path('seeders/static/files/cwb-custom.kml');

        if (File::exists($sourcePath)) {
            $folder = GeoFolder::updateOrCreate(
                [
                    'workspace_id' => $demo01->id,
                    'name' => 'Curitiba (demo01)',
                    'parent_id' => null,
                ],
                [
                    'user_id' => $user1->id,
                    'color' => '#10b981',
                    'sort_order' => 0,
                    'is_expanded' => true,
                    'show_on_home' => true,
                ]
            );

            $targetPath = 'geo-layers/demo01-cwb-custom.kml';
            Storage::disk('local')->put($targetPath, File::get($sourcePath));

            GeoLayer::updateOrCreate(
                ['file_path' => $targetPath],
                [
                    'workspace_id' => $demo01->id,
                    'user_id' => $user1->id,
                    'folder_id' => $folder->id,
                    'name' => 'CWB Custom (demo01)',
                    'description' => 'Camada KML de demonstração do workspace demo01.',
                    'file_name' => 'cwb-custom.kml',
                    'file_type' => 'kml',
                    'file_size' => File::size($sourcePath),
                    'color' => '#10b981',
                    'is_visible' => true,
                    'show_on_home' => true,
                    'sort_order' => 0,
                ]
            );
        }
    }
}
