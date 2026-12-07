<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'location' => $this->location,
            'starts_at' => $this->starts_at->setTimezone(config('training.timezone'))->format('Y-m-d\TH:i'),
            'ends_at' => $this->ends_at->setTimezone(config('training.timezone'))->format('Y-m-d\TH:i'),
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
