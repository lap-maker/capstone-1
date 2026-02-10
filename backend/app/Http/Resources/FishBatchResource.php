<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\FishBatch
 */
class FishBatchResource extends JsonResource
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
            'batch_code' => $this->batch_code,
            'species' => $this->species,
            'weight_kg' => (float) $this->weight_kg,
            'start_time' => optional($this->start_time)->toIso8601String(),
            'target_moisture' => $this->target_moisture !== null ? (float) $this->target_moisture : null,
            'current_moisture' => $this->current_moisture !== null ? (float) $this->current_moisture : null,
            'status' => $this->status,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
