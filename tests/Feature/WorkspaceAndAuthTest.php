<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkspaceAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function testLayerConfigRequiresAuthentication(): void
    {
        $this->get('/layer-config')->assertRedirect('/login');
    }

    public function testRegistrationCreatesPersonalWorkspaceWithSlugAndOptionalExtraWorkspace(): void
    {
        $response = $this->post('/register', [
            'name' => 'Maria Silva',
            'email' => 'maria@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'extra_workspace_name' => 'Projeto Norte',
        ]);

        $response->assertRedirect('/layer-config');

        $user = User::where('email', 'maria@example.com')->firstOrFail();
        $this->assertCount(2, $user->workspaces);

        $personal = $user->workspaces()->where('is_personal', true)->firstOrFail();
        $this->assertStringStartsWith('maria-silva-', $personal->slug);
        $this->assertSame(Workspace::ROLE_OWNER, $user->workspaceRole($personal));
    }

    public function testDemoSeederSetsUpWorkspaceIsolationAndRoles(): void
    {
        $this->seed(DemoSeeder::class);

        $user1 = User::where('email', 'user1@demo.com')->firstOrFail();
        $user2 = User::where('email', 'user2@demo.com')->firstOrFail();

        $demo01 = Workspace::where('slug', 'demo01')->firstOrFail();
        $demo02 = Workspace::where('slug', 'demo02')->firstOrFail();

        $this->assertSame(Workspace::ROLE_OWNER, $user1->workspaceRole($demo01));
        $this->assertSame(Workspace::ROLE_VIEWER, $user2->workspaceRole($demo01));
        $this->assertSame(Workspace::ROLE_OWNER, $user2->workspaceRole($demo02));
        $this->assertSame(Workspace::ROLE_EDITOR, $user1->workspaceRole($demo02));

        // user2 is viewer in demo01 -> cannot create folders in demo01
        $this->actingAs($user2)
            ->withSession([WorkspaceContext::SESSION_KEY => $demo01->id])
            ->post('/folders', ['name' => 'Bloqueada'])
            ->assertForbidden();

        // user2 is owner in demo02 -> can create folders in demo02
        $this->actingAs($user2)
            ->withSession([WorkspaceContext::SESSION_KEY => $demo02->id])
            ->post('/folders', ['name' => 'Permitida'])
            ->assertRedirect();

        $this->assertDatabaseHas('geo_folders', [
            'workspace_id' => $demo02->id,
            'name' => 'Permitida',
        ]);
    }

    public function testOwnerCanInviteAndTransferOwnership(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $workspace = Workspace::create([
            'name' => 'Team WS',
            'slug' => 'team-ws',
            'owner_id' => $owner->id,
            'is_personal' => false,
        ]);
        $workspace->members()->attach($owner->id, ['role' => Workspace::ROLE_OWNER]);

        $this->actingAs($owner)
            ->post("/workspaces/{$workspace->id}/members", [
                'email' => $member->email,
                'role' => Workspace::ROLE_EDITOR,
            ])
            ->assertRedirect();

        $this->assertSame(Workspace::ROLE_EDITOR, $member->workspaceRole($workspace));

        $this->actingAs($owner)
            ->post("/workspaces/{$workspace->id}/transfer-ownership", [
                'user_id' => $member->id,
            ])
            ->assertRedirect();

        $freshWorkspace = $workspace->fresh();
        $this->assertSame($member->id, $freshWorkspace->owner_id);
        $this->assertSame(Workspace::ROLE_OWNER, $member->fresh()->workspaceRole($freshWorkspace));
        $this->assertSame(Workspace::ROLE_EDITOR, $owner->fresh()->workspaceRole($freshWorkspace));
    }

    public function testSuperAdminCanCreateUserAndUpdatePermissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        $this->actingAs($admin)
            ->post('/users', [
                'name' => 'Novo Operador',
                'email' => 'operador@example.com',
                'password' => 'secret123',
                'roles' => ['member'],
            ])
            ->assertRedirect();

        $operator = User::where('email', 'operador@example.com')->firstOrFail();
        $this->assertTrue($operator->hasRole('member'));

        $this->actingAs($admin)
            ->patch("/users/{$operator->id}/permissions", [
                'roles' => ['member'],
                'permissions' => ['users.manage'],
            ])
            ->assertRedirect();

        $this->assertTrue($operator->fresh()->hasPermissionTo('users.manage'));
    }

    public function testCanResolveWorkspaceFromUrlAndFlashErrorsWhenInvalidOrUnauthorized(): void
    {
        $this->seed(DemoSeeder::class);

        $user2 = User::where('email', 'user2@demo.com')->firstOrFail();
        $demo01 = Workspace::where('slug', 'demo01')->firstOrFail();

        $privateWs = Workspace::create([
            'name' => 'Privado',
            'slug' => 'privado-ws',
            'owner_id' => User::where('email', 'user1@demo.com')->firstOrFail()->id,
            'is_personal' => false,
        ]);

        // Valid workspace in URL switches active workspace
        $this->actingAs($user2)
            ->get('/layer-config?workspace=demo01')
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                ->where('auth.currentWorkspace.id', $demo01->id)
                ->where('flash.error', null)
            );

        // Invalid workspace in URL flashes error
        $this->actingAs($user2)
            ->get('/layer-config?workspace=nao-existe')
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                ->where('flash.error', 'Workspace "nao-existe" was not found.')
            );

        // Unauthorized workspace in URL flashes permission error
        $this->actingAs($user2)
            ->get('/layer-config?workspace=privado-ws')
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                ->where('flash.error', 'You do not have permission to access workspace "Privado".')
            );
    }
}
