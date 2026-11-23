<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JuryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'evenement_id' => $this->evenement_id,

            'evenement' => [
                'id' => $this->whenLoaded(
                    'evenement',
                    fn () => $this->evenement?->id
                ),
                'titre' => $this->whenLoaded(
                    'evenement',
                    fn () => $this->evenement?->titre
                ),
                'lieu' => $this->whenLoaded(
                    'evenement',
                    fn () => $this->evenement?->lieu
                ),
            ],

            'user_id' => $this->user_id,

            'compte' => [
                'email' => $this->whenLoaded(
                    'user',
                    fn () => $this->user?->email
                ),
            ],

            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'contact' => $this->contact,

            'statut' => $this->statut,
            'active' => $this->active,
            'deleted' => $this->deleted,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
