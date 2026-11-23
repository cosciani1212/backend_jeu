<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    protected $fillable = [
        'inscription_id',
        'montant',
        'reference',
        'mode_paiement',
        'transaction_reference',
        'statut',
        'date_paiement',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'date_paiement' => 'datetime',
            'active' => 'boolean',
            'deleted' => 'boolean',
        ];
    }

    /**
     * Un paiement appartient à une inscription.
     */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /**
     * Utilisateur ayant créé le paiement.
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    /**
     * Utilisateur ayant modifié le paiement.
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
