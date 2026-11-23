<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BattleResource extends JsonResource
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

            'jeu_id' => $this->jeu_id,
            'jeu' => $this->whenLoaded('jeu', fn () => [
                'id' => $this->jeu?->id,
                'nom' => $this->jeu?->nom,
            ]),

            'etape_id' => $this->etape_id,
            'etape' => $this->whenLoaded('etape', fn () => [
                'id' => $this->etape?->id,
                'nom' => $this->etape?->nom,
            ]),

            'type' => $this->type,

            'joueur_1_id' => $this->joueur_1_id,
            'joueur_1' => $this->whenLoaded('joueur1', fn () => [
                'id' => $this->joueur1?->id,
                'nom' => $this->joueur1?->nom,
            ]),

            'joueur_2_id' => $this->joueur_2_id,
            'joueur_2' => $this->whenLoaded('joueur2', fn () => [
                'id' => $this->joueur2?->id,
                'nom' => $this->joueur2?->nom,
            ]),

            'equipe_1_id' => $this->equipe_1_id,
            'equipe_1' => $this->whenLoaded('equipe1', fn () => [
                'id' => $this->equipe1?->id,
                'nom' => $this->equipe1?->nom,
            ]),

            'equipe_2_id' => $this->equipe_2_id,
            'equipe_2' => $this->whenLoaded('equipe2', fn () => [
                'id' => $this->equipe2?->id,
                'nom' => $this->equipe2?->nom,
            ]),

            'date_battle' => $this->date_battle,
            'statut' => $this->statut,
            'active' => $this->active,
            'deleted' => $this->deleted,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
   }     
}
