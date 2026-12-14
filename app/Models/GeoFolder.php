<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeoFolder extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'color',
        'sort_order',
        'is_expanded',
    ];

    protected function casts(): array
    {
        return [
            'is_expanded' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function layers(): HasMany
    {
        return $this->hasMany(GeoLayer::class, 'folder_id')->orderBy('sort_order')->orderBy('name');
    }
}
