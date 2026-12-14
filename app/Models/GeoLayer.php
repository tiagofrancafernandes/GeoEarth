<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeoLayer extends Model
{
    protected $fillable = [
        'workspace_id',
        'user_id',
        'folder_id',
        'name',
        'description',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'color',
        'is_visible',
        'show_on_home',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'show_on_home' => 'boolean',
            'file_size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(GeoFolder::class, 'folder_id');
    }
}
