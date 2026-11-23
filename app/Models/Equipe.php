<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Equipe extends Model
{
    protected $fillable = [
        'user_id',
        'nom',
        'description',
        'logo',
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
     * Utilisateur propriétaire de l'équipe.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Utilisateur ayant créé l'équipe.
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by');
    }

    /**
     * Utilisateur ayant modifié l'équipe.
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function joueurs(): HasMany
    {
        return $this->hasMany(Joueur::class);
    }

    /**
 * Une équipe peut avoir plusieurs inscriptions.
 */
public function inscriptions(): HasMany
{
    return $this->hasMany(Inscription::class, 'equipe_id');
}
    

public function equipeGroupes(): HasMany
{
    return $this->hasMany(EquipeGroupe::class, 'equipe_id');
}

public function groupes(): BelongsToMany
{
    return $this->belongsToMany(
        Groupe::class,
        'equipe_groupe',
        'equipe_id',
        'groupe_id'
    )->withPivot([
        'id',
        'active',
        'deleted',
        'inserted_by',
        'updated_by',
    ])->withTimestamps();
}

    
}
