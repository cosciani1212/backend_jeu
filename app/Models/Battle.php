<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Battle extends Model
{
    protected $fillable = [
        'jeu_id',
        'etape_id',
        'type',
        'joueur_1_id',
        'joueur_2_id',
        'equipe_1_id',
        'equipe_2_id',
        'date_battle',
        'statut',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_battle' => 'datetime',
            'active' => 'boolean',
            'deleted' => 'boolean',
        ];
    }

    public function jeu(): BelongsTo
    {
        return $this->belongsTo(Jeu::class);
    }

    public function etape(): BelongsTo
    {
        return $this->belongsTo(Etape::class);
    }

    public function joueur1(): BelongsTo
    {
        return $this->belongsTo(Joueur::class, 'joueur_1_id');
    }

    public function joueur2(): BelongsTo
    {
        return $this->belongsTo(Joueur::class, 'joueur_2_id');
    }

    public function equipe1(): BelongsTo
    {
        return $this->belongsTo(Equipe::class, 'equipe_1_id');
    }

    public function equipe2(): BelongsTo
    {
        return $this->belongsTo(Equipe::class, 'equipe_2_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'battle_id');
    }
}
