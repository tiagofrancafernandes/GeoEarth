<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user')
            ->withPivot('role')
            ->withTimestamps()
            ->orderBy('is_personal', 'desc')
            ->orderBy('name');
    }

    public function ownedWorkspaces(): HasMany
    {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    public function workspaceRole(Workspace $workspace): ?string
    {
        if ((int) $workspace->owner_id === (int) $this->id) {
            return Workspace::ROLE_OWNER;
        }

        $member = $this->workspaces()->where('workspaces.id', $workspace->id)->first();

        return $member?->pivot?->role;
    }

    public function isWorkspaceOwner(Workspace $workspace): bool
    {
        return $this->workspaceRole($workspace) === Workspace::ROLE_OWNER || $this->hasRole('super-admin');
    }

    public function canEditInWorkspace(Workspace $workspace): bool
    {
        $role = $this->workspaceRole($workspace);

        return in_array($role, [Workspace::ROLE_OWNER, Workspace::ROLE_EDITOR], true)
            || $this->hasRole('super-admin');
    }
}
