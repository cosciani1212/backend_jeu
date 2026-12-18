<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categorie extends Model
{
    protected $fillable = [
        'user_id',
        'nom',
        'description',
        'image',
        'active',
        'deleted',
        'is_global',
        'inserted_by',
        'updated_by',
    ];
    protected $casts = [
        'active' => 'boolean',
        'deleted' => 'boolean',
        'is_global' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jeus(): HasMany
    {
        return $this->hasMany(Jeu::class);
    }
}
