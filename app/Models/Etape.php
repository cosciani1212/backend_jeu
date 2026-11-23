<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Etape extends Model
{
    protected $fillable = [
        'jeu_id',
        'nom',
        'description',
        'numero_ordre',
        'type_etape',
        'date_debut',
        'date_fin',
        'statut',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'numero_ordre' => 'integer',
            'date_debut' => 'datetime',
            'date_fin' => 'datetime',
            'active' => 'boolean',
            'deleted' => 'boolean',
        ];
    }

    /**
     * Une étape appartient à un jeu.
     */
    public function jeu(): BelongsTo
    {
        return $this->belongsTo(Jeu::class, 'jeu_id');
    }

    /**
     * Une étape possède plusieurs groupes.
     */
    public function groupes(): HasMany
    {
        return $this->hasMany(Groupe::class, 'etape_id');
    }

    /**
     * Utilisateur ayant créé l'étape.
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    /**
     * Utilisateur ayant modifié l'étape.
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
