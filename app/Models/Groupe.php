<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Groupe extends Model
{
    protected $fillable = [
        'etape_id',
        'nom',
        'description',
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
     * Un groupe appartient à une étape.
     */
    public function etape(): BelongsTo
    {
        return $this->belongsTo(Etape::class);
    }

    /**
     * Un groupe peut contenir plusieurs équipes.
     */
    public function equipes(): BelongsToMany
    {
        return $this->belongsToMany(
            Equipe::class,
            'equipe_groupe',
            'groupe_id',
            'equipe_id'
        )->withPivot([
        'id',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ])->withTimestamps();
    }

    /**
     * Utilisateur ayant créé le groupe.
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    /**
     * Utilisateur ayant modifié le groupe.
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
