<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Critere extends Model
{
    protected $fillable = [
        'jeu_id',
        'nom',
        'description',
        'coefficient',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'coefficient' => 'decimal:2',
            'active' => 'boolean',
            'deleted' => 'boolean',
        ];
    }

     /**
     * Un critère appartient à un jeu.
     */
    public function jeu(): BelongsTo
    {
        return $this->belongsTo(Jeu::class, 'jeu_id');
    }
    /**
     * Utilisateur ayant créé le critère.
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    /**
     * Utilisateur ayant effectué la dernière modification.
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
