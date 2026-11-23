<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CritereResource extends JsonResource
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

            'nom' => $this->nom,
            'description' => $this->description,
            'coefficient' => $this->coefficient,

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