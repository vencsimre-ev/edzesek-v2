<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'participant_id' => $this->participant_id,
            'attendance_id' => $this->attendance_id,
            'type' => $this->type->value,
            'occurred_on' => $this->occurred_on->format('Y-m-d'),
            'source' => $this->source,
            'quantity' => $this->quantity,
            'amount_huf' => $this->amount_huf,
            'voided_at' => $this->voided_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
