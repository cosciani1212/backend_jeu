<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JoueurResource extends JsonResource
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

            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'date_naissance' => $this->date_naissance?->format('Y-m-d'),
            'sexe' => $this->sexe,
            'photo' => $this->photo,
            'telephone' => $this->telephone,
            'date_inscription' => $this->date_inscription?->format('Y-m-d'),

            'equipe' => [
                'id' => $this->whenLoaded('equipe', fn () => $this->equipe?->id),
                'nom' => $this->whenLoaded('equipe', fn () => $this->equipe?->nom),
            ],

            'active' => $this->active,
            'deleted' => $this->deleted,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
