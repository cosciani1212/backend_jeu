<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inscription extends Model
{
    protected $fillable = [
        'equipe_id',
        'jeu_id',
        'date_inscription',
        'montant',
        'reference',
        'statut',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_inscription' => 'datetime',
            'montant' => 'decimal:2',
            'active' => 'boolean',
            'deleted' => 'boolean',
        ];
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    public function jeu(): BelongsTo
    {
        return $this->belongsTo(Jeu::class);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function inscriptions(): HasMany
{
    return $this->hasMany(Inscription::class, 'jeu_id');
}
}
