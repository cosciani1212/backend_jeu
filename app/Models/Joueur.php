<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Joueur extends Model
{
    protected $fillable = [
        'equipe_id',
        'nom',
        'prenom',
        'date_naissance',
        'sexe',
        'photo',
        'telephone',
        'date_inscription',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'date_inscription' => 'date',
            'active' => 'boolean',
            'deleted' => 'boolean',
        ];
    }

    /**
     * Un joueur appartient à une équipe.
     */
    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class);
    }

    /**
     * Utilisateur ayant créé le joueur.
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    /**
     * Utilisateur ayant modifié le joueur.
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
