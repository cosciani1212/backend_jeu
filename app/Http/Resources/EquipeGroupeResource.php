<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipeGroupeResource extends JsonResource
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
            'groupe_id' => $this->groupe_id,

            'equipe' => [
                'id' => $this->whenLoaded('equipe', fn () => $this->equipe?->id),
                'nom' => $this->whenLoaded('equipe', fn () => $this->equipe?->nom),
            ],

            'groupe' => [
                'id' => $this->whenLoaded('groupe', fn () => $this->groupe?->id),
                'nom' => $this->whenLoaded('groupe', fn () => $this->groupe?->nom),
                'etape_id' => $this->whenLoaded('groupe', fn () => $this->groupe?->etape_id),
            ],

            'active' => $this->active,
            'deleted' => $this->deleted,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
