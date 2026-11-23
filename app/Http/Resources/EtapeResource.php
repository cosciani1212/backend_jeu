<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtapeResource extends JsonResource
{
    /**
     * Transformer l'étape en données JSON.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'jeu_id' => $this->jeu_id,

            'nom' => $this->nom,
            'description' => $this->description,

            'numero_ordre' => $this->numero_ordre,
            'type_etape' => $this->type_etape,

            'date_debut' => $this->date_debut,
            'date_fin' => $this->date_fin,

            'statut' => $this->statut,

            'active' => $this->active,
            'deleted' => $this->deleted,

            'jeu' => $this->whenLoaded('jeu', function () {
                return [
                    'id' => $this->jeu->id,
                    'nom' => $this->jeu->nom,
                ];
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
