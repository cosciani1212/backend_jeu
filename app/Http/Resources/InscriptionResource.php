<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InscriptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'equipe_id' => $this->equipe_id,
            'jeu_id' => $this->jeu_id,

            'equipe' => [
                'id' => $this->whenLoaded('equipe', fn () => $this->equipe?->id),
                'nom' => $this->whenLoaded('equipe', fn () => $this->equipe?->nom),
            ],

            'jeu' => [
                'id' => $this->whenLoaded('jeu', fn () => $this->jeu?->id),
                'nom' => $this->whenLoaded('jeu', fn () => $this->jeu?->nom),
            ],

            'date_inscription' => $this->date_inscription,
            'montant' => $this->montant,
            'reference' => $this->reference,
            'statut' => $this->statut,

            'active' => $this->active,
            'deleted' => $this->deleted,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
