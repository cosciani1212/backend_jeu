<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Jury extends Model
{
    protected $fillable = [
        'evenement_id',
        'user_id',
        'nom',
        'prenom',
        'contact',
        'statut',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'deleted' => 'boolean',
        ];
    }
    /**
     * Un jury appartient à un événement.
     */
    public function evenement(): BelongsTo
    {
        return $this->belongsTo(Evenement::class);
    }

    public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

    public function createur()
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }
    /**
     * Utilisateur ayant modifié le jury.
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Un jury peut attribuer plusieurs notes.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'jury_id');
    }
}


