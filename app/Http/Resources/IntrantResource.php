<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IntrantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->category,
            'unit' => $this->unit,
            'quantity' => (float) $this->quantity,
            'min_threshold' => (float) $this->min_threshold,
            'pre_harvest_days' => (int) $this->pre_harvest_days,
            'critical' => $this->isCritical(),
        ];
    }
}
