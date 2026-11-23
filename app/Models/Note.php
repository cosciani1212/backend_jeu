<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    protected $fillable = [
        'jury_id',
        'critere_id',
        'battle_id',
        'etape_id',
        'groupe_id',
        'joueur_id',
        'equipe_id',
        'note',
        'commentaire',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'note' => 'decimal:2',
            'active' => 'boolean',
            'deleted' => 'boolean',
        ];
    }

    public function jury(): BelongsTo
    {
        return $this->belongsTo(Jury::class);
    }

    public function critere(): BelongsTo
    {
        return $this->belongsTo(Critere::class);
    }

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function etape(): BelongsTo
    {
        return $this->belongsTo(Etape::class);
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class);
    }

    public function joueur(): BelongsTo
    {
        return $this->belongsTo(Joueur::class);
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
