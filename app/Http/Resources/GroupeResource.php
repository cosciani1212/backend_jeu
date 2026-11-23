<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupeResource extends JsonResource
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
            'etape_id' => $this->etape_id,
            'nom' => $this->nom,
            'description' => $this->description,

            'etape' => [
                'id' => $this->whenLoaded('etape', fn () => $this->etape?->id),
                'nom' => $this->whenLoaded('etape', fn () => $this->etape?->nom),
                'numero_ordre' => $this->whenLoaded('etape', fn () => $this->etape?->numero_ordre),
                'type_etape' => $this->whenLoaded('etape', fn () => $this->etape?->type_etape),
            ],

            'active' => $this->active,
            'deleted' => $this->deleted,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
