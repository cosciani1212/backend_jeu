<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NoteResource extends JsonResource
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

            'jury_id' => $this->jury_id,
            'jury' => $this->whenLoaded('jury', fn () => [
                'id' => $this->jury?->id,
                'nom' => $this->jury?->nom,
            ]),

            'critere_id' => $this->critere_id,
            'critere' => $this->whenLoaded('critere', fn () => [
                'id' => $this->critere?->id,
                'nom' => $this->critere?->nom,
                'coefficient' => $this->critere?->coefficient,
            ]),

            'battle_id' => $this->battle_id,
            'battle' => $this->whenLoaded('battle', fn () => [
                'id' => $this->battle?->id,
                'type' => $this->battle?->type,
            ]),

            'etape_id' => $this->etape_id,
            'etape' => $this->whenLoaded('etape', fn () => [
                'id' => $this->etape?->id,
                'nom' => $this->etape?->nom,
            ]),

            'groupe_id' => $this->groupe_id,
            'groupe' => $this->whenLoaded('groupe', fn () => [
                'id' => $this->groupe?->id,
                'nom' => $this->groupe?->nom,
            ]),

            'joueur_id' => $this->joueur_id,
            'joueur' => $this->whenLoaded('joueur', fn () => [
                'id' => $this->joueur?->id,
                'nom' => $this->joueur?->nom,
                'prenom' => $this->joueur?->prenom,
            ]),

            'equipe_id' => $this->equipe_id,
            'equipe' => $this->whenLoaded('equipe', fn () => [
                'id' => $this->equipe?->id,
                'nom' => $this->equipe?->nom,
            ]),

            'note' => $this->note,
            'bareme_critere' => 10,
            'commentaire' => $this->commentaire,

            'active' => $this->active,
            'deleted' => $this->deleted,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
