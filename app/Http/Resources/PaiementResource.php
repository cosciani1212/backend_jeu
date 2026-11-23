<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaiementResource extends JsonResource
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

            'inscription_id' => $this->inscription_id,

            'inscription' => [
                'id' => $this->whenLoaded(
                    'inscription',
                    fn () => $this->inscription?->id
                ),
                'reference' => $this->whenLoaded(
                    'inscription',
                    fn () => $this->inscription?->reference
                ),
                'equipe_id' => $this->whenLoaded(
                    'inscription',
                    fn () => $this->inscription?->equipe_id
                ),
                'jeu_id' => $this->whenLoaded(
                    'inscription',
                    fn () => $this->inscription?->jeu_id
                ),
            ],

            'montant' => $this->montant,
            'reference' => $this->reference,
            'mode_paiement' => $this->mode_paiement,
            'transaction_reference' => $this->transaction_reference,
            'statut' => $this->statut,
            'date_paiement' => $this->date_paiement,

            'active' => $this->active,
            'deleted' => $this->deleted,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
